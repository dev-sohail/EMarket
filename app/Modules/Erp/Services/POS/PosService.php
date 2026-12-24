<?php

namespace App\Modules\Erp\Services\POS;

use App\Models\CashDrawer;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Location;
use App\Models\PaymentMethod;
use App\Models\PosShift;
use App\Models\PosTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Modules\Erp\Services\Accounting\JournalService;
use App\Modules\Erp\Services\Inventory\BatchInventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosService
{
    public function __construct(
        protected PosShift $shiftModel,
        protected PosTransaction $transactionModel,
        protected CashDrawer $drawerModel,
        protected Invoice $invoiceModel,
        protected InvoiceLine $invoiceLineModel,
        protected Customer $customerModel,
        protected Product $productModel,
        protected ProductVariant $variantModel,
        protected PaymentMethod $paymentMethodModel,
        protected Location $locationModel,
        protected BatchInventoryService $inventoryService,
        protected JournalService $journalService
    ) {}

    /**
     * Open a POS shift
     */
    public function openShift(
        string $companyId,
        string $userId,
        float $openingFloat,
        array $cashBreakdown = []
    ): PosShift {
        return DB::transaction(function () use ($companyId, $userId, $openingFloat, $cashBreakdown) {
            // Check if there's already an open shift for this company/user
            $openShift = $this->shiftModel
                ->where('company_id', $companyId)
                ->where('status', 'open')
                ->first();

            if ($openShift) {
                throw ValidationException::withMessages([
                    'shift' => 'There is already an open shift',
                ]);
            }

            $shift = $this->shiftModel->create([
                'company_id' => $companyId,
                'user_id' => $userId,
                'status' => 'open',
                'opened_at' => now(),
                'opening_float' => $openingFloat,
                'expected_cash' => $openingFloat,
            ]);

            // Record cash breakdown
            foreach ($cashBreakdown as $denomination => $count) {
                $this->drawerModel->create([
                    'pos_shift_id' => $shift->_id,
                    'denomination' => $denomination,
                    'count' => $count,
                    'amount' => $denomination * $count,
                ]);
            }

            return $shift->load('user');
        });
    }

    /**
     * Close a POS shift
     */
    public function closeShift(
        string $shiftId,
        float $actualCash,
        array $cashBreakdown = []
    ): PosShift {
        return DB::transaction(function () use ($shiftId, $actualCash, $cashBreakdown) {
            $shift = $this->shiftModel->findOrFail($shiftId);

            if ($shift->status !== 'open') {
                throw ValidationException::withMessages([
                    'shift' => 'Shift is not open',
                ]);
            }

            $expectedCash = $shift->opening_float + $shift->total_sales - $shift->total_refunds;
            $cashVariance = $actualCash - $expectedCash;

            // Update cash drawer counts
            foreach ($cashBreakdown as $denomination => $count) {
                $drawer = $this->drawerModel
                    ->where('pos_shift_id', $shiftId)
                    ->where('denomination', $denomination)
                    ->first();

                if ($drawer) {
                    $drawer->update([
                        'count' => $count,
                        'amount' => $denomination * $count,
                    ]);
                } else {
                    $this->drawerModel->create([
                        'pos_shift_id' => $shiftId,
                        'denomination' => $denomination,
                        'count' => $count,
                        'amount' => $denomination * $count,
                    ]);
                }
            }

            $shift->update([
                'status' => 'closed',
                'closed_at' => now(),
                'actual_cash' => $actualCash,
                'cash_variance' => $cashVariance,
            ]);

            // Generate Z-report
            $zReport = $this->generateZReport($shiftId);
            $shift->update(['z_report' => $zReport]);

            return $shift->fresh()->load('user', 'cashDrawers');
        });
    }

    /**
     * Process a POS sale
     */
    public function processSale(
        string $shiftId,
        array $data
    ): Invoice {
        return DB::transaction(function () use ($shiftId, $data) {
            $shift = $this->shiftModel->findOrFail($shiftId);

            if ($shift->status !== 'open') {
                throw ValidationException::withMessages([
                    'shift' => 'Shift is not open',
                ]);
            }

            $lines = $data['lines'] ?? [];
            $payments = $data['payments'] ?? [];
            $customerId = $data['customer_id'] ?? null;

            // Create invoice
            $invoice = $this->invoiceModel->create([
                'company_id' => $shift->company_id,
                'invoice_number' => $this->getNextPOSInvoiceNumber($shift->company_id),
                'customer_id' => $customerId,
                'pos_shift_id' => $shift->_id,
                'currency' => $data['currency'] ?? 'PKR',
                'exchange_rate' => $data['exchange_rate'] ?? 1,
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->toDateString(),
                'status' => 'posted',
                'subtotal' => 0,
                'tax_amount' => 0,
                'discount_amount' => 0,
                'total_amount' => 0,
                'paid_amount' => 0,
            ]);

            $subtotal = 0;
            $taxAmount = 0;
            $discountAmount = 0;

            foreach ($lines as $line) {
                $product = $this->productModel->findOrFail($line['product_id']);
                $variant = $line['variant_id'] ? $this->variantModel->find($line['variant_id']) : null;

                $qty = $line['qty'];
                $unitPrice = $line['unit_price'];
                $taxRate = $line['tax_rate'] ?? 0;
                $discountPercent = $line['discount_percent'] ?? 0;

                // Check stock
                $available = $this->inventoryService->getAvailableStock(
                    $shift->company_id,
                    $product->_id,
                    $variant?->_id,
                    null
                );

                if ($available < $qty) {
                    throw ValidationException::withMessages([
                        'stock' => "Insufficient stock for {$product->name}. Available: {$available}",
                    ]);
                }

                $lineSubtotal = $unitPrice * $qty;
                $lineDiscount = $lineSubtotal * ($discountPercent / 100);
                $lineTax = ($lineSubtotal - $lineDiscount) * ($taxRate / 100);
                $lineTotal = $lineSubtotal - $lineDiscount + $lineTax;

                $this->invoiceLineModel->create([
                    'invoice_id' => $invoice->_id,
                    'product_id' => $product->_id,
                    'variant_id' => $variant?->_id,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'tax_rate' => $taxRate,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $lineDiscount,
                    'line_total' => $lineTotal,
                ]);

                // Issue from inventory
                $this->inventoryService->issueStock(
                    $shift->company_id,
                    $product->_id,
                    $variant?->_id,
                    null,
                    $qty,
                    $unitPrice,
                    null,
                    'pos_sale',
                    $invoice->_id
                );

                $subtotal += $lineSubtotal;
                $taxAmount += $lineTax;
                $discountAmount += $lineDiscount;
            }

            $totalAmount = $subtotal + $taxAmount - $discountAmount;

            // Process payments
            $paidAmount = 0;
            foreach ($payments as $payment) {
                $paymentMethod = $this->paymentMethodModel->findOrFail($payment['payment_method_id']);
                $amount = $payment['amount'];

                $this->transactionModel->create([
                    'pos_shift_id' => $shift->_id,
                    'invoice_id' => $invoice->_id,
                    'type' => 'sale',
                    'amount' => $amount,
                    'payment_method_id' => $paymentMethod->_id,
                    'offline_id' => $payment['offline_id'] ?? null,
                    'sync_status' => $payment['offline_id'] ? 'pending' : 'synced',
                    'synced_at' => $payment['offline_id'] ? null : now(),
                ]);

                $paidAmount += $amount;
            }

            $invoice->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
            ]);

            // Update shift totals
            $shift->increment('total_sales', $totalAmount);
            $shift->increment('transaction_count');

            return $invoice->load('lines.product', 'lines.variant', 'customer', 'posShift');
        });
    }

    /**
     * Process a POS refund
     */
    public function processRefund(
        string $shiftId,
        string $originalInvoiceId,
        array $data
    ): Invoice {
        return DB::transaction(function () use ($shiftId, $originalInvoiceId, $data) {
            $shift = $this->shiftModel->findOrFail($shiftId);

            if ($shift->status !== 'open') {
                throw ValidationException::withMessages([
                    'shift' => 'Shift is not open',
                ]);
            }

            $originalInvoice = $this->invoiceModel->with('lines')->findOrFail($originalInvoiceId);
            $lines = $data['lines'] ?? [];
            $payments = $data['payments'] ?? [];

            // Create refund invoice (negative amounts)
            $refundInvoice = $this->invoiceModel->create([
                'company_id' => $shift->company_id,
                'invoice_number' => 'REF-'.$this->getNextPOSInvoiceNumber($shift->company_id),
                'customer_id' => $originalInvoice->customer_id,
                'pos_shift_id' => $shift->_id,
                'currency' => $originalInvoice->currency,
                'exchange_rate' => $originalInvoice->exchange_rate,
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->toDateString(),
                'status' => 'posted',
                'subtotal' => 0,
                'tax_amount' => 0,
                'discount_amount' => 0,
                'total_amount' => 0,
                'paid_amount' => 0,
            ]);

            $subtotal = 0;
            $taxAmount = 0;
            $discountAmount = 0;

            foreach ($lines as $line) {
                $originalLine = $this->invoiceLineModel->findOrFail($line['invoice_line_id']);
                $qty = $line['qty'];

                if ($qty > $originalLine->qty) {
                    throw ValidationException::withMessages([
                        'qty' => 'Refund quantity exceeds original quantity',
                    ]);
                }

                $unitPrice = $originalLine->unit_price;
                $taxRate = $originalLine->tax_rate;
                $discountPercent = $originalLine->discount_percent;

                $lineSubtotal = -($unitPrice * $qty);
                $lineDiscount = -($lineSubtotal * ($discountPercent / 100));
                $lineTax = -($lineSubtotal - $lineDiscount) * ($taxRate / 100);
                $lineTotal = $lineSubtotal - $lineDiscount + $lineTax;

                $this->invoiceLineModel->create([
                    'invoice_id' => $refundInvoice->_id,
                    'product_id' => $originalLine->product_id,
                    'variant_id' => $originalLine->variant_id,
                    'batch_id' => $originalLine->batch_id,
                    'qty' => -$qty,
                    'unit_price' => $unitPrice,
                    'tax_rate' => $taxRate,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $lineDiscount,
                    'line_total' => $lineTotal,
                ]);

                // Restore stock
                $this->inventoryService->receiveStock(
                    $shift->company_id,
                    $originalLine->product_id,
                    $originalLine->variant_id,
                    null,
                    $qty,
                    $unitPrice,
                    null,
                    null,
                    null,
                    'pos_refund',
                    $refundInvoice->_id,
                    null,
                    null
                );

                $subtotal += $lineSubtotal;
                $taxAmount += $lineTax;
                $discountAmount += $lineDiscount;
            }

            $totalAmount = $subtotal + $taxAmount - $discountAmount;

            // Process refund payments (negative amounts)
            $paidAmount = 0;
            foreach ($payments as $payment) {
                $paymentMethod = $this->paymentMethodModel->findOrFail($payment['payment_method_id']);
                $amount = -$payment['amount']; // Negative for refund

                $this->transactionModel->create([
                    'pos_shift_id' => $shift->_id,
                    'invoice_id' => $refundInvoice->_id,
                    'type' => 'refund',
                    'amount' => $amount,
                    'payment_method_id' => $paymentMethod->_id,
                    'sync_status' => 'synced',
                    'synced_at' => now(),
                ]);

                $paidAmount += $amount;
            }

            $refundInvoice->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
            ]);

            // Update shift totals
            $shift->increment('total_refunds', abs($totalAmount));
            $shift->increment('transaction_count');

            return $refundInvoice->load('lines.product', 'lines.variant', 'customer', 'posShift');
        });
    }

    /**
     * Get next POS invoice number
     */
    protected function getNextPOSInvoiceNumber(string $companyId): string
    {
        $year = now()->year;
        $prefix = "POS-{$year}-";

        $last = $this->invoiceModel
            ->where('company_id', $companyId)
            ->where('invoice_number', 'like', $prefix.'%')
            ->orderBy('invoice_number', 'desc')
            ->value('invoice_number');

        if ($last) {
            $num = (int) str_replace($prefix, '', $last);

            return $prefix.str_pad($num + 1, 6, '0', STR_PAD_LEFT);
        }

        return $prefix.'000001';
    }

    /**
     * Generate Z-report for a shift
     */
    protected function generateZReport(string $shiftId): array
    {
        $shift = $this->shiftModel->with('transactions.invoice', 'cashDrawers')->findOrFail($shiftId);

        $salesByPaymentMethod = $shift->transactions
            ->where('type', 'sale')
            ->groupBy('payment_method_id')
            ->map(function ($transactions) {
                return [
                    'payment_method' => $transactions->first()->paymentMethod?->name ?? 'Unknown',
                    'count' => $transactions->count(),
                    'amount' => $transactions->sum('amount'),
                ];
            })->values()->toArray();

        $refundsByPaymentMethod = $shift->transactions
            ->where('type', 'refund')
            ->groupBy('payment_method_id')
            ->map(function ($transactions) {
                return [
                    'payment_method' => $transactions->first()->paymentMethod?->name ?? 'Unknown',
                    'count' => $transactions->count(),
                    'amount' => $transactions->sum('amount'),
                ];
            })->values()->toArray();

        $cashBreakdown = $shift->cashDrawers->map(function ($drawer) {
            return [
                'denomination' => $drawer->denomination,
                'count' => $drawer->count,
                'amount' => $drawer->amount,
            ];
        })->toArray();

        return [
            'shift' => [
                'id' => $shift->_id,
                'device' => null,
                'user' => $shift->user?->name,
                'opened_at' => $shift->opened_at,
                'closed_at' => $shift->closed_at,
                'opening_float' => $shift->opening_float,
                'expected_cash' => $shift->expected_cash,
                'actual_cash' => $shift->actual_cash,
                'cash_variance' => $shift->cash_variance,
                'total_sales' => $shift->total_sales,
                'total_refunds' => $shift->total_refunds,
                'transaction_count' => $shift->transaction_count,
            ],
            'sales_by_payment_method' => $salesByPaymentMethod,
            'refunds_by_payment_method' => $refundsByPaymentMethod,
            'cash_breakdown' => $cashBreakdown,
        ];
    }
}
