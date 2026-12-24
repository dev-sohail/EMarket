<?php

namespace App\Modules\Content\Services;

use App\Models\Media;
use App\Models\Setting;
use App\Modules\Content\Contracts\MediaLibraryServiceInterface;
use App\Modules\System\Services\Shared\ImageCompression;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Single write path for every public upload.
 *
 * Files are grouped by category under storage/app/public/media/{folder} and
 * registered in the Media Center table. Feature forms keep storing the path
 * in their existing columns, so no frontend contract changes; the Media Center
 * now owns the physical file and its metadata.
 */
class MediaLibraryService implements MediaLibraryServiceInterface
{
    public const CATEGORIES = ['image', 'video', 'document', 'other'];

    public const FOLDERS = [
        'image' => 'media/images',
        'video' => 'media/videos',
        'document' => 'media/documents',
        'other' => 'media/other',
    ];

    public const EXTENSION_CATEGORIES = [
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'heic', 'heif', 'avif', 'bmp'],
        'video' => ['mp4', 'm4v', 'webm', 'ogg', 'ogv', 'mov', 'avi', 'mkv'],
        'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'],
    ];

    public const FOLDER_NAMES = ['images', 'videos', 'documents', 'other'];

    /**
     * Every public table that stores a Media Center path. Kept in one place so
     * the organizer command and reference checks cannot drift apart.
     */
    public const REFERENCE_COLUMNS = [
        'media' => ['path'],
        'banners' => ['image', 'video_path', 'poster_path', 'mobile_image', 'background_image', 'background_video'],
        'products' => ['primary_image'],
        'product_variants' => ['image'],
        'product_images' => ['path'],
        'categories' => ['image'],
        'brands' => ['logo'],
        'blog_posts' => ['featured_image'],
        'pages' => ['og_image'],
        'popups' => ['image'],
        'review_images' => ['path'],
        'users' => ['avatar'],
        'payment_methods' => ['icon_path'],
        'attachments' => ['file_path'],
    ];

    public const SETTING_MEDIA_KEYS = ['store_logo', 'header_logo', 'footer_logo', 'favicon', 'home_promo_image'];

    /**
     * Legacy public folders and the category they always contained. Keeping
     * this map here means the organizer command and new uploads agree on where
     * a file belongs.
     */
    public const LEGACY_FOLDERS = [
        'products' => 'image',
        'product-variants' => 'image',
        'categories' => 'image',
        'brands' => 'image',
        'blogs' => 'image',
        'popups' => 'image',
        'reviews' => 'image',
        'avatars' => 'image',
        'settings' => 'image',
        'banners' => 'image',
        'payment-icons' => 'image',
        'attachments' => 'document',
        'media' => 'other', // Flat legacy Media Center rows: infer per file.
    ];

    public function __construct(protected ImageCompression $compression) {}

    public function folderFor(string $category): string
    {
        return self::FOLDERS[$this->normalizeCategory($category)] ?? self::FOLDERS['other'];
    }

    public function normalizeCategory(string $category, ?UploadedFile $file = null): string
    {
        $category = strtolower(trim($category));

        if (in_array($category, self::CATEGORIES, true)) {
            return $category;
        }

        if (str_starts_with($category, 'image/')) {
            return 'image';
        }

        if (str_starts_with($category, 'video/')) {
            return 'video';
        }

        $mime = $file?->getMimeType();

        if ($mime) {
            if (str_starts_with($mime, 'image/')) {
                return 'image';
            }

            if (str_starts_with($mime, 'video/')) {
                return 'video';
            }

            if (str_starts_with($mime, 'application/pdf') || str_starts_with($mime, 'text/')) {
                return 'document';
            }
        }

        return 'other';
    }

    /**
     * Store a file in the Media Center and return its library record.
     *
     * Image call sites opt into compression; video/document uploads are stored
     * untouched. A failed DB write removes the staged file so the library and
     * disk never disagree.
     */
    public function store(
        UploadedFile $file,
        string $category,
        array $attributes = [],
        bool $compress = false,
        int $maxWidth = 1400,
        int $quality = 82,
        ?string $subfolder = null
    ): Media {
        $data = $this->storeFile($file, $category, $attributes, $compress, $maxWidth, $quality, $subfolder);

        try {
            return DB::transaction(fn () => Media::create($data));
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($data['path']);

            throw $e;
        }
    }

    /**
     * Replace the file behind an existing Media Center record, preserving its
     * id so referencing tables do not need to be rewritten.
     */
    public function replace(
        Media $media,
        UploadedFile $file,
        string $category,
        array $attributes = [],
        bool $compress = false,
        int $maxWidth = 1400,
        int $quality = 82,
        ?string $subfolder = null
    ): Media {
        $oldPath = $media->path;
        $data = $this->storeFile($file, $category, $attributes, $compress, $maxWidth, $quality, $subfolder);

        try {
            DB::transaction(fn () => $media->update($data));
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($data['path']);

            throw $e;
        }

        if ($oldPath && $oldPath !== $media->path) {
            $this->deleteIfUnreferenced($oldPath);
        }

        return $media;
    }

    /**
     * Map any legacy path into its Media Center folder without moving the
     * file. Used by the organizer command and by imports that still receive
     * old feature-folder paths.
     */
    public function organizePath(mixed $path, ?string $category = null): ?string
    {
        $path = media_path($path);

        if ($path === null || preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
            return $path;
        }

        $fileName = basename($path);

        if (str_starts_with($path, 'media/')) {
            $parts = explode('/', $path);

            if (count($parts) >= 3 && in_array($parts[1], self::FOLDER_NAMES, true)) {
                return $path;
            }
        }

        $legacyCategory = null;

        foreach (self::LEGACY_FOLDERS as $folder => $legacyDefault) {
            if (str_starts_with($path, $folder.'/')) {
                $legacyCategory = $legacyDefault;
                break;
            }
        }

        // `other` is a folder, not a reliable content hint: the flat legacy
        // media/ folder held images and videos too. Let the extension decide.
        $resolved = $category ?: $legacyCategory;
        $resolved = $resolved === 'other' ? null : $resolved;

        return $this->folderFor($this->inferCategory($fileName, $resolved)).'/'.$fileName;
    }

    public function inferCategory(string $path, ?string $hint = null, ?string $mime = null): string
    {
        if ($hint && in_array($hint, self::CATEGORIES, true)) {
            return $hint;
        }

        if ($mime) {
            if (str_starts_with($mime, 'image/')) {
                return 'image';
            }

            if (str_starts_with($mime, 'video/')) {
                return 'video';
            }

            if (str_contains($mime, 'pdf') || str_starts_with($mime, 'text/')) {
                return 'document';
            }
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        foreach (self::EXTENSION_CATEGORIES as $category => $extensions) {
            if (in_array($extension, $extensions, true)) {
                return $category;
            }
        }

        return 'other';
    }

    /**
     * True when any live record still points at this path. Media Center files
     * are intentionally reusable, so a form must never delete a file another
     * banner/product/settings row is still rendering.
     */
    public function isReferenced(
        string $path,
        ?string $exceptBannerId = null,
        ?string $exceptMediaId = null
    ): bool {
        $path = media_path($path);

        if ($path === null) {
            return false;
        }

        foreach (self::REFERENCE_COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                $query = DB::table($table)->where($column, $path);

                if ($table === 'banners' && $exceptBannerId) {
                    $query->where('_id', '!=', $exceptBannerId);
                }

                // Soft-deleted library rows must not keep a file alive, and the
                // record being replaced/deleted must not count against itself.
                if ($table === 'media') {
                    if (Schema::hasColumn($table, 'deleted_at')) {
                        $query->whereNull('deleted_at');
                    }

                    if ($exceptMediaId) {
                        $query->where('_id', '!=', $exceptMediaId);
                    }
                }

                if ($query->exists()) {
                    return true;
                }
            }
        }

        if (Schema::hasTable('banners') && Schema::hasColumn('banners', 'images')) {
            $escaped = addcslashes($path, '%_\\');

            $query = DB::table('banners')->where('images', 'like', '%'.$escaped.'%');

            if ($exceptBannerId) {
                $query->where('_id', '!=', $exceptBannerId);
            }

            if ($query->exists()) {
                return true;
            }
        }

        if (Schema::hasTable('settings')) {
            // Setting::value is a json cast, so a raw DB comparison against a
            // bare path never matches the stored JSON string. Compare the
            // decoded values instead.
            $values = Setting::query()
                ->whereIn('key', self::SETTING_MEDIA_KEYS)
                ->pluck('value')
                ->all();

            if (in_array($path, $values, true)) {
                return true;
            }
        }

        return false;
    }

    public function deleteIfUnreferenced(
        ?string $path,
        ?string $exceptBannerId = null,
        ?string $exceptMediaId = null
    ): void {
        $path = media_path($path);

        if ($path === null || $this->isReferenced($path, $exceptBannerId, $exceptMediaId)) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function storeFile(
        UploadedFile $file,
        string $category,
        array $attributes,
        bool $compress,
        int $maxWidth,
        int $quality,
        ?string $subfolder = null
    ): array {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('The uploaded file is invalid.');
        }

        $resolvedCategory = $this->normalizeCategory($category, $file);
        $upload = $file;

        if ($compress && str_starts_with((string) $file->getMimeType(), 'image/')) {
            $upload = $this->compression->compress($file, $maxWidth, $quality);
        }

        $folder = $this->folderFor($resolvedCategory);

        if ($subfolder !== null && trim($subfolder) !== '') {
            $folder .= '/'.trim(str_replace('\\', '/', $subfolder), '/');
        }

        $path = $upload->store($folder, 'public');

        if (! is_string($path) || $path === '') {
            throw new InvalidArgumentException('The file could not be stored.');
        }

        $dimensions = @getimagesize($upload->getRealPath() ?: '');

        return [
            'path' => $path,
            'original_name' => $attributes['original_name'] ?? $file->getClientOriginalName(),
            'mime_type' => $attributes['mime_type'] ?? ($upload->getMimeType() ?: 'application/octet-stream'),
            'file_size' => $attributes['file_size'] ?? (int) $upload->getSize(),
            'category' => $resolvedCategory,
            'is_active' => $attributes['is_active'] ?? true,
            'alt_text' => $attributes['alt_text'] ?? null,
            'width' => $attributes['width'] ?? ($dimensions[0] ?? null),
            'height' => $attributes['height'] ?? ($dimensions[1] ?? null),
            'uploaded_by' => $attributes['uploaded_by'] ?? acting_user_id(),
            'metadata' => $attributes['metadata'] ?? [],
        ];
    }
}
