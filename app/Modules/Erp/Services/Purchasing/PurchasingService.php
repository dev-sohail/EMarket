<?php

namespace App\Modules\Erp\Services\Purchasing;

use App\Models\Batch;
use App\Models\Bill;
use App\Models\BillLine;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptLine;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Supplier;
use App\Modules\Erp\Services\Accounting\JournalService;
use App\Modules\Erp\Services\Inventory\BatchInventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchasingService
{
    public function __construct(
        protected PurchaseOrder $poModel,
        protected PurchaseOrderLine $poLineModel,
        protected GoodsReceipt $grnModel,
        protected GoodsReceiptLine $grnLineModel,
        protected Bill $billModel,
        protected BillLine $billLineModel,
        protected Supplier $supplierModel,
        protected Product $productModel,
        protected ProductVariant $variantModel,
        protected Location $locationModel,
        protected Batch $batchModel,
        protected BatchInventoryService $inventoryService,
        protected JournalService $journalService
    ) {}

    /**
     * Create a new purchase order
     */
    public function createPurchaseOrder(
        string $companyId,
        array $data
    ): PurchaseOrder {
        return DB::transaction(function () use ($companyId, $data) {
            $lines = $data['lines'] ?? [];

            $po = $this->poModel->create([
                'company_id' => $companyId,
                'po_number' => $this->getNextPONumber($companyId),
                'supplier_id' => $data['supplier_id'],
                'location_id' => $data['location_id'],
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'required_date' => $data['required_date'] ?? null,
                'status' => 'draft',
                'currency' => $data['currency'] ?? 'PKR',
                'exchange_rate' => $data['exchange_rate'] ?? 1,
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

                $this->poLineModel->create([
                    'po_id' => $po->_id,
                    'product_id' => $line['product_id'],
                    'variant_id' => $line['variant_id'] ?? null,
                    'qty_ordered' => $qty,
                    'qty_received' => 0,
                    'qty_billed' => 0,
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

            $po->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $subtotal + $taxAmount - $discountAmount,
            ]);

            return $po->load('lines.product', 'lines.variant', 'supplier', 'location');
        });
    }

    /**
     * Approve a purchase order
     */
    public function approvePurchaseOrder(string $poId): PurchaseOrder
    {
        return DB::transaction(function () use ($poId) {
            $po = $this->poModel->findOrFail($poId);

            if ($po->status !== 'draft') {
                throw ValidationException::withMessages([
                    'po' => 'Only draft POs can be approved',
                ]);
            }

            $po->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            return $po->fresh();
        });
    }

    /**
     * Create Goods Receipt from PO
     */
    public function createGoodsReceipt(
        string $companyId,
        array $data
    ): GoodsReceipt {
        return DB::transaction(function () use ($companyId, $data) {
            $po = $this->poModel->with('lines')->findOrFail($data['po_id']);
            $lines = $data['lines'] ?? [];

            if ($po->status !== 'approved' && $po->status !== 'partial') {
                throw ValidationException::withMessages([
                    'po' => 'PO must be approved or partially received',
                ]);
            }

            $grn = $this->grnModel->create([
                'company_id' => $companyId,
                'grn_number' => $this->getNextGRNNumber($companyId),
                'po_id' => $po->_id,
                'supplier_id' => $po->supplier_id,
                'location_id' => $data['location_id'] ?? $po->location_id,
                'receipt_date' => $data['receipt_date'] ?? now()->toDateString(),
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'received_by' => auth()->id(),
            ]);

            foreach ($lines as $line) {
                $poLine = $this->poLineModel->findOrFail($line['po_line_id']);
                $qtyReceived = $line['qty_received'];
                $qtyAccepted = $line['qty_accepted'] ?? $qtyReceived;
                $qtyRejected = $line['qty_rejected'] ?? 0;

                if ($qtyReceived > ($poLine->qty_ordered - $poLine->qty_received)) {
                    throw ValidationException::withMessages([
                        'qty_received' => 'Received quantity exceeds ordered quantity',
                    ]);
                }

                $grnLine = $this->grnLineModel->create([
                    'grn_id' => $grn->_id,
                    'po_line_id' => $poLine->_id,
                    'product_id' => $poLine->product_id,
                    'variant_id' => $poLine->variant_id,
                    'qty_received' => $qtyReceived,
                    'qty_accepted' => $qtyAccepted,
                    'qty_rejected' => $qtyRejected,
                    'unit_cost' => $line['unit_cost'] ?? $poLine->unit_price,
                    'rejection_reason' => $line['rejection_reason'] ?? null,
                ]);

                // Create batch for accepted items
                if ($qtyAccepted > 0) {
                    $batch = $this->inventoryService->createBatchFromGrn(
                        $companyId,
                        $poLine->product_id,
                        $poLine->variant_id,
                        $line['batch_number'] ?? 'GRN-'.$grn->grn_number.'-'.$grnLine->_id,
                        $qtyAccepted,
                        $line['unit_cost'] ?? $poLine->unit_price,
                        $po->supplier_id,
                        $grn->_id,
                        $line['serial_numbers'] ?? null,
                        $line['expiry_date'] ?? null
                    );

                    $grnLine->update(['batch_id' => $batch->_id]);
                }

                // Update PO line received qty
                $poLine->increment('qty_received', $qtyReceived);
            }

            // Update PO status
            $totalOrdered = $po->lines->sum('qty_ordered');
            $totalReceived = $po->lines->sum('qty_received');

            if ($totalReceived >= $totalOrdered) {
                $po->update(['status' => 'received']);
            } elseif ($totalReceived > 0) {
                $po->update(['status' => 'partial']);
            }

            return $grn->load('lines.product', 'lines.variant', 'lines.batch', 'supplier', 'location');
        });
    }

    /**
     * Post Goods Receipt (update inventory and create journal entry)
     */
    public function postGoodsReceipt(string $grnId): GoodsReceipt
    {
        return DB::transaction(function () use ($grnId) {
            $grn = $this->grnModel->with('lines.product', 'lines.variant', 'lines.batch')->findOrFail($grnId);

            if ($grn->status !== 'draft') {
                throw ValidationException::withMessages([
                    'grn' => 'Only draft GRNs can be posted',
                ]);
            }

            foreach ($grn->lines as $line) {
                if ($line->qty_accepted > 0 && $line->batch_id) {
                    // Receive into inventory
                    $this->inventoryService->receiveStock(
                        $grn->company_id,
                        $line->product_id,
                        $line->variant_id,
                        $grn->location_id,
                        $line->qty_accepted,
                        $line->unit_cost,
                        $line->batch->batch_number ?? null,
                        $grn->supplier_id,
                        $grn->_id,
                        'grn',
                        $grn->_id,
                        $line->batch->serial_numbers,
                        $line->batch->expiry_date?->toDateString()
                    );
                }
            }

            // Create journal entry for inventory receipt
            $this->journalService->createJournalEntry($grn->company_id, [
                'entry_date' => $grn->receipt_date,
                'reference_type' => GoodsReceipt::class,
                'reference_id' => $grn->_id,
                'description' => "Goods Receipt {$grn->grn_number}",
                'lines' => $grn->lines->map(function ($line) {
                    if ($line->qty_accepted <= 0) {
                        return null;
                    }

                    return [
                        'account_id' => $line->product->inventory_account_id ?? $this->getDefaultInventoryAccount($grn->company_id),
                        'debit' => $line->qty_accepted * $line->unit_cost,
                        'credit' => 0,
                        'description' => "GRN {$grn->grn_number} - {$line->product->name}",
                    ];
                })->filter()->toArray(),
            ]);

            $grn->update(['status' => 'posted']);

            return $grn->fresh();
        });
    }

    /**
     * Create Bill from GRN
     */
    public function createBillFromGrn(
        string $companyId,
        array $data
    ): Bill {
        return DB::transaction(function () use ($companyId, $data) {
            $grn = $this->grnModel->with('lines')->findOrFail($data['grn_id']);
            $lines = $data['lines'] ?? [];

            $bill = $this->billModel->create([
                'company_id' => $companyId,
                'bill_number' => $this->getNextBillNumber($companyId),
                'po_id' => $grn->po_id,
                'grn_id' => $grn->_id,
                'supplier_id' => $grn->supplier_id,
                'bill_date' => $data['bill_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? null,
                'status' => 'draft',
                'currency' => $grn->currency ?? 'PKR',
                'exchange_rate' => $grn->exchange_rate ?? 1,
                'notes' => $data['notes'] ?? null,
            ]);

            $subtotal = 0;
            $taxAmount = 0;
            $discountAmount = 0;

            foreach ($lines as $line) {
                $grnLine = $this->grnLineModel->findOrFail($line['grn_line_id']);
                $qty = $line['qty'] ?? $grnLine->qty_accepted;
                $unitPrice = $line['unit_price'] ?? $grnLine->unit_cost;
                $taxRate = $line['tax_rate'] ?? 0;
                $discountPercent = $line['discount_percent'] ?? 0;

                $lineSubtotal = $unitPrice * $qty;
                $lineDiscount = $lineSubtotal * ($discountPercent / 100);
                $lineTax = ($lineSubtotal - $lineDiscount) * ($taxRate / 100);
                $lineTotal = $lineSubtotal - $lineDiscount + $lineTax;

                $this->billLineModel->create([
                    'bill_id' => $bill->_id,
                    'grn_line_id' => $grnLine->_id,
                    'po_line_id' => $grnLine->po_line_id,
                    'product_id' => $grnLine->product_id,
                    'variant_id' => $grnLine->variant_id,
                    'batch_id' => $grnLine->batch_id,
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

            $bill->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $subtotal + $taxAmount - $discountAmount,
            ]);

            // Update GRN status
            $grn->update(['status' => 'billed']);

            return $bill->load('lines.product', 'lines.variant', 'supplier', 'grn');
        });
    }

    /**
     * Post Bill (create journal entry for AP)
     */
    public function postBill(string $billId): Bill
    {
        return DB::transaction(function () use ($billId) {
            $bill = $this->billModel->with('lines.product')->findOrFail($billId);

            if ($bill->status !== 'draft') {
                throw ValidationException::withMessages([
                    'bill' => 'Only draft bills can be posted',
                ]);
            }

            // Create journal entry
            $this->journalService->createPurchaseBillEntry($bill->company_id, [
                'bill_id' => $bill->_id,
                'bill_number' => $bill->bill_number,
                'bill_date' => $bill->bill_date,
                'supplier_name' => $bill->supplier->name,
                'subtotal' => $bill->subtotal,
                'tax_amount' => $bill->tax_amount,
                'discount_amount' => $bill->discount_amount,
                'total_amount' => $bill->total_amount,
                'purchase_account_id' => $this->getDefaultPurchaseAccount($bill->company_id),
                'tax_account_id' => $this->getDefaultTaxAccount($bill->company_id),
                'ap_account_id' => $bill->supplier->payable_account_id ?? $this->getDefaultAPAccount($bill->company_id),
                'discount_account_id' => $this->getDefaultDiscountAccount($bill->company_id),
                'currency' => $bill->currency,
            ]);

            $bill->update(['status' => 'posted']);

            return $bill->fresh();
        });
    }

    /**
     * Get next PO number
     */
    protected function getNextPONumber(string $companyId): string
    {
        $year = now()->year;
        $prefix = "PO-{$year}-";

        $last = $this->poModel
            ->where('company_id', $companyId)
            ->where('po_number', 'like', $prefix.'%')
            ->orderBy('po_number', 'desc')
            ->value('po_number');

        if ($last) {
            $num = (int) str_replace($prefix, '', $last);

            return $prefix.str_pad($num + 1, 6, '0', STR_PAD_LEFT);
        }

        return $prefix.'000001';
    }

    /**
     * Get next GRN number
     */
    protected function getNextGRNNumber(string $companyId): string
    {
        $year = now()->year;
        $prefix = "GRN-{$year}-";

        $last = $this->grnModel
            ->where('company_id', $companyId)
            ->where('grn_number', 'like', $prefix.'%')
            ->orderBy('grn_number', 'desc')
            ->value('grn_number');

        if ($last) {
            $num = (int) str_replace($prefix, '', $last);

            return $prefix.str_pad($num + 1, 6, '0', STR_PAD_LEFT);
        }

        return $prefix.'000001';
    }

    /**
     * Get next Bill number
     */
    protected function getNextBillNumber(string $companyId): string
    {
        $year = now()->year;
        $prefix = "BIL-{$year}-";

        $last = $this->billModel
            ->where('company_id', $companyId)
            ->where('bill_number', 'like', $prefix.'%')
            ->orderBy('bill_number', 'desc')
            ->value('bill_number');

        if ($last) {
            $num = (int) str_replace($prefix, '', $last);

            return $prefix.str_pad($num + 1, 6, '0', STR_PAD_LEFT);
        }

        return $prefix.'000001';
    }

    /**
     * Get default accounts (should be configured in company settings)
     */
    protected function getDefaultInventoryAccount(string $companyId): string
    {
        return $this->accountModel
            ->where('company_id', $companyId)
            ->where('code', 'like', '13%') // Inventory accounts
            ->value('_id') ?? '';
    }

    protected function getDefaultPurchaseAccount(string $companyId): string
    {
        return $this->accountModel
            ->where('company_id', $companyId)
            ->where('code', 'like', '50%') // Purchase/COGS accounts
            ->value('_id') ?? '';
    }

    protected function getDefaultTaxAccount(string $companyId): string
    {
        return $this->accountModel
            ->where('company_id', $companyId)
            ->where('code', 'like', '21%') // Tax payable
            ->value('_id') ?? '';
    }

    protected function getDefaultAPAccount(string $companyId): string
    {
        return $this->accountModel
            ->where('company_id', $companyId)
            ->where('code', 'like', '20%') // Accounts payable
            ->value('_id') ?? '';
    }

    protected function getDefaultDiscountAccount(string $companyId): string
    {
        return $this->accountModel
            ->where('company_id', $companyId)
            ->where('code', 'like', '41%') // Discount received
            ->value('_id') ?? '';
    }
}
