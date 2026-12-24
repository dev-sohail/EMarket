<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBrandRequest;
use App\Http\Requests\Admin\UpdateBrandRequest;
use App\Models\Brand;
use App\Modules\Catalog\Services\BrandService;
use App\Modules\Content\Contracts\MediaLibraryServiceInterface;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    protected BrandService $brandService;

    public function __construct(BrandService $brandService, protected MediaLibraryServiceInterface $library)
    {
        $this->brandService = $brandService;
    }

    public function index(Request $request)
    {
        // Validated rather than trusted: these values go straight into where
        // clauses, so an unknown status would otherwise silently return the
        // unfiltered list instead of reporting the typo.
        $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,inactive',
        ]);

        $filters = $request->only(['search', 'status']);

        // The stat cards describe the whole brand list, so they are counted
        // before the filters below narrow the paginated query.
        $stats = [
            'total' => Brand::count(),
            'active' => Brand::where('is_active', true)->count(),
            'inactive' => Brand::where('is_active', false)->count(),
            'unused' => Brand::doesntHave('products')->count(),
        ];

        $brands = Brand::withCount('products')->latest();

        if (($filters['search'] ?? null) !== null && $filters['search'] !== '') {
            $needle = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['search']).'%';

            $brands->where(fn ($query) => $query
                ->where('name', 'like', $needle)
                ->orWhere('slug', 'like', $needle)
                ->orWhere('website', 'like', $needle)
            );
        }

        if (($filters['status'] ?? null) !== null && $filters['status'] !== '') {
            $brands->where('is_active', $filters['status'] === 'active');
        }

        return view('admin.brands.index', [
            'brands' => $brands->paginate(15)->withQueryString(),
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function create()
    {
        return view('admin.brands.create');
    }

    public function store(StoreBrandRequest $request)
    {
        $data = $request->validated();

        // The Media picker posts a library path into logo_path (a transport
        // field, not a column); a fresh upload always wins over it.
        unset($data['logo_path']);

        if ($request->hasFile('logo')) {
            $data['logo'] = $this->library->store($request->file('logo'), 'image', compress: true)->path;
        } elseif ($request->filled('logo_path')) {
            $data['logo'] = $this->library->organizePath($request->input('logo_path'), 'image');
        }

        $this->brandService->create($data);

        return redirect()->route('admin.brands.index')
            ->with('success', 'Brand created successfully.');
    }

    public function edit(Brand $brand)
    {
        return view('admin.brands.edit', compact('brand'));
    }

    public function update(UpdateBrandRequest $request, Brand $brand)
    {
        $data = $request->validated();

        unset($data['logo_path']);

        $oldLogo = $brand->logo;

        if ($request->hasFile('logo')) {
            $data['logo'] = $this->library->store($request->file('logo'), 'image', compress: true)->path;
        } elseif ($request->filled('logo_path') && $request->input('logo_path') !== $brand->logo) {
            $data['logo'] = $this->library->organizePath($request->input('logo_path'), 'image');
        }

        $this->brandService->update($brand->getKey(), $data);

        if ($oldLogo && ($data['logo'] ?? null) !== $oldLogo) {
            $this->library->deleteIfUnreferenced($oldLogo);
        }

        return redirect()->route('admin.brands.index')
            ->with('success', 'Brand updated successfully.');
    }

    public function destroy(Brand $brand)
    {
        try {
            $this->brandService->delete($brand->getKey());

            return redirect()->route('admin.brands.index')
                ->with('success', 'Brand deleted successfully.');
        } catch (\Exception $e) {
            report($e);

            return redirect()->route('admin.brands.index')
                ->with('error', 'Failed to delete brand. Please try again.');
        }
    }

    public function toggleStatus(Brand $brand)
    {
        $this->brandService->toggleStatus($brand);

        return back()->with('success', 'Brand status updated.');
    }

    public function toggleHome(Brand $brand)
    {
        $this->brandService->toggleHome($brand);

        return back()->with('success', 'Brand home visibility updated.');
    }
}
