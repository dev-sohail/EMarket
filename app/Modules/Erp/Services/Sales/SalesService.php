<?php

namespace App\Modules\Erp\Services\Sales;

use App\Models\Batch;
use App\Models\Company;
use App\Models\CreditNote;
use App\Models\CreditNoteLine;
use App\Models\Customer;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteLine;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Modules\Erp\Services\Accounting\JournalService;
use App\Modules\Erp\Services\Inventory\BatchInventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesService
{
    public function __construct(
        protected Quote $quoteModel,
        protected QuoteLine $quoteLineModel,
        protected Order $orderModel,
        protected OrderLine $orderLineModel,
        protected DeliveryNote $dnModel,
        protected DeliveryNoteLine $dnLineModel,
        protected Invoice $invoiceModel,
        protected InvoiceLine $invoiceLineModel,
        protected CreditNote $cnModel,
        protected CreditNoteLine $cnLineModel,
        protected Customer $customerModel,
        protected Product $productModel,
        protected ProductVariant $variantModel,
        protected Location $locationModel,
        protected Batch $batchModel,
        protected Company $companyModel,
        protected BatchInventoryService $inventoryService,
        protected JournalService $journalService
    ) {}

    /**
     * Create a new quote
     */
    public function createQuote(
        string $companyId,
        array $data
    ): Quote {
        return DB::transaction(function () use ($companyId, $data) {
            $lines = $data['lines'] ?? [];

            $quote = $this->quoteModel->create([
                'company_id' => $companyId,
                'quote_number' => $this->getNextQuoteNumber($companyId),
                'customer_id' => $data['customer_id'],
                'quote_date' => $data['quote_date'] ?? now()->toDateString(),
                'valid_until' => $data['valid_until'] ?? now()->addDays(30)->toDateString(),
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);

            $subtotal = 0;
            $taxAmount = 0;
            $discountAmount = 0;

            foreach ($lines as $line) {
                $product = $this->productModel->findOrFail($line['product_id']);
                $variant = $line['variant_id'] ? $this->variantModel->find($line['variant_id']) : null;

                $unitPrice = $line['unit_price'];
                $qty = $line['qty'];
                $taxRate = $line['tax_rate'] ?? 0;
                $discountPercent = $line['discount_percent'] ?? 0;

                $lineSubtotal = $unitPrice * $qty;
                $lineDiscount = $lineSubtotal * ($discountPercent / 100);
                $lineTax = ($lineSubtotal - $lineDiscount) * ($taxRate / 100);
                $lineTotal = $lineSubtotal - $lineDiscount + $lineTax;

                $this->quoteLineModel->create([
                    'quote_id' => $quote->_id,
                    'product_id' => $line['product_id'],
                    'variant_id' => $line['variant_id'] ?? null,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'tax_rate' => $taxRate,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $lineDiscount,
                    'line_total' => $lineTotal,
                    'notes' => $line['notes'] ?? null,
                ]);

                $subtotal += $lineSubtotal;
                $taxAmount += $lineTax;
                $discountAmount += $lineDiscount;
            }

            $quote->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $subtotal + $taxAmount - $discountAmount,
            ]);

            return $quote->load('lines.product', 'lines.variant', 'customer');
        });
    }

    /**
     * Convert quote to order
     */
    public function convertQuoteToOrder(string $quoteId, array $data = []): Order
    {
        return DB::transaction(function () use ($quoteId, $data) {
            $quote = $this->quoteModel->with('lines')->findOrFail($quoteId);

            if ($quote->status !== 'sent' && $quote->status !== 'accepted') {
                throw ValidationException::withMessages([
                    'quote' => 'Quote must be sent or accepted to convert',
                ]);
            }

            $order = $this->orderModel->create([
                'company_id' => $quote->company_id,
                'order_number' => $this->getNextOrderNumber($quote->company_id),
                'customer_id' => $quote->customer_id,
                'quote_id' => $quote->_id,
                'location_id' => $data['location_id'] ?? $quote->customer->default_location_id ?? $this->getDefaultLocation($quote->company_id),
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'required_date' => $data['required_date'] ?? null,
                'status' => 'draft',
                'channel' => $data['channel'] ?? 'b2b',
                'currency' => $quote->currency ?? 'PKR',
                'exchange_rate' => $quote->exchange_rate ?? 1,
                'notes' => $data['notes'] ?? $quote->notes,
            ]);

            foreach ($quote->lines as $qLine) {
                $this->orderLineModel->create([
                    'order_id' => $order->_id,
                    'product_id' => $qLine->product_id,
                    'variant_id' => $qLine->variant_id,
                    'qty_ordered' => $qLine->qty,
                    'qty_allocated' => 0,
                    'qty_shipped' => 0,
                    'unit_price' => $qLine->unit_price,
                    'tax_rate' => $qLine->tax_rate,
                    'discount_percent' => $qLine->discount_percent,
                    'discount_amount' => $qLine->discount_amount,
                    'line_total' => $qLine->line_total,
                ]);
            }

            // Update totals from lines
            $orderLines = $this->orderLineModel->where('order_id', $order->_id)->get();
            $subtotal = $orderLines->sum('line_total');
            $taxAmount = $orderLines->sum('tax_rate') * $subtotal / 100; // Simplified
            $discountAmount = $orderLines->sum('discount_amount');

            $order->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $subtotal + $taxAmount - $discountAmount,
            ]);

            $quote->update(['status' => 'converted']);

            return $order->load('lines.product', 'lines.variant', 'customer', 'location');
        });
    }

    /**
     * Confirm order (allocate stock)
     */
    public function confirmOrder(string $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            $order = $this->orderModel->with('lines')->findOrFail($orderId);

            if ($order->status !== 'draft') {
                throw ValidationException::withMessages([
                    'order' => 'Only draft orders can be confirmed',
                ]);
            }

            // Check stock availability
            foreach ($order->lines as $line) {
                $available = $this->inventoryService->getAvailableStock(
                    $order->company_id,
                    $line->product_id,
                    $line->variant_id,
                    $order->location_id
                );

                if ($available < $line->qty_ordered) {
                    throw ValidationException::withMessages([
                        'stock' => "Insufficient stock for {$line->product->name}. Available: {$available}",
                    ]);
                }
            }

            $order->update(['status' => 'confirmed']);

            return $order->fresh();
        });
    }

    /**
     * Create Delivery Note from Order
     */
    public function createDeliveryNote(
        string $companyId,
        array $data
    ): DeliveryNote {
        return DB::transaction(function () use ($companyId, $data) {
            $order = $this->orderModel->with('lines')->findOrFail($data['order_id']);
            $lines = $data['lines'] ?? [];

            if ($order->status !== 'confirmed' && $order->status !== 'partial') {
                throw ValidationException::withMessages([
                    'order' => 'Order must be confirmed to create delivery note',
                ]);
            }

            $dn = $this->dnModel->create([
                'company_id' => $companyId,
                'dn_number' => $this->getNextDNNumber($companyId),
                'order_id' => $order->_id,
                'customer_id' => $order->customer_id,
                'location_id' => $data['location_id'] ?? $order->location_id,
                'delivery_date' => $data['delivery_date'] ?? now()->toDateString(),
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'delivered_by' => $data['delivered_by'] ?? auth()->id(),
            ]);

            foreach ($lines as $line) {
                $orderLine = $this->orderLineModel->findOrFail($line['order_line_id']);
                $qtyDelivered = $line['qty_delivered'];

                if ($qtyDelivered > ($orderLine->qty_ordered - $orderLine->qty_shipped)) {
                    throw ValidationException::withMessages([
                        'qty_delivered' => 'Delivered quantity exceeds ordered quantity',
                    ]);
                }

                $this->dnLineModel->create([
                    'dn_id' => $dn->_id,
                    'order_line_id' => $orderLine->_id,
                    'product_id' => $orderLine->product_id,
                    'variant_id' => $orderLine->variant_id,
                    'batch_id' => $line['batch_id'] ?? null,
                    'qty_delivered' => $qtyDelivered,
                    'qty_returned' => 0,
                ]);

                // Update order line shipped qty
                $orderLine->increment('qty_shipped', $qtyDelivered);

                // Issue from inventory using FIFO
                if ($qtyDelivered > 0) {
                    $this->inventoryService->issueStock(
                        $order->company_id,
                        $orderLine->product_id,
                        $orderLine->variant_id,
                        $order->location_id,
                        $qtyDelivered,
                        $orderLine->unit_price,
                        $line['batch_id'] ?? null,
                        'delivery',
                        $dn->_id
                    );
                }
            }

            // Update order status
            $totalOrdered = $order->lines->sum('qty_ordered');
            $totalShipped = $order->lines->sum('qty_shipped');

            if ($totalShipped >= $totalOrdered) {
                $order->update(['status' => 'shipped']);
            } elseif ($totalShipped > 0) {
                $order->update(['status' => 'partial']);
            }

            return $dn->load('lines.product', 'lines.variant', 'lines.batch', 'customer', 'location');
        });
    }

    /**
     * Post Delivery Note
     */
    public function postDeliveryNote(string $dnId): DeliveryNote
    {
        return DB::transaction(function () use ($dnId) {
            $dn = $this->dnModel->findOrFail($dnId);

            if ($dn->status !== 'draft') {
                throw ValidationException::withMessages([
                    'dn' => 'Only draft delivery notes can be posted',
                ]);
            }

            $dn->update(['status' => 'delivered']);

            return $dn->fresh();
        });
    }

    /**
     * Create Invoice from Delivery Note
     */
    public function createInvoiceFromDn(
        string $companyId,
        array $data
    ): Invoice {
        return DB::transaction(function () use ($companyId, $data) {
            $dn = $this->dnModel->with('lines')->findOrFail($data['dn_id']);
            $lines = $data['lines'] ?? [];

            $invoice = $this->invoiceModel->create([
                'company_id' => $companyId,
                'invoice_number' => $this->getNextInvoiceNumber($companyId),
                'customer_id' => $dn->customer_id,
                'dn_id' => $dn->_id,
                'order_id' => $dn->order_id,
                'currency' => $data['currency'] ?? 'PKR',
                'exchange_rate' => $data['exchange_rate'] ?? 1,
                'invoice_date' => $data['invoice_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? now()->addDays(30)->toDateString(),
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);

            $subtotal = 0;
            $taxAmount = 0;
            $discountAmount = 0;

            foreach ($lines as $line) {
                $dnLine = $this->dnLineModel->findOrFail($line['dn_line_id']);
                $qty = $line['qty'] ?? $dnLine->qty_delivered;
                $unitPrice = $line['unit_price'] ?? $dnLine->orderLine?->unit_price ?? 0;
                $taxRate = $line['tax_rate'] ?? 0;
                $discountPercent = $line['discount_percent'] ?? 0;

                $lineSubtotal = $unitPrice * $qty;
                $lineDiscount = $lineSubtotal * ($discountPercent / 100);
                $lineTax = ($lineSubtotal - $lineDiscount) * ($taxRate / 100);
                $lineTotal = $lineSubtotal - $lineDiscount + $lineTax;

                $this->invoiceLineModel->create([
                    'invoice_id' => $invoice->_id,
                    'order_line_id' => $dnLine->order_line_id,
                    'product_id' => $dnLine->product_id,
                    'variant_id' => $dnLine->variant_id,
                    'batch_id' => $dnLine->batch_id,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'tax_rate' => $taxRate,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $lineDiscount,
                    'line_total' => $lineTotal,
                ]);

                $subtotal += $lineSubtotal;
                $taxAmount += $lineTax;
                $discountAmount += $lineDiscount;
            }

            $invoice->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $subtotal + $taxAmount - $discountAmount,
            ]);

            $dn->update(['status' => 'invoiced']);

            return $invoice->load('lines.product', 'lines.variant', 'lines.batch', 'customer', 'deliveryNote');
        });
    }

    /**
     * Post Invoice (create journal entry)
     */
    public function postInvoice(string $invoiceId): Invoice
    {
        return DB::transaction(function () use ($invoiceId) {
            $invoice = $this->invoiceModel->with('lines.product', 'customer')->findOrFail($invoiceId);

            if ($invoice->status !== 'draft') {
                throw ValidationException::withMessages([
                    'invoice' => 'Only draft invoices can be posted',
                ]);
            }

            // Create journal entry for sales
            $this->journalService->createSalesInvoiceEntry($invoice->company_id, [
                'invoice_id' => $invoice->_id,
                'invoice_number' => $invoice->invoice_number,
                'invoice_date' => $invoice->invoice_date,
                'customer_name' => $invoice->customer->getFullNameAttribute(),
                'subtotal' => $invoice->subtotal,
                'tax_amount' => $invoice->tax_amount,
                'discount_amount' => $invoice->discount_amount,
                'total_amount' => $invoice->total_amount,
                'sales_account_id' => $this->getDefaultSalesAccount($invoice->company_id),
                'ar_account_id' => $invoice->customer->receivable_account_id ?? $this->getDefaultARAccount($invoice->company_id),
                'tax_account_id' => $this->getDefaultTaxAccount($invoice->company_id),
                'discount_account_id' => $this->getDefaultDiscountAccount($invoice->company_id),
                'currency' => $invoice->currency,
            ]);

            $invoice->update(['status' => 'posted']);

            return $invoice->fresh();
        });
    }

    /**
     * Create Credit Note
     */
    public function createCreditNote(
        string $companyId,
        array $data
    ): CreditNote {
        return DB::transaction(function () use ($companyId, $data) {
            $invoice = $this->invoiceModel->with('lines')->findOrFail($data['invoice_id']);
            $lines = $data['lines'] ?? [];

            $cn = $this->cnModel->create([
                'company_id' => $companyId,
                'cn_number' => $this->getNextCNNumber($companyId),
                'invoice_id' => $invoice->_id,
                'customer_id' => $invoice->customer_id,
                'cn_date' => $data['cn_date'] ?? now()->toDateString(),
                'reason' => $data['reason'] ?? 'return',
                'status' => 'draft',
            ]);

            $totalAmount = 0;

            foreach ($lines as $line) {
                $invoiceLine = $this->invoiceLineModel->findOrFail($line['invoice_line_id']);
                $qty = $line['qty'];

                if ($qty > $invoiceLine->qty) {
                    throw ValidationException::withMessages([
                        'qty' => 'Credit quantity exceeds invoiced quantity',
                    ]);
                }

                $unitPrice = $invoiceLine->unit_price;
                $taxRate = $invoiceLine->tax_rate;
                $discountPercent = $invoiceLine->discount_percent;

                $lineSubtotal = $unitPrice * $qty;
                $lineDiscount = $lineSubtotal * ($discountPercent / 100);
                $lineTax = ($lineSubtotal - $lineDiscount) * ($taxRate / 100);
                $lineTotal = $lineSubtotal - $lineDiscount + $lineTax;

                $this->cnLineModel->create([
                    'cn_id' => $cn->_id,
                    'invoice_line_id' => $invoiceLine->_id,
                    'product_id' => $invoiceLine->product_id,
                    'variant_id' => $invoiceLine->variant_id,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'tax_rate' => $taxRate,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $lineDiscount,
                    'line_total' => $lineTotal,
                    'reason' => $data['reason'] ?? 'return',
                ]);

                $totalAmount += $lineTotal;

                // Restore stock if return
                if ($data['reason'] === 'return' && $qty > 0) {
                    $this->inventoryService->receiveStock(
                        $invoice->company_id,
                        $invoiceLine->product_id,
                        $invoiceLine->variant_id,
                        $invoice->customer->default_location_id ?? $this->getDefaultLocation($invoice->company_id),
                        $qty,
                        $invoiceLine->unit_price,
                        null,
                        null,
                        null,
                        'return',
                        $cn->_id,
                        null,
                        null
                    );
                }
            }

            $cn->update(['total_amount' => $totalAmount]);

            return $cn->load('lines.product', 'lines.variant', 'invoice', 'customer');
        });
    }

    /**
     * Post Credit Note
     */
    public function postCreditNote(string $cnId): CreditNote
    {
        return DB::transaction(function () use ($cnId) {
            $cn = $this->cnModel->findOrFail($cnId);

            if ($cn->status !== 'draft') {
                throw ValidationException::withMessages([
                    'cn' => 'Only draft credit notes can be posted',
                ]);
            }

            // Create reversal journal entry
            $this->journalService->createJournalEntry($cn->company_id, [
                'entry_date' => $cn->cn_date,
                'reference_type' => CreditNote::class,
                'reference_id' => $cn->_id,
                'description' => "Credit Note {$cn->cn_number} - {$cn->reason}",
                'lines' => $cn->lines->map(function ($line) {
                    return [
                        'account_id' => $line->product->sales_account_id ?? $this->getDefaultSalesAccount($cn->company_id),
                        'debit' => $line->line_total,
                        'credit' => 0,
                        'description' => "CN {$cn->cn_number} - {$line->product->name}",
                    ];
                })->toArray(),
            ]);

            $cn->update(['status' => 'posted']);

            return $cn->fresh();
        });
    }

    /**
     * Get next quote number
     */
    protected function getNextQuoteNumber(string $companyId): string
    {
        $year = now()->year;
        $prefix = "QUO-{$year}-";

        $last = $this->quoteModel
            ->where('company_id', $companyId)
            ->where('quote_number', 'like', $prefix.'%')
            ->orderBy('quote_number', 'desc')
            ->value('quote_number');

        if ($last) {
            $num = (int) str_replace($prefix, '', $last);

            return $prefix.str_pad($num + 1, 6, '0', STR_PAD_LEFT);
        }

        return $prefix.'000001';
    }

    /**
     * Get next order number
     */
    protected function getNextOrderNumber(string $companyId): string
    {
        $year = now()->year;
        $prefix = "SO-{$year}-";

        $last = $this->orderModel
            ->where('company_id', $companyId)
            ->where('order_number', 'like', $prefix.'%')
            ->orderBy('order_number', 'desc')
            ->value('order_number');

        if ($last) {
            $num = (int) str_replace($prefix, '', $last);

            return $prefix.str_pad($num + 1, 6, '0', STR_PAD_LEFT);
        }

        return $prefix.'000001';
    }

    /**
     * Get next DN number
     */
    protected function getNextDNNumber(string $companyId): string
    {
        $year = now()->year;
        $prefix = "DN-{$year}-";

        $last = $this->dnModel
            ->where('company_id', $companyId)
            ->where('dn_number', 'like', $prefix.'%')
            ->orderBy('dn_number', 'desc')
            ->value('dn_number');

        if ($last) {
            $num = (int) str_replace($prefix, '', $last);

            return $prefix.str_pad($num + 1, 6, '0', STR_PAD_LEFT);
        }

        return $prefix.'000001';
    }

    /**
     * Get next invoice number
     */
    protected function getNextInvoiceNumber(string $companyId): string
    {
        $year = now()->year;
        $prefix = "INV-{$year}-";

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
     * Get next CN number
     */
    protected function getNextCNNumber(string $companyId): string
    {
        $year = now()->year;
        $prefix = "CN-{$year}-";

        $last = $this->cnModel
            ->where('company_id', $companyId)
            ->where('cn_number', 'like', $prefix.'%')
            ->orderBy('cn_number', 'desc')
            ->value('cn_number');

        if ($last) {
            $num = (int) str_replace($prefix, '', $last);

            return $prefix.str_pad($num + 1, 6, '0', STR_PAD_LEFT);
        }

        return $prefix.'000001';
    }

    /**
     * Get default location
     */
    protected function getDefaultLocation(string $companyId): ?string
    {
        return $this->locationModel
            ->where('company_id', $companyId)
            ->where('is_default', true)
            ->value('_id');
    }

    /**
     * Get default accounts
     */
    protected function getDefaultSalesAccount(string $companyId): string
    {
        return $this->accountModel
            ->where('company_id', $companyId)
            ->where('code', 'like', '40%') // Revenue accounts
            ->value('_id') ?? '';
    }

    protected function getDefaultARAccount(string $companyId): string
    {
        return $this->accountModel
            ->where('company_id', $companyId)
            ->where('code', 'like', '11%') // Accounts receivable
            ->value('_id') ?? '';
    }

    protected function getDefaultTaxAccount(string $companyId): string
    {
        return $this->accountModel
            ->where('company_id', $companyId)
            ->where('code', 'like', '21%') // Tax payable
            ->value('_id') ?? '';
    }

    protected function getDefaultDiscountAccount(string $companyId): string
    {
        return $this->accountModel
            ->where('company_id', $companyId)
            ->where('code', 'like', '41%') // Discount given
            ->value('_id') ?? '';
    }
}
