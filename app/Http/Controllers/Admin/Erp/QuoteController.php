<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuoteController extends BaseController
{
    public function index(Request $request)
    {
        $query = Quote::with(['customer', 'company', 'createdBy'])
            ->orderByDesc('created_at');

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('quote_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('quote_date', '<=', $request->date_to);
        }

        $quotes = $query->paginate(25)->withQueryString();
        $customers = Customer::where('is_active', true)->get(['_id', 'name', 'email']);
        $statuses = ['draft', 'sent', 'accepted', 'rejected', 'expired', 'converted'];

        return view('admin.erp.sales.quotes.index', compact('quotes', 'customers', 'statuses'));
    }

    public function create()
    {
        $customers = Customer::where('is_active', true)->with('addresses')->get(['_id', 'name', 'email', 'phone']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $products = Product::where('is_active', true)->get(['_id', 'name', 'sku', 'sale_price']);
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);

        return view('admin.erp.sales.quotes.create', compact('customers', 'companies', 'products', 'locations'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'customer_id' => 'required|exists:customers,_id',
            'location_id' => 'required|exists:locations,_id',
            'quote_date' => 'required|date',
            'valid_until' => 'required|date|after_or_equal:quote_date',
            'status' => 'required|in:draft,sent,accepted,rejected,expired,converted',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'notes' => 'nullable|string',
            'terms' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.product_id' => 'required|exists:products,_id',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.unit_price' => 'required|numeric|min:0',
            'lines.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'lines.*.tax_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $linesData = $validated['lines'];
            unset($validated['lines']);

            $subtotal = 0;
            $taxAmount = 0;
            $discountAmount = 0;

            foreach ($linesData as $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
                $lineTaxable = $lineSubtotal - $lineDiscount;
                $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

                $subtotal += $lineSubtotal;
                $discountAmount += $lineDiscount;
                $taxAmount += $lineTax;
            }

            $validated['subtotal'] = $subtotal;
            $validated['tax_amount'] = $taxAmount;
            $validated['discount_amount'] = $discountAmount;
            $validated['total_amount'] = $subtotal - $discountAmount + $taxAmount;
            $validated['quote_number'] = 'QUO-'.now()->format('Ymd').'-'.str_pad(Quote::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);
            $validated['created_by'] = auth()->id();

            $quote = Quote::create($validated);

            foreach ($linesData as $index => $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
                $lineTaxable = $lineSubtotal - $lineDiscount;
                $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

                QuoteLine::create([
                    'quote_id' => $quote->_id,
                    'product_id' => $line['product_id'],
                    'sequence' => $index + 1,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_percent' => $line['discount_percent'] ?? 0,
                    'discount_amount' => $lineDiscount,
                    'tax_percent' => $line['tax_percent'] ?? 0,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTaxable + $lineTax,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.erp.sales.quotes.show', $quote)
                ->with('success', 'Quote created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Quote: '.$e->getMessage());
        }
    }

    public function show(Quote $quote)
    {
        $quote->load(['customer.addresses', 'company', 'createdBy', 'lines.product', 'orders']);

        return view('admin.erp.sales.quotes.show', compact('quote'));
    }

    public function edit(Quote $quote)
    {
        if (! in_array($quote->status, ['draft', 'sent'])) {
            return back()->with('error', 'Only draft or sent quotes can be edited.');
        }

        $customers = Customer::where('is_active', true)->with('addresses')->get(['_id', 'name', 'email', 'phone']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $products = Product::where('is_active', true)->get(['_id', 'name', 'sku', 'sale_price']);
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);

        $quote->load('lines.product');

        return view('admin.erp.sales.quotes.edit', compact('quote', 'customers', 'companies', 'products', 'locations'));
    }

    public function update(Request $request, Quote $quote)
    {
        if (! in_array($quote->status, ['draft', 'sent'])) {
            return back()->with('error', 'Only draft or sent quotes can be updated.');
        }

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'customer_id' => 'required|exists:customers,_id',
            'location_id' => 'required|exists:locations,_id',
            'quote_date' => 'required|date',
            'valid_until' => 'required|date|after_or_equal:quote_date',
            'status' => 'required|in:draft,sent,accepted,rejected,expired,converted',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'notes' => 'nullable|string',
            'terms' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.product_id' => 'required|exists:products,_id',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.unit_price' => 'required|numeric|min:0',
            'lines.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'lines.*.tax_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $linesData = $validated['lines'];
            unset($validated['lines']);

            $subtotal = 0;
            $taxAmount = 0;
            $discountAmount = 0;

            foreach ($linesData as $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
                $lineTaxable = $lineSubtotal - $lineDiscount;
                $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

                $subtotal += $lineSubtotal;
                $discountAmount += $lineDiscount;
                $taxAmount += $lineTax;
            }

            $validated['subtotal'] = $subtotal;
            $validated['tax_amount'] = $taxAmount;
            $validated['discount_amount'] = $discountAmount;
            $validated['total_amount'] = $subtotal - $discountAmount + $taxAmount;

            $quote->update($validated);

            $quote->lines()->delete();

            foreach ($linesData as $index => $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
                $lineTaxable = $lineSubtotal - $lineDiscount;
                $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

                QuoteLine::create([
                    'quote_id' => $quote->_id,
                    'product_id' => $line['product_id'],
                    'sequence' => $index + 1,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_percent' => $line['discount_percent'] ?? 0,
                    'discount_amount' => $lineDiscount,
                    'tax_percent' => $line['tax_percent'] ?? 0,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTaxable + $lineTax,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.erp.sales.quotes.show', $quote)
                ->with('success', 'Quote updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Quote: '.$e->getMessage());
        }
    }

    public function destroy(Quote $quote)
    {
        if (! in_array($quote->status, ['draft', 'cancelled'])) {
            return back()->with('error', 'Only draft or cancelled quotes can be deleted.');
        }

        $quote->lines()->delete();
        $quote->delete();

        return redirect()->route('admin.erp.sales.quotes.index')
            ->with('success', 'Quote deleted successfully.');
    }

    public function send(Request $request, Quote $quote)
    {
        if ($quote->status !== 'draft') {
            return back()->with('error', 'Only draft quotes can be sent.');
        }

        $quote->update(['status' => 'sent']);

        return back()->with('success', 'Quote sent to customer.');
    }

    public function accept(Request $request, Quote $quote)
    {
        if (! in_array($quote->status, ['draft', 'sent'])) {
            return back()->with('error', 'Only draft or sent quotes can be accepted.');
        }

        $quote->update(['status' => 'accepted', 'accepted_at' => now()]);

        return back()->with('success', 'Quote accepted by customer.');
    }

    public function reject(Request $request, Quote $quote)
    {
        if (! in_array($quote->status, ['draft', 'sent'])) {
            return back()->with('error', 'Only draft or sent quotes can be rejected.');
        }

        $quote->update(['status' => 'rejected']);

        return back()->with('success', 'Quote rejected.');
    }

    public function convertToOrder(Request $request, Quote $quote)
    {
        if ($quote->status !== 'accepted') {
            return back()->with('error', 'Only accepted quotes can be converted to orders.');
        }

        // This would typically be handled by a service
        return back()->with('success', 'Quote converted to order. (Implementation needed in service)');
    }
}
