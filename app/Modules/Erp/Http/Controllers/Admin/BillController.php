<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Bill;
use App\Models\BillLine;
use App\Models\Company;
use App\Models\GoodsReceipt;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillController extends BaseController
{
    public function index(Request $request)
    {
        $query = Bill::with(['goodsReceipt.purchaseOrder.supplier', 'supplier', 'company'])
            ->orderByDesc('created_at');

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('bill_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('bill_date', '<=', $request->date_to);
        }

        $bills = $query->paginate(25)->withQueryString();
        $suppliers = Supplier::where('is_active', true)->get(['_id', 'name', 'code']);
        $statuses = ['draft', 'pending', 'approved', 'paid', 'partially_paid', 'overdue', 'cancelled'];

        return view('admin.erp.purchasing.bills.index', compact('bills', 'suppliers', 'statuses'));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::where('is_active', true)->get(['_id', 'name', 'code']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $goodsReceipts = GoodsReceipt::where('status', 'received')->get(['_id', 'grn_number']);

        return view('admin.erp.purchasing.bills.create', compact('suppliers', 'companies', 'goodsReceipts'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'lines' => array_values(array_filter($request->input('lines', []), function ($line) {
                return filled($line['description'] ?? null);
            })),
        ]);

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'supplier_id' => 'required|exists:suppliers,_id',
            'grn_id' => 'nullable|exists:goods_receipts,_id',
            'bill_number' => 'required|string|max:50|unique:bills,bill_number',
            'bill_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:bill_date',
            'status' => 'required|in:draft,pending,approved,paid,partially_paid,overdue,cancelled',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'lines' => 'required|array|min:1',
            'lines.*.description' => 'required|string|max:255',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.unit_price' => 'required|numeric|min:0',
            'lines.*.tax_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $linesData = $validated['lines'];
            unset($validated['lines']);

            $subtotal = 0;
            $taxAmount = 0;

            foreach ($linesData as $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineTax = $lineSubtotal * ($line['tax_percent'] ?? 0) / 100;

                $subtotal += $lineSubtotal;
                $taxAmount += $lineTax;
            }

            $validated['subtotal'] = $subtotal;
            $validated['tax_amount'] = $taxAmount;
            $validated['discount_amount'] = 0;
            $validated['total_amount'] = $subtotal + $taxAmount;

            $bill = Bill::create($validated);

            foreach ($linesData as $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineTax = $lineSubtotal * ($line['tax_percent'] ?? 0) / 100;

                BillLine::create([
                    'bill_id' => $bill->_id,
                    'description' => $line['description'],
                    'qty' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'tax_rate' => ($line['tax_percent'] ?? 0) / 100,
                    'line_total' => $lineSubtotal + $lineTax,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.erp.purchasing.bills.show', $bill)
                ->with('success', 'Bill created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Bill.');
        }
    }

    public function show(Bill $bill)
    {
        $bill->load(['goodsReceipt.purchaseOrder.supplier', 'supplier', 'company', 'lines', 'payments']);

        return view('admin.erp.purchasing.bills.show', compact('bill'));
    }

    public function edit(Bill $bill)
    {
        if (! in_array($bill->status, ['draft', 'pending'])) {
            return back()->with('error', 'Only draft or pending bills can be edited.');
        }

        $suppliers = Supplier::where('is_active', true)->get(['_id', 'name', 'code']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $goodsReceipts = GoodsReceipt::where('status', 'received')->get(['_id', 'grn_number']);

        $bill->load('lines');

        return view('admin.erp.purchasing.bills.edit', compact('bill', 'suppliers', 'companies', 'goodsReceipts'));
    }

    public function update(Request $request, Bill $bill)
    {
        if (! in_array($bill->status, ['draft', 'pending'])) {
            return back()->with('error', 'Only draft or pending bills can be updated.');
        }

        $request->merge([
            'lines' => array_values(array_filter($request->input('lines', []), function ($line) {
                return filled($line['description'] ?? null);
            })),
        ]);

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'supplier_id' => 'required|exists:suppliers,_id',
            'grn_id' => 'nullable|exists:goods_receipts,_id',
            'bill_number' => 'required|string|max:50|unique:bills,bill_number,'.$bill->_id.',_id',
            'bill_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:bill_date',
            'status' => 'required|in:draft,pending,approved,paid,partially_paid,overdue,cancelled',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'lines' => 'required|array|min:1',
            'lines.*.description' => 'required|string|max:255',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.unit_price' => 'required|numeric|min:0',
            'lines.*.tax_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $linesData = $validated['lines'];
            unset($validated['lines']);

            $subtotal = 0;
            $taxAmount = 0;

            foreach ($linesData as $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineTax = $lineSubtotal * ($line['tax_percent'] ?? 0) / 100;

                $subtotal += $lineSubtotal;
                $taxAmount += $lineTax;
            }

            $validated['subtotal'] = $subtotal;
            $validated['tax_amount'] = $taxAmount;
            $validated['discount_amount'] = 0;
            $validated['total_amount'] = $subtotal + $taxAmount;

            $bill->update($validated);

            $bill->lines()->delete();

            foreach ($linesData as $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineTax = $lineSubtotal * ($line['tax_percent'] ?? 0) / 100;

                BillLine::create([
                    'bill_id' => $bill->_id,
                    'description' => $line['description'],
                    'qty' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'tax_rate' => ($line['tax_percent'] ?? 0) / 100,
                    'line_total' => $lineSubtotal + $lineTax,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.erp.purchasing.bills.show', $bill)
                ->with('success', 'Bill updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Bill.');
        }
    }

    public function destroy(Bill $bill)
    {
        if (! in_array($bill->status, ['draft', 'cancelled'])) {
            return back()->with('error', 'Only draft or cancelled bills can be deleted.');
        }

        $bill->lines()->delete();
        $bill->delete();

        return redirect()->route('admin.erp.purchasing.bills.index')
            ->with('success', 'Bill deleted successfully.');
    }

    public function approve(Request $request, Bill $bill)
    {
        if (! in_array($bill->status, ['draft', 'pending'])) {
            return back()->with('error', 'Only draft or pending bills can be approved.');
        }

        $bill->update([
            'status' => 'approved',
        ]);

        return back()->with('success', 'Bill approved successfully.');
    }
}
