<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBannerRequest;
use App\Http\Requests\Admin\UpdateBannerRequest;
use App\Models\Banner;
use App\Models\Media;
use App\Modules\Content\Contracts\MediaLibraryServiceInterface;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BannerController extends Controller
{
    public function __construct(protected MediaLibraryServiceInterface $mediaLibrary) {}

    private function normalizeDates(array $validated): array
    {
        foreach (['starts_at', 'ends_at'] as $field) {
            if (! empty($validated[$field])) {
                // Validation accepts any parseable date (including the
                // `Y-m-d H:i:s` format used by the database), while the form
                // sends `datetime-local` values. Parsing here must handle both
                // or a valid POST becomes a 500 in createFromFormat().
                $validated[$field] = Carbon::parse($validated[$field])->toDateTimeString();
            }
        }

        return $validated;
    }

    /**
     * Every placement uses the same media contract, so normalize the optional
     * presentation fields here instead of relying on database defaults. A blank
     * checkbox must become false explicitly; absent checkboxes are the common
     * case and HTML never posts them.
     */
    private function normalizeMediaFields(
        array $validated,
        Request $request,
        string $position,
        ?Banner $banner = null
    ): array {
        $layouts = [
            'homepage' => 'split',
            'promotional' => 'overlay',
            'sale' => 'color',
            'footer' => 'split',
        ];

        $defaults = [
            'media_type' => 'image',
            'background_type' => 'none',
            'layout' => $layouts[$position] ?? 'split',
            'overlay_opacity' => 35,
        ];

        foreach ($defaults as $field => $default) {
            if (! array_key_exists($field, $validated)) {
                $validated[$field] = $banner?->{$field} ?: $default;
            }
        }

        foreach (['video_path', 'poster_path', 'mobile_image', 'background_image', 'background_video'] as $field) {
            if (! array_key_exists($field, $validated) && $banner) {
                $validated[$field] = $banner->{$field};
            }
        }

        foreach (['autoplay', 'muted', 'loop'] as $field) {
            $validated[$field] = $request->boolean($field);
        }

        return $validated;
    }

    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'position' => 'nullable|in:homepage,promotional,footer,sale',
            'status' => 'nullable|in:active,inactive',
            'state' => 'nullable|in:live,scheduled,expired',
            'sort_by' => 'nullable|in:sort_order,title,position,starts_at,ends_at,created_at',
            'sort_order' => 'nullable|in:asc,desc',
        ]);

        $filters = array_filter($request->only([
            'search', 'position', 'status', 'state', 'sort_by', 'sort_order',
        ]), fn ($value) => $value !== null && $value !== '');

        $now = Carbon::now();

        $query = Banner::query()
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(fn ($w) => $w
                ->where('title', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('subtitle', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('cta_text', 'like', '%'.addcslashes($search, '%_\\').'%'),
            ))
            ->when($filters['position'] ?? null, fn ($q, $position) => $q->where('position', $position))
            ->when(($filters['status'] ?? null) === 'active', fn ($q) => $q->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($q) => $q->where('is_active', false));

        $state = $filters['state'] ?? null;

        if ($state === 'live') {
            $query->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
        } elseif ($state === 'scheduled') {
            $query->whereNotNull('starts_at')->where('starts_at', '>', $now);
        } elseif ($state === 'expired') {
            $query->whereNotNull('ends_at')->where('ends_at', '<', $now);
        }

        $sortBy = $filters['sort_by'] ?? 'sort_order';
        $sortOrder = $filters['sort_order'] ?? 'asc';

        $banners = $query->orderBy($sortBy, $sortOrder)
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total' => Banner::count(),
            'live' => Banner::where('is_active', true)
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
                ->count(),
            'scheduled' => Banner::whereNotNull('starts_at')->where('starts_at', '>', $now)->count(),
            'expired' => Banner::whereNotNull('ends_at')->where('ends_at', '<', $now)->count(),
        ];

        return view('admin.banners.index', compact('banners', 'filters', 'stats'));
    }

    public function create()
    {
        return view('admin.banners.create');
    }

    public function store(StoreBannerRequest $request)
    {
        $validated = $request->validated();

        // `image_path` / `images_path` are the Media picker's transport fields, not columns.
        $pickedImage = $validated['image_path'] ?? null;
        $pickedImages = array_values(array_filter((array) ($validated['images_path'] ?? [])));
        unset($validated['image_path'], $validated['images_path']);

        if (! empty($validated['media_id'] ?? null)) {
            $media = Media::where('_id', $validated['media_id'])->first();
            if ($media) {
                if ($media->category === 'video') {
                    $validated['media_type'] = 'video';
                    $validated['video_path'] = $media->path;
                } else {
                    $validated['media_type'] = 'image';
                    $validated['image'] = $media->path;
                }
            }
            unset($validated['images']);
        }

        $position = $request->input('position');

        if (($validated['media_type'] ?? 'image') === 'video') {
            // A video slide has no image carousel; keep the two media stores
            // from disagreeing about what the storefront should render.
            $validated['images'] = [];
            $validated['image'] = null;
        }

        if ($position === 'sale') {
            unset($validated['image'], $validated['images']);
        } elseif ($position === 'homepage') {
            // Homepage hero: picked images become the carousel list.
            if (! empty($pickedImages)) {
                // De-duplicate so one asset picked twice cannot occupy two
                // slides; keep the first occurrence and cap at five.
                $validated['images'] = array_values(array_slice(array_unique($pickedImages), 0, 5));
                $validated['image'] = null;
            } elseif (filled($pickedImage)) {
                $validated['image'] = $pickedImage;
                $validated['images'] = [];
            }
        } else {
            // promotional / footer: a single image.
            if (filled($pickedImage)) {
                $validated['image'] = $pickedImage;
                $validated['images'] = [];
            }
        }

        $validated = $this->normalizeMediaFields($validated, $request, $position);
        $validated = $this->mapStatus($validated);
        $validated = $this->normalizeDates($validated);

        Banner::create($validated);

        return redirect()->route('admin.banners.index')
            ->with('success', 'Banner created successfully.');
    }

    public function edit(Banner $banner)
    {
        return view('admin.banners.edit', compact('banner'));
    }

    public function update(UpdateBannerRequest $request, Banner $banner)
    {
        $validated = $request->validated();

        // `image_path` / `images_path` are the Media picker's transport fields, not columns.
        $pickedImage = $validated['image_path'] ?? null;
        $pickedImages = array_values(array_filter((array) ($validated['images_path'] ?? [])));
        $replacePaths = (array) ($validated['replace_images_path'] ?? []);
        unset($validated['image_path'], $validated['images_path'], $validated['replace_images_path']);

        if (! empty($validated['media_id'] ?? null)) {
            $media = Media::where('_id', $validated['media_id'])->first();
            if ($media) {
                if ($media->category === 'video') {
                    $validated['media_type'] = 'video';
                    $validated['video_path'] = $media->path;
                } else {
                    $validated['media_type'] = 'image';
                    $validated['image'] = $media->path;
                }
            }
            unset($validated['images']);
        }

        $position = $request->input('position');

        if (($validated['media_type'] ?? 'image') === 'video') {
            if (! empty($banner->images) || filled($banner->image)) {
                $this->pruneOrphanedImages($banner, []);
            }
            $validated['images'] = [];
            $validated['image'] = null;
        }

        if ($position === 'sale') {
            $this->deleteBannerFiles($banner);
            $validated['image'] = null;
            $validated['images'] = [];
        } elseif ($position === 'homepage') {
            // Homepage hero carousel: merge existing_images + replacements + new picks.
            // Keep the original keys so replace_images_path[idx] still lines up
            // when a different slot was removed and the list has gaps.
            $existing = array_filter((array) ($validated['existing_images'] ?? []), fn ($path) => filled($path));

            // Run whenever the carousel form sent anything, so removals (a
            // disabled row) and replacements save even with no new pick.
            if ($existing || $replacePaths || $pickedImages) {
                // Apply replacements: replace_images_path[idx] overrides existing_images[idx]
                foreach ($replacePaths as $slot => $path) {
                    if (filled($path) && array_key_exists($slot, $existing)) {
                        $existing[$slot] = $path;
                    }
                }

                $merged = array_values(array_unique(array_filter(array_merge(array_values($existing), $pickedImages))));
                $this->pruneOrphanedImages($banner, $merged);
                $validated['images'] = array_slice($merged, 0, 5);
                $validated['image'] = null;
            } elseif (filled($pickedImage)) {
                // Import a single image when the banner had no carousel rows.
                $validated['image'] = $pickedImage;
                $validated['images'] = [];
            }
        } else {
            // promotional / footer: a single image.
            if (filled($pickedImage) && $pickedImage !== ($validated['image'] ?? $banner->image)) {
                $this->deleteBannerFiles($banner);
                $validated['image'] = $pickedImage;
                $validated['images'] = [];
            }
        }

        unset($validated['existing_images']);

        $validated = $this->normalizeMediaFields($validated, $request, $position, $banner);
        $validated = $this->mapStatus($validated, $banner);
        $validated = $this->normalizeDates($validated);

        $banner->update($validated);

        return redirect()->route('admin.banners.index')
            ->with('success', 'Banner updated successfully.');
    }

    private function mapStatus(array $validated, ?Banner $banner = null): array
    {
        $status = $validated['status'] ?? null;

        if (! $status) {
            // No status submitted: keep existing values
            if ($banner) {
                $validated['is_active'] = $banner->is_active;
                $validated['starts_at'] = $banner->starts_at;
                $validated['ends_at'] = $banner->ends_at;
            }
            unset($validated['status']);

            return $validated;
        }

        if ($status === 'publish') {
            $validated['is_active'] = true;
            $validated['starts_at'] = null;
            $validated['ends_at'] = null;
        } elseif ($status === 'schedule') {
            $validated['is_active'] = true;
            // starts_at / ends_at come from the form
        } elseif ($status === 'unpublish') {
            $validated['is_active'] = false;
            $validated['starts_at'] = null;
            $validated['ends_at'] = null;
        }

        unset($validated['status']);

        return $validated;
    }

    private function deleteBannerFiles(Banner $banner): void
    {
        foreach (array_merge([$banner->image], $banner->images) as $path) {
            $this->mediaLibrary->deleteIfUnreferenced($path, $banner->getKey());
        }
    }

    /**
     * Delete banner files that are no longer referenced by the final list.
     */
    private function pruneOrphanedImages(Banner $banner, array $keep): void
    {
        $keep = array_flip($keep);

        foreach ($banner->images as $old) {
            if (! isset($keep[$old])) {
                $this->mediaLibrary->deleteIfUnreferenced($old, $banner->getKey());
            }
        }

        // `array_flip()` made the paths the keys and their old positions the
        // values. in_array() compared a path against those numeric positions,
        // so the legacy single image was deleted even when the carousel still
        // referenced it.
        if ($banner->image && ! array_key_exists($banner->image, $keep)) {
            $this->mediaLibrary->deleteIfUnreferenced($banner->image, $banner->getKey());
        }
    }

    public function destroy(Banner $banner)
    {
        // Capture paths before deletion, then remove only files that no other
        // Media Center consumer still uses.
        $paths = array_merge([$banner->image], $banner->images);

        $banner->delete();

        foreach ($paths as $path) {
            $this->mediaLibrary->deleteIfUnreferenced($path);
        }

        return redirect()->route('admin.banners.index')
            ->with('success', 'Banner deleted successfully.');
    }

    public function toggleStatus(Banner $banner)
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('success', 'Banner status updated.');
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'banners' => 'required|array',
            'banners.*' => 'exists:banners,_id',
        ]);

        foreach ($request->input('banners') as $index => $id) {
            Banner::where('_id', $id)->update(['sort_order' => $index]);
        }

        return response()->json(['success' => true]);
    }
}
