<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBannerRequest;
use App\Http\Requests\Admin\UpdateBannerRequest;
use App\Models\Banner;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BannerController extends Controller
{
    private function normalizeDates(array $validated): array
    {
        foreach (['starts_at', 'ends_at'] as $field) {
            if (! empty($validated[$field])) {
                $validated[$field] = Carbon::createFromFormat('Y-m-d\TH:i', $validated[$field])->toDateTimeString();
            }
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
            $media = App\Models\Media::where('_id', $validated['media_id'])->first();
            if ($media) {
                $validated['image'] = $media->path;
            }
            unset($validated['images']);
        }

        $position = $request->input('position');

        if ($position === 'sale') {
            unset($validated['image']);
            unset($validated['images']);
        } elseif ($position === 'footer') {
            if (filled($pickedImage)) {
                $validated['image'] = $pickedImage;
                $validated['images'] = [];
            }
        } else {
            // homepage / promotional: picked images become the carousel list
            if (! empty($pickedImages)) {
                $validated['images'] = array_slice($pickedImages, 0, 5);
                $validated['image'] = null;
            } elseif (filled($pickedImage)) {
                $validated['image'] = $pickedImage;
                $validated['images'] = [];
            }
        }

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
            $media = App\Models\Media::where('_id', $validated['media_id'])->first();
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
            if (filled($pickedImage) && $pickedImage !== ($validated['image'] ?? $banner->image)) {
                $this->deleteBannerFiles($banner);
                $validated['image'] = $pickedImage;
                $validated['images'] = [];
            }
        } else {
            // homepage / promotional: merge existing_images + replacements + new picks
            $existing = array_values(array_filter((array) ($validated['existing_images'] ?? [])));

            // Apply replacements: replace_images_path[idx] overrides existing_images[idx]
            foreach ($replacePaths as $slot => $path) {
                if (filled($path) && isset($existing[$slot])) {
                    $existing[$slot] = $path;
                }
            }

            $merged = array_values(array_filter(array_merge($existing, $pickedImages)));
            $this->pruneOrphanedImages($banner, $merged);
            $validated['images'] = array_slice($merged, 0, 5);
            $validated['image'] = null;
            unset($validated['existing_images']);
        }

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
        if ($banner->image) {
            Storage::disk('public')->delete($banner->image);
        }

        foreach ($banner->images as $img) {
            Storage::disk('public')->delete($img);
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
