<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CompanyController extends BaseController
{
    public function index(Request $request)
    {
        $query = Company::orderBy('name');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('registration_number', 'like', "%{$search}%")
                    ->orWhere('ntn', 'like', "%{$search}%");
            });
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $companies = $query->paginate(25)->withQueryString();

        return view('admin.erp.master-data.companies.index', compact('companies'));
    }

    public function create()
    {
        return view('admin.erp.master-data.companies.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'registration_number' => 'nullable|string|max:100|unique:companies,registration_number',
            'ntn' => 'nullable|string|max:50',
            'strn' => 'nullable|string|max:50',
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
            $company = Company::create($validated);
            DB::commit();

            return redirect()->route('admin.erp.master-data.companies.show', $company)
                ->with('success', 'Company created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Company.');
        }
    }

    public function show(Company $company)
    {
        $company->load(['locations']);

        return view('admin.erp.master-data.companies.show', compact('company'));
    }

    public function edit(Company $company)
    {
        return view('admin.erp.master-data.companies.edit', compact('company'));
    }

    public function update(Request $request, Company $company)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'registration_number' => ['nullable', 'string', 'max:100', Rule::unique('companies', 'registration_number')->ignore($company->_id, '_id')],
            'ntn' => 'nullable|string|max:50',
            'strn' => 'nullable|string|max:50',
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
            $company->update($validated);
            DB::commit();

            return redirect()->route('admin.erp.master-data.companies.show', $company)
                ->with('success', 'Company updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Company.');
        }
    }

    public function destroy(Company $company)
    {
        if ($company->locations()->exists()) {
            return back()->with('error', 'Cannot delete company with existing locations.');
        }

        $company->delete();

        return redirect()->route('admin.erp.master-data.companies.index')
            ->with('success', 'Company deleted successfully.');
    }

    public function toggleStatus(Request $request, Company $company)
    {
        $company->update(['is_active' => ! $company->is_active]);

        return back()->with('success', 'Company status updated.');
    }
}
