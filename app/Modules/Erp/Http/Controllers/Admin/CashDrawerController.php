<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\CashDrawer;
use App\Models\PosShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CashDrawerController extends BaseController
{
    public function index(Request $request)
    {
        $query = CashDrawer::with(['posShift'])
            ->orderByDesc('created_at');

        if ($request->filled('pos_shift_id')) {
            $query->where('pos_shift_id', $request->pos_shift_id);
        }

        $cashDrawers = $query->paginate(25)->withQueryString();
        $posShifts = PosShift::orderByDesc('opened_at')->get(['_id', 'status', 'opened_at']);

        return view('admin.erp.pos.cash-drawers.index', compact('cashDrawers', 'posShifts'));
    }

    public function create()
    {
        $shifts = PosShift::where('status', 'open')->get(['_id', 'status', 'opened_at']);

        return view('admin.erp.pos.cash-drawers.create', compact('shifts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pos_shift_id' => 'required|exists:pos_shifts,_id',
            'name' => 'nullable|string|max:100',
            'code' => 'nullable|string|max:50|unique:cash_drawers,code',
            'denomination' => 'nullable|string|max:50',
            'count' => 'required|integer|min:0',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;

        DB::beginTransaction();
        try {
            $cashDrawer = CashDrawer::create($validated);
            DB::commit();

            return redirect()->route('admin.erp.pos.cash-drawers.show', $cashDrawer)
                ->with('success', 'Cash Drawer created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Cash Drawer.');
        }
    }

    public function show(CashDrawer $cashDrawer)
    {
        $cashDrawer->load(['posShift']);

        return view('admin.erp.pos.cash-drawers.show', compact('cashDrawer'));
    }

    public function edit(CashDrawer $cashDrawer)
    {
        $shifts = PosShift::get(['_id', 'status', 'opened_at']);

        return view('admin.erp.pos.cash-drawers.edit', compact('cashDrawer', 'shifts'));
    }

    public function update(Request $request, CashDrawer $cashDrawer)
    {
        $validated = $request->validate([
            'pos_shift_id' => 'required|exists:pos_shifts,_id',
            'name' => 'nullable|string|max:100',
            'code' => ['nullable', 'string', 'max:50', Rule::unique('cash_drawers', 'code')->ignore($cashDrawer->_id, '_id')],
            'denomination' => 'nullable|string|max:50',
            'count' => 'required|integer|min:0',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;

        DB::beginTransaction();
        try {
            $cashDrawer->update($validated);
            DB::commit();

            return redirect()->route('admin.erp.pos.cash-drawers.show', $cashDrawer)
                ->with('success', 'Cash Drawer updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Cash Drawer.');
        }
    }

    public function destroy(CashDrawer $cashDrawer)
    {
        $cashDrawer->delete();

        return redirect()->route('admin.erp.pos.cash-drawers.index')
            ->with('success', 'Cash Drawer deleted successfully.');
    }

    public function toggleStatus(Request $request, CashDrawer $cashDrawer)
    {
        $cashDrawer->update(['is_active' => ! $cashDrawer->is_active]);

        return back()->with('success', 'Cash Drawer status updated.');
    }

    public function countForm(CashDrawer $cashDrawer)
    {
        $cashDrawer->load(['posShift']);

        return view('admin.erp.pos.cash-drawers.count', compact('cashDrawer'));
    }

    public function count(Request $request, CashDrawer $cashDrawer)
    {
        $validated = $request->validate([
            'counted_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $difference = $validated['counted_amount'] - $cashDrawer->current_balance;

        $cashDrawer->update([
            'current_balance' => $validated['counted_amount'],
            'description' => $validated['notes'] ?? $cashDrawer->description,
        ]);

        return back()->with('success', 'Cash counted. Difference: '.number_format($difference, 2));
    }
}
