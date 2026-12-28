<?php

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMediaRequest;
use App\Http\Requests\Admin\UpdateMediaRequest;
use App\Models\Media;
use App\Modules\Content\Services\MediaLibraryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function __construct(protected MediaLibraryService $library) {}

    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'category' => 'nullable|in:image,video,document,other',
        ]);

        $query = Media::query()
            ->when($request->search, fn ($q, $search) => $q->where(fn ($w) => $w
                ->where('original_name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('path', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('mime_type', 'like', '%'.addcslashes($search, '%_\\').'%'),
            ))
            ->when($request->category, fn ($q, $category) => $q->where('category', $category))
            ->orderByDesc('created_at');

        $media = $query->paginate(24)->withQueryString();

        return view('admin.media.index', compact('media'));
    }

    /**
     * JSON feed for the reusable media picker. Returns the active library so
     * other admin forms (banners, logos, payment icons, …) can reuse an upload
     * instead of duplicating a file on every save.
     */
    public function picker(Request $request)
    {
        $request->validate([
            'accept' => 'nullable|in:image,video,document,all',
            'search' => 'nullable|string|max:255',
        ]);

        $accept = $request->input('accept', 'image');

        $media = Media::query()
            ->where('is_active', true)
            ->whereNotNull('path')
            ->where('path', '!=', '')
            ->when($accept !== 'all', fn ($q) => $q->where('category', $accept === 'document' ? 'document' : $accept))
            ->when($request->search, fn ($q, $search) => $q->where(fn ($w) => $w
                ->where('original_name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('alt_text', 'like', '%'.addcslashes($search, '%_\\').'%'),
            ))
            ->orderByDesc('created_at')
            ->limit(60)
            ->get();

        return response()->json([
            'data' => $media->map(fn (Media $item) => [
                'id' => $item->getKey(),
                'name' => $item->original_name,
                'path' => $item->path,
                'url' => $item->url,
                'category' => $item->category,
                'mime_type' => $item->mime_type,
                'alt_text' => $item->alt_text,
            ])->values(),
        ]);
    }

    public function create()
    {
        return view('admin.media.create');
    }

    public function store(StoreMediaRequest $request)
    {
        $validated = $request->validated();
        $file = $request->file('file');

        $this->library->store(
            $file,
            $validated['category'],
            ['alt_text' => $validated['alt_text'] ?? null],
            compress: $validated['category'] === 'image'
        );

        return redirect()->route('admin.media.index')
            ->with('success', 'Media uploaded successfully.');
    }

    public function edit(Media $media)
    {
        return view('admin.media.edit', compact('media'));
    }

    public function update(UpdateMediaRequest $request, Media $media)
    {
        $validated = $request->validated();
        $category = $validated['category'] ?? $media->category;

        if ($request->hasFile('file')) {
            $this->library->replace(
                $media,
                $request->file('file'),
                $category,
                ['alt_text' => $validated['alt_text'] ?? null],
                compress: $category === 'image'
            );

            return redirect()->route('admin.media.index')
                ->with('success', 'Media updated successfully.');
        }

        // Changing the category of an existing record must also move its file
        // into that category's folder, otherwise the picker filter and disk
        // layout disagree.
        $newPath = $this->library->organizePath($media->path, $category);
        $oldPath = $media->path;

        if ($newPath && $newPath !== $oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->move($oldPath, $newPath);
            $validated['path'] = $newPath;
        }

        $media->update($validated);

        return redirect()->route('admin.media.index')
            ->with('success', 'Media updated successfully.');
    }

    public function destroy(Media $media)
    {
        $path = $media->path;

        // Soft-delete the library record so its id can still be audited, but
        // only remove the physical file when no other live record references it.
        $mediaId = $media->getKey();
        $media->delete();

        $this->library->deleteIfUnreferenced($path, exceptMediaId: $mediaId);

        return redirect()->route('admin.media.index')
            ->with('success', 'Media deleted successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:media,_id',
        ]);

        $deleted = 0;

        foreach ($request->input('ids') as $mediaId) {
            $media = Media::where('_id', $mediaId)->first();
            if (! $media) {
                continue;
            }

            $path = $media->path;
            $media->delete();
            $this->library->deleteIfUnreferenced($path, exceptMediaId: $mediaId);
            $deleted++;
        }

        return back()->with('success', "{$deleted} media item(s) deleted successfully.");
    }

    public function download(Media $media)
    {
        return Storage::disk('public')->download($media->path, $media->original_name);
    }

    public function toggleStatus(Media $media)
    {
        $media->update(['is_active' => ! $media->is_active]);

        return back()->with('success', 'Media status updated.');
    }
}
