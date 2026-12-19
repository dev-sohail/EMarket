<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBannerRequest;
use App\Http\Requests\Admin\UpdateBannerRequest;
use App\Models\Banner;
use App\Models\Media;
use App\Services\Shared\ImageCompression;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class BannerController extends Controller
{
    public function __construct(protected ImageCompression $compression) {}

    private function normalizeDates(array $validated): array
    {
        foreach (['starts_at', 'ends_at'] as $field) {
            if (! empty($validated[$field])) {
                $validated[$field] = Carbon::createFromFormat('Y-m-d\TH:i', $validated[$field])->toDateTimeString();
            }
        }

        return $validated;
    }

    private function processImages($files): array
    {
        $paths = [];

        foreach ($files as $file) {
            $paths[] = $this->compression->compress($file, 1400, 82)->store('banners', 'public');
        }

        return $paths;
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

        // `image_path` / `images_path` are the Media picker's transport
        // fields, not columns: a fresh upload always wins over a picked path.
        $pickedImage = $validated['image_path'] ?? null;
        $pickedImages = array_values(array_filter((array) ($validated['images_path'] ?? [])));
        unset($validated['image_path'], $validated['images_path']);

        if (! empty($validated['media_id'] ?? null)) {
            $media = Media::where('_id', $validated['media_id'])->first();
            if ($media) {
                $validated['image'] = $media->path;
            }
            unset($validated['images']);
        }

        if ($request->input('position') === 'sale') {
            unset($validated['image']);
            unset($validated['images']);
        } elseif ($request->hasFile('images')) {
            $images = array_merge($this->processImages($request->file('images')), $pickedImages);
            $validated['images'] = array_slice($images, 0, 5);
            unset($validated['image']);
        } elseif (! empty($pickedImages)) {
            $validated['images'] = array_slice($pickedImages, 0, 5);
            unset($validated['image']);
        } elseif ($request->hasFile('image')) {
            $validated['image'] = $this->compression->compress($request->file('image'), 1400, 82)->store('banners', 'public');
        } elseif (filled($pickedImage)) {
            $validated['image'] = $pickedImage;
        }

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

        // `image_path` / `images_path` are the Media picker's transport
        // fields, not columns: a fresh upload always wins over a picked path.
        $pickedImage = $validated['image_path'] ?? null;
        $pickedImages = array_values(array_filter((array) ($validated['images_path'] ?? [])));
        unset($validated['image_path'], $validated['images_path']);

        if (! empty($validated['media_id'] ?? null)) {
            $media = Media::where('_id', $validated['media_id'])->first();
            if ($media) {
                $validated['image'] = $media->path;
            }
            unset($validated['images']);
        }

        $position = $request->input('position');

        if ($position === 'sale') {
            $this->deleteBannerFiles($banner);
            $validated['image'] = null;
            $validated['images'] = [];
        } elseif ($position === 'footer') {
            if ($request->hasFile('image')) {
                $this->deleteBannerFiles($banner);
                $validated['image'] = $this->compression->compress($request->file('image'), 1400, 82)->store('banners', 'public');
                $validated['images'] = [];
            } elseif (filled($pickedImage) && $pickedImage !== $banner->image) {
                $this->deleteBannerFiles($banner);
                $validated['image'] = $pickedImage;
                $validated['images'] = [];
            }
        } else {
            // homepage / promotional: multi-image merge (keep, replace, add)
            $merged = $this->mergeImages($request, $pickedImages);
            $this->pruneOrphanedImages($banner, $merged);
            $validated['images'] = $merged;
            $validated['image'] = null;
        }

        $validated = $this->normalizeDates($validated);

        $banner->update($validated);

        return redirect()->route('admin.banners.index')
            ->with('success', 'Banner updated successfully.');
    }

    private function deleteBannerFiles(Banner $banner): void
    {
        if ($banner->image) {
            Storage::disk('public')->delete($banner->image);
        }

        foreach ($banner->images as $img) {
            Storage::disk('public')->delete($img);
        }
    }

    /**
     * Merge the submitted image slots into the final list of stored paths,
     * reusing kept existing paths and compressing replaced/new files. Library
     * paths picked through the Media picker are appended last.
     */
    private function mergeImages(Request $request, array $pickedImages = []): array
    {
        $existing = $request->input('existing_images', []);
        $replace = $request->file('replace_images', []);
        $new = $request->file('images', []);

        $result = [];

        foreach ($existing as $slot => $path) {
            if (isset($replace[$slot]) && $replace[$slot] instanceof UploadedFile) {
                $result[] = $this->compression->compress($replace[$slot], 1400, 82)->store('banners', 'public');
            } else {
                $result[] = $path;
            }
        }

        foreach ((array) $new as $file) {
            if ($file instanceof UploadedFile) {
                $result[] = $this->compression->compress($file, 1400, 82)->store('banners', 'public');
            }
        }

        foreach ($pickedImages as $path) {
            $result[] = $path;
        }

        return array_slice($result, 0, 5);
    }

    /**
     * Delete banner files that are no longer referenced by the final list.
     */
    private function pruneOrphanedImages(Banner $banner, array $keep): void
    {
        $keep = array_flip($keep);

        foreach ($banner->images as $old) {
            if (! isset($keep[$old])) {
                Storage::disk('public')->delete($old);
            }
        }

        if ($banner->image && ! in_array($banner->image, $keep, true)) {
            Storage::disk('public')->delete($banner->image);
        }
    }

    public function destroy(Banner $banner)
    {
        if ($banner->image) {
            Storage::disk('public')->delete($banner->image);
        }

        foreach ($banner->images as $img) {
            Storage::disk('public')->delete($img);
        }

        $banner->delete();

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
