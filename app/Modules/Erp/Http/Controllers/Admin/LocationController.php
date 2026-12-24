<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Company;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LocationController extends BaseController
{
    public function index(Request $request)
    {
        $query = Location::with('company')->orderBy('name');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $locations = $query->paginate(25)->withQueryString();
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $types = ['warehouse', 'store', 'office', 'other'];

        return view('admin.erp.master-data.locations.index', compact('locations', 'companies', 'types'));
    }

    public function create()
    {
        $companies = Company::where('is_active', true)->get(['_id', 'name']);

        return view('admin.erp.master-data.locations.create', compact('companies'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'code' => ['required', 'string', 'max:50', Rule::unique('locations', 'code')->where('company_id', $request->company_id)],
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:50',
            'parent_id' => 'nullable|exists:locations,_id',
            'address' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'settings' => 'nullable|json',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;

        if (! empty($validated['settings'])) {
            $validated['settings'] = json_decode($validated['settings'], true);
        } else {
            unset($validated['settings']);
        }

        DB::beginTransaction();
        try {
            $location = Location::create($validated);
            DB::commit();

            return redirect()->route('admin.erp.master-data.locations.show', $location)
                ->with('success', 'Location created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Location.');
        }
    }

    public function show(Location $location)
    {
        $location->load(['company', 'stockMovements']);

        return view('admin.erp.master-data.locations.show', compact('location'));
    }

    public function edit(Location $location)
    {
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $types = ['warehouse', 'store', 'office', 'other'];

        return view('admin.erp.master-data.locations.edit', compact('location', 'companies', 'types'));
    }

    public function update(Request $request, Location $location)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'code' => ['required', 'string', 'max:50', Rule::unique('locations', 'code')->where('company_id', $request->company_id)->ignore($location->_id, '_id')],
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:50',
            'parent_id' => 'nullable|exists:locations,_id',
            'address' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'settings' => 'nullable|json',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;

        if (! empty($validated['settings'])) {
            $validated['settings'] = json_decode($validated['settings'], true);
        } else {
            unset($validated['settings']);
        }

        DB::beginTransaction();
        try {
            $location->update($validated);
            DB::commit();

            return redirect()->route('admin.erp.master-data.locations.show', $location)
                ->with('success', 'Location updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Location.');
        }
    }

    public function destroy(Location $location)
    {
        if ($location->stockMovements()->exists()) {
            return back()->with('error', 'Cannot delete location with existing stock movements.');
        }

        $location->delete();

        return redirect()->route('admin.erp.master-data.locations.index')
            ->with('success', 'Location deleted successfully.');
    }

    public function toggleStatus(Request $request, Location $location)
    {
        $location->update(['is_active' => ! $location->is_active]);

        return back()->with('success', 'Location status updated.');
    }
}
