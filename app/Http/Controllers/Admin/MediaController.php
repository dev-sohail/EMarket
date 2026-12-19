<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMediaRequest;
use App\Http\Requests\Admin\UpdateMediaRequest;
use App\Models\Media;
use App\Services\Shared\ImageCompression;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function __construct(protected ImageCompression $compression) {}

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

        $dimensions = @getimagesize($file->getRealPath());
        $width = $dimensions[0] ?? null;
        $height = $dimensions[1] ?? null;

        DB::beginTransaction();
        try {
            $path = $this->compression->compress($file, 1400, 82)->store('media', 'public');

            $media = Media::create([
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'category' => $validated['category'],
                'is_active' => true,
                'alt_text' => $validated['alt_text'] ?? null,
                'width' => $width,
                'height' => $height,
                'uploaded_by' => auth('admin')->user()?->getKey(),
                'metadata' => [],
            ]);

            DB::commit();

            return redirect()->route('admin.media.index')
                ->with('success', 'Media uploaded successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();

            if (isset($path)) {
                if ($path !== null) {
                    Storage::disk('public')->delete($path);
                }
            }

            throw $e;
        }
    }

    public function edit(Media $media)
    {
        return view('admin.media.edit', compact('media'));
    }

    public function update(UpdateMediaRequest $request, Media $media)
    {
        $validated = $request->validated();
        $oldPath = $media->path;
        $newPath = null;

        DB::beginTransaction();
        try {
            if ($request->hasFile('file')) {
                $file = $request->file('file');

                $dimensions = @getimagesize($file->getRealPath());
                $validated['width'] = $dimensions[0] ?? null;
                $validated['height'] = $dimensions[1] ?? null;
                $validated['path'] = $this->compression->compress($file, 1400, 82)->store('media', 'public');
                $validated['original_name'] = $file->getClientOriginalName();
                $validated['mime_type'] = $file->getMimeType();
                $validated['file_size'] = $file->getSize();

                $newPath = $validated['path'];
            }

            $media->update($validated);

            if ($newPath !== null && $oldPath !== $newPath) {
                Storage::disk('public')->delete($oldPath);
            }

            DB::commit();

            return redirect()->route('admin.media.index')
                ->with('success', 'Media updated successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }

            throw $e;
        }
    }

    public function destroy(Media $media)
    {
        $path = $media->path;

        DB::statement('DELETE FROM media WHERE _id = ?', [$media->getKey()]);

        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }

        return redirect()->route('admin.media.index')
            ->with('success', 'Media deleted successfully.');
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
