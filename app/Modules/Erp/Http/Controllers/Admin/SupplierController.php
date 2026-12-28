<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Company;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplierController extends BaseController
{
    public function index(Request $request)
    {
        $query = Supplier::with('company')->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $suppliers = $query->paginate(25)->withQueryString();
        $companies = Company::where('is_active', true)->get(['_id', 'name']);

        return view('admin.erp.purchasing.suppliers.index', compact('suppliers', 'companies'));
    }

    public function create()
    {
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $paymentTerms = ['immediate', 'net_7', 'net_15', 'net_30', 'net_45', 'net_60', 'net_90'];

        return view('admin.erp.purchasing.suppliers.create', compact('companies', 'paymentTerms'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'code' => 'required|string|max:50|unique:suppliers,code',
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:1000',
            'ntn' => 'nullable|string|max:50',
            'strn' => 'nullable|string|max:50',
            'payment_terms' => 'nullable|string|max:50',
            'credit_limit' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'bank_details' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['bank_details'] = filled($validated['bank_details'] ?? null)
            ? json_encode(['note' => $validated['bank_details']])
            : null;

        DB::beginTransaction();
        try {
            $supplier = Supplier::create($validated);
            DB::commit();

            return redirect()->route('admin.erp.purchasing.suppliers.show', $supplier)
                ->with('success', 'Supplier created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Supplier.');
        }
    }

    public function show(Supplier $supplier)
    {
        $supplier->load(['company', 'purchaseOrders', 'goodsReceipts', 'bills']);

        $totalBills = $supplier->bills()->sum('total_amount');
        $totalPaid = $supplier->bills()->sum('paid_amount');

        $stats = [
            'total_pos' => $supplier->purchaseOrders()->count(),
            'pending_pos' => $supplier->purchaseOrders()->whereIn('status', ['confirmed', 'partial_received'])->count(),
            'total_bills' => $supplier->bills()->count(),
            'pending_bills' => $supplier->bills()->whereIn('status', ['pending', 'approved', 'partially_paid', 'overdue'])->sum('total_amount'),
            'total_paid' => $totalPaid,
            'outstanding' => $totalBills - $totalPaid,
        ];

        return view('admin.erp.purchasing.suppliers.show', compact('supplier', 'stats'));
    }

    public function edit(Supplier $supplier)
    {
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $paymentTerms = ['immediate', 'net_7', 'net_15', 'net_30', 'net_45', 'net_60', 'net_90'];

        return view('admin.erp.purchasing.suppliers.edit', compact('supplier', 'companies', 'paymentTerms'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'code' => ['required', 'string', 'max:50', Rule::unique('suppliers', 'code')->ignore($supplier->_id, '_id')],
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:1000',
            'ntn' => 'nullable|string|max:50',
            'strn' => 'nullable|string|max:50',
            'payment_terms' => 'nullable|string|max:50',
            'credit_limit' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'bank_details' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['bank_details'] = filled($validated['bank_details'] ?? null)
            ? json_encode(['note' => $validated['bank_details']])
            : null;

        DB::beginTransaction();
        try {
            $supplier->update($validated);
            DB::commit();

            return redirect()->route('admin.erp.purchasing.suppliers.show', $supplier)
                ->with('success', 'Supplier updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Supplier.');
        }
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->purchaseOrders()->exists() || $supplier->bills()->exists() || $supplier->payments()->exists()) {
            return back()->with('error', 'Cannot delete supplier with existing transactions.');
        }

        $supplier->delete();

        return redirect()->route('admin.erp.purchasing.suppliers.index')
            ->with('success', 'Supplier deleted successfully.');
    }

    public function toggleStatus(Request $request, Supplier $supplier)
    {
        $supplier->update(['is_active' => ! $supplier->is_active]);

        return back()->with('success', 'Supplier status updated.');
    }
}
