<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\Media;
use App\Models\Setting;
use App\Modules\Content\Services\MediaLibraryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Moves every public upload into the Media Center category folders and
 * rewrites all database references to the new path.
 *
 * The command is idempotent: paths already under media/{images,videos,
 * documents,other} are left alone, so it is safe to run on every deploy.
 */
class OrganizeMediaLibrary extends Command
{
    protected $signature = 'media:organize {--dry-run : Show the planned moves without changing anything}';

    protected $description = 'Move legacy public uploads into Media Center folders and update database references';

    public function handle(MediaLibraryService $library): int
    {
        $disk = Storage::disk('public');
        $moves = $this->planMoves($library, $disk);

        if ($moves !== []) {
            $this->info(sprintf('Planning %d file move(s):', count($moves)));

            foreach ($moves as $old => $new) {
                $this->line(sprintf('  %s  ->  %s', $old, $new));
            }
        }

        if ($this->option('dry-run')) {
            $this->comment($moves === []
                ? 'All public media is already organized.'
                : 'Dry run: nothing was changed.');

            return self::SUCCESS;
        }

        $moved = [];
        $registered = 0;

        try {
            // Move the physical files first. A failure here leaves the DB
            // untouched; a failure in the DB transaction below rolls the files
            // back so disk and references never disagree.
            foreach ($moves as $old => $new) {
                $this->ensureDirectory($disk, $new);
                $disk->move($old, $new);
                $moved[$new] = $old;
            }

            DB::transaction(function () use ($library, $disk, $moves, &$registered) {
                $this->rewriteReferences($library, $disk, $moves);
                $registered = $this->registerLibraryRows($moves);
            });
        } catch (\Throwable $e) {
            foreach ($moved as $new => $old) {
                if ($disk->exists($new)) {
                    $this->ensureDirectory($disk, $old);
                    $disk->move($new, $old);
                }
            }

            $this->error('Media organization failed: '.$e->getMessage());

            return self::FAILURE;
        }

        if ($moves === [] && $registered === 0) {
            $this->info('All public media is already organized.');
        } else {
            $this->info(sprintf('Organized %d file(s), registered %d Media Center row(s).', count($moves), $registered));
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, string> old path => new path
     */
    private function planMoves(MediaLibraryService $library, $disk): array
    {
        $moves = [];
        $reserved = [];

        foreach (MediaLibraryService::LEGACY_FOLDERS as $folder => $defaultCategory) {
            if (! $disk->exists($folder)) {
                continue;
            }

            foreach ($disk->allFiles($folder) as $oldPath) {
                $name = basename($oldPath);

                // Hidden control files (.gitignore/.htaccess) are not media.
                if (str_starts_with($name, '.')) {
                    continue;
                }

                // Already in a category folder — idempotent re-runs stop here.
                if ($this->isCategoryPath($oldPath)) {
                    continue;
                }

                $relative = ltrim(substr($oldPath, strlen($folder)), '/');
                $subfolder = ($folder === 'attachments' && dirname($relative) !== '.')
                    ? dirname($relative)
                    : null;

                $hint = $defaultCategory === 'other' ? null : $defaultCategory;
                $category = $library->inferCategory($oldPath, $hint);
                $newPath = $library->folderFor($category);

                if ($subfolder !== null) {
                    $newPath .= '/'.$subfolder;
                }

                $newPath .= '/'.$name;

                // Two legacy folders can hold the same file name; keep both by
                // giving the later one a deterministic suffix.
                if (isset($reserved[$newPath]) || $disk->exists($newPath)) {
                    $suffix = substr(hash('sha256', $oldPath), 0, 8);
                    $dot = strrpos($name, '.');
                    $uniqueName = $dot === false
                        ? $name.'-'.$suffix
                        : substr($name, 0, $dot).'-'.$suffix.substr($name, $dot);
                    $newPath = dirname($newPath).'/'.$uniqueName;
                }

                $reserved[$newPath] = $oldPath;
                $moves[$oldPath] = $newPath;
            }
        }

        return $moves;
    }

    private function isCategoryPath(string $path): bool
    {
        foreach (MediaLibraryService::FOLDER_NAMES as $folder) {
            if (str_starts_with($path, 'media/'.$folder.'/')) {
                return true;
            }
        }

        return false;
    }

    private function ensureDirectory($disk, string $path): void
    {
        $directory = dirname($path);

        if ($directory !== '.' && ! $disk->exists($directory)) {
            $disk->makeDirectory($directory);
        }
    }

    /**
     * @param  array<string, string>  $moves
     */
    private function rewriteReferences(MediaLibraryService $library, $disk, array $moves): void
    {
        $resolve = fn (?string $value): ?string => $this->resolvePath($library, $disk, $moves, $value);

        foreach (MediaLibraryService::REFERENCE_COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                foreach ($moves as $old => $new) {
                    DB::table($table)
                        ->where($column, $old)
                        ->update([$column => $new]);
                }

                // Repair references left behind by an earlier move or import
                // without touching rows that point at external URLs or files
                // that are no longer in the library.
                if (! Schema::hasColumn($table, '_id')) {
                    continue;
                }

                DB::table($table)
                    ->whereNotNull($column)
                    ->where($column, '!=', '')
                    ->orderBy('_id')
                    ->each(function (object $row) use ($table, $column, $resolve) {
                        $updated = $resolve($row->{$column});

                        if ($updated !== null && $updated !== $row->{$column}) {
                            DB::table($table)
                                ->where('_id', $row->_id)
                                ->update([$column => $updated]);
                        }
                    });
            }
        }

        // banners.images is a JSON array of paths. Update it through the model
        // so the array cast round-trips correctly on both SQLite and MySQL.
        if (Schema::hasTable('banners') && Schema::hasColumn('banners', 'images')) {
            Banner::query()
                ->whereNotNull('images')
                ->orderBy('_id')
                ->each(function (Banner $banner) use ($resolve) {
                    $images = $banner->images;

                    if (! is_array($images)) {
                        return;
                    }

                    $updated = [];

                    foreach ($images as $path) {
                        $updated[] = $resolve(is_string($path) ? $path : null) ?? $path;
                    }

                    if ($updated !== $images) {
                        $banner->update(['images' => $updated]);
                    }
                });
        }

        // settings.value is a json cast; compare and write decoded values.
        if (Schema::hasTable('settings')) {
            Setting::query()
                ->whereIn('key', MediaLibraryService::SETTING_MEDIA_KEYS)
                ->orderBy('_id')
                ->each(function (Setting $setting) use ($resolve) {
                    $value = $setting->value;

                    if (! is_string($value)) {
                        return;
                    }

                    $updated = $resolve($value);

                    if ($updated !== null && $updated !== $value) {
                        $setting->update(['value' => $updated]);
                    }
                });
        }
    }

    private function resolvePath(MediaLibraryService $library, $disk, array $moves, ?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (isset($moves[$value])) {
            return $moves[$value];
        }

        $candidate = $library->organizePath($value);

        if ($candidate !== null && $candidate !== $value && $disk->exists($candidate)) {
            return $candidate;
        }

        return null;
    }

    /**
     * Every file in a category folder must have a Media Center row so the
     * library can manage it from one place, even if the file predates the
     * library table or was already in the right folder.
     *
     * @param  array<string, string>  $moves
     */
    private function registerLibraryRows(array $moves): int
    {
        $disk = Storage::disk('public');
        $paths = array_values($moves);

        foreach ($disk->allFiles('media') as $existing) {
            if (! $this->isCategoryPath($existing) || str_starts_with(basename($existing), '.')) {
                continue;
            }

            $paths[] = $existing;
        }

        $registered = 0;

        foreach (array_unique($paths) as $path) {
            $exists = Media::withTrashed()
                ->where('path', $path)
                ->exists();

            if ($exists) {
                continue;
            }

            $folder = explode('/', $path)[1] ?? 'other';
            $category = match ($folder) {
                'images' => 'image',
                'videos' => 'video',
                'documents' => 'document',
                default => 'other',
            };

            $mimeType = $disk->mimeType($path) ?: 'application/octet-stream';
            $dimensions = @getimagesize($disk->path($path));

            Media::create([
                'path' => $path,
                'original_name' => basename($path),
                'mime_type' => $mimeType,
                'file_size' => (int) $disk->size($path),
                'category' => $category,
                'is_active' => true,
                'width' => $dimensions[0] ?? null,
                'height' => $dimensions[1] ?? null,
                'uploaded_by' => null,
                'metadata' => ['migrated_by' => 'media:organize'],
            ]);

            $registered++;
        }

        return $registered;
    }
}
