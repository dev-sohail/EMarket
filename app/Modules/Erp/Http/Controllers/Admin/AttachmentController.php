<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Attachment;
use App\Models\Company;
use App\Modules\Content\Contracts\MediaLibraryServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends BaseController
{
    public function __construct(protected MediaLibraryServiceInterface $library) {}

    public function index(Request $request)
    {
        $query = Attachment::with(['company', 'attachable', 'uploadedBy'])
            ->orderByDesc('created_at');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->filled('attachable_type')) {
            $query->where('attachable_type', $request->attachable_type);
        }
        if ($request->filled('attachable_id')) {
            $query->where('attachable_id', $request->attachable_id);
        }
        if ($request->filled('mime_type')) {
            $query->where('mime_type', 'like', $request->mime_type.'%');
        }

        $attachments = $query->paginate(25)->withQueryString();
        $companies = Company::where('is_active', true)->get(['_id', 'name']);

        // Get distinct attachable types
        $attachableTypes = Attachment::distinct('attachable_type')->pluck('attachable_type');

        return view('admin.erp.master-data.attachments.index', compact('attachments', 'companies', 'attachableTypes'));
    }

    public function create()
    {
        $companies = Company::where('is_active', true)->get(['_id', 'name']);

        return view('admin.erp.master-data.attachments.create', compact('companies'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'attachable_type' => 'nullable|string|max:255',
            'attachable_id' => 'nullable|string|max:100',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'file' => 'required|file|max:20480', // 20MB
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
            'is_public' => 'boolean',
        ]);

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getMimeType();
        $size = $file->getSize();
        $extension = $file->getClientOriginalExtension();

        $category = $this->library->inferCategory($originalName, null, $mimeType);
        $path = $this->library->store(
            $file,
            $category,
            [
                'original_name' => $originalName,
                'mime_type' => $mimeType,
                'file_size' => $size,
            ],
            subfolder: 'attachments/'.$validated['company_id']
        )->path;

        $validated['file_path'] = $path;
        $validated['original_name'] = $originalName;
        $validated['mime_type'] = $mimeType;
        $validated['size'] = $size;
        $validated['extension'] = $extension;
        $validated['uploaded_by'] = auth()->id();
        $validated['is_public'] = $validated['is_public'] ?? false;
        $validated['tags'] = $validated['tags'] ?? [];

        DB::beginTransaction();
        try {
            $attachment = Attachment::create($validated);
            DB::commit();

            return redirect()->route('admin.erp.master-data.attachments.show', $attachment)
                ->with('success', 'Attachment uploaded successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            Storage::disk('public')->delete($path);

            return back()->withInput()->with('error', 'Failed to upload Attachment. Please try again.');
        }
    }

    public function show(Attachment $attachment)
    {
        $attachment->load(['company', 'attachable', 'uploadedBy']);

        return view('admin.erp.master-data.attachments.show', compact('attachment'));
    }

    public function download(Attachment $attachment)
    {
        if (! Storage::disk('public')->exists($attachment->file_path)) {
            return back()->with('error', 'File not found.');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->original_name);
    }

    public function destroy(Attachment $attachment)
    {
        DB::beginTransaction();
        try {
            $path = $attachment->file_path;

            $attachment->delete();
            DB::commit();

            $this->library->deleteIfUnreferenced($path);

            return redirect()->route('admin.erp.master-data.attachments.index')
                ->with('success', 'Attachment deleted successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return back()->with('error', 'Failed to delete Attachment. Please try again.');
        }
    }

    public function togglePublic(Request $request, Attachment $attachment)
    {
        $attachment->update(['is_public' => ! $attachment->is_public]);

        return back()->with('success', 'Attachment visibility updated.');
    }
}
