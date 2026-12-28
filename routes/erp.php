<?php

use App\Modules\Erp\Http\Controllers\Admin\AccountController;
use App\Modules\Erp\Http\Controllers\Admin\AttachmentController;
use App\Modules\Erp\Http\Controllers\Admin\BankAccountController;
use App\Modules\Erp\Http\Controllers\Admin\BatchController;
use App\Modules\Erp\Http\Controllers\Admin\BillController;
use App\Modules\Erp\Http\Controllers\Admin\CashDrawerController;
use App\Modules\Erp\Http\Controllers\Admin\CompanyController;
use App\Modules\Erp\Http\Controllers\Admin\CreditNoteController;
use App\Modules\Erp\Http\Controllers\Admin\DeliveryNoteController;
use App\Modules\Erp\Http\Controllers\Admin\GoodsReceiptController;
use App\Modules\Erp\Http\Controllers\Admin\InventoryController;
use App\Modules\Erp\Http\Controllers\Admin\InvoiceController as ErpInvoiceController;
use App\Modules\Erp\Http\Controllers\Admin\JournalEntryController;
use App\Modules\Erp\Http\Controllers\Admin\LocationController;
use App\Modules\Erp\Http\Controllers\Admin\PaymentController;
use App\Modules\Erp\Http\Controllers\Admin\PosTransactionController;
use App\Modules\Erp\Http\Controllers\Admin\PurchaseOrderController;
use App\Modules\Erp\Http\Controllers\Admin\QuoteController;
use App\Modules\Erp\Http\Controllers\Admin\SalesOrderController;
use App\Modules\Erp\Http\Controllers\Admin\StockEntryController;
use App\Modules\Erp\Http\Controllers\Admin\StockImportController;
use App\Modules\Erp\Http\Controllers\Admin\StockMovementController;
use App\Modules\Erp\Http\Controllers\Admin\SupplierController;
use App\Modules\Erp\Http\Controllers\Admin\TrialBalanceController;
use Illuminate\Support\Facades\Route;

/*
 |--------------------------------------------------------------------------
 | Erp Module Routes
 |--------------------------------------------------------------------------
 |
 | Registered by ErpModuleServiceProvider::boot(). Covers stock/inventory,
 | master data, purchasing, sales, accounting and POS admin surfaces.
 |
 */

Route::middleware('web')->group(function () {
    Route::middleware(['auth:admin', 'admin'])->prefix('admin')->group(function () {
        // Inventory
        Route::get('/inventory', [InventoryController::class, 'index'])->name('admin.inventory.index');
        Route::get('/inventory/create', [InventoryController::class, 'create'])->name('admin.inventory.create');
        Route::post('/inventory', [InventoryController::class, 'store'])->name('admin.inventory.store');
        Route::get('/inventory/movements', [InventoryController::class, 'movements'])->name('admin.inventory.movements');
        Route::get('/inventory/low-stock', [InventoryController::class, 'lowStock'])->name('admin.inventory.low-stock');

        // Lot-aware stock entries and staged CSV imports. Declared before the
        // /inventory/{inventory} wildcard so these literals are not swallowed.
        Route::get('/inventory/lots', [StockEntryController::class, 'lots'])->name('admin.inventory.lots');
        Route::get('/inventory/stock-entries', [StockEntryController::class, 'index'])->name('admin.inventory.stock-entries.index');
        Route::get('/inventory/stock-entries/create', [StockEntryController::class, 'create'])->name('admin.inventory.stock-entries.create');
        Route::post('/inventory/stock-entries', [StockEntryController::class, 'store'])->name('admin.inventory.stock-entries.store');
        Route::get('/inventory/stock-entries/{stockEntry}', [StockEntryController::class, 'show'])->name('admin.inventory.stock-entries.show');
        Route::get('/inventory/imports', [StockImportController::class, 'index'])->name('admin.inventory.imports.index');
        Route::get('/inventory/imports/create', [StockImportController::class, 'create'])->name('admin.inventory.imports.create');
        Route::post('/inventory/imports', [StockImportController::class, 'store'])->name('admin.inventory.imports.store');
        Route::post('/inventory/imports/{stockImport}/post', [StockImportController::class, 'post'])->name('admin.inventory.imports.post');
        Route::get('/inventory/imports/{stockImport}', [StockImportController::class, 'show'])->name('admin.inventory.imports.show');

        Route::get('/inventory/{inventory}', [InventoryController::class, 'show'])->name('admin.inventory.show');
        Route::put('/inventory/{inventory}', [InventoryController::class, 'update'])->name('admin.inventory.update');
        Route::post('/inventory/{inventory}/adjust', [InventoryController::class, 'update'])->name('admin.inventory.adjust');

        // ========================================
        // ERP Routes
        // ========================================
        // Core
        Route::prefix('erp')->name('admin.erp.')->group(function () {
            Route::prefix('master-data')->name('master-data.')->group(function () {
                // Companies
                Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
                Route::get('companies/create', [CompanyController::class, 'create'])->name('companies.create');
                Route::post('companies', [CompanyController::class, 'store'])->name('companies.store');
                Route::get('companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
                Route::get('companies/{company}/edit', [CompanyController::class, 'edit'])->name('companies.edit');
                Route::put('companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
                Route::delete('companies/{company}', [CompanyController::class, 'destroy'])->name('companies.destroy');
                Route::patch('companies/{company}/toggle-status', [CompanyController::class, 'toggleStatus'])->name('companies.toggle-status');

                // Locations
                Route::get('locations', [LocationController::class, 'index'])->name('locations.index');
                Route::get('locations/create', [LocationController::class, 'create'])->name('locations.create');
                Route::post('locations', [LocationController::class, 'store'])->name('locations.store');
                Route::get('locations/{location}', [LocationController::class, 'show'])->name('locations.show');
                Route::get('locations/{location}/edit', [LocationController::class, 'edit'])->name('locations.edit');
                Route::put('locations/{location}', [LocationController::class, 'update'])->name('locations.update');
                Route::delete('locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');
                Route::patch('locations/{location}/toggle-status', [LocationController::class, 'toggleStatus'])->name('locations.toggle-status');

                // Bank Accounts
                Route::get('bank-accounts', [BankAccountController::class, 'index'])->name('bank-accounts.index');
                Route::get('bank-accounts/create', [BankAccountController::class, 'create'])->name('bank-accounts.create');
                Route::post('bank-accounts', [BankAccountController::class, 'store'])->name('bank-accounts.store');
                Route::get('bank-accounts/{bankAccount}', [BankAccountController::class, 'show'])->name('bank-accounts.show');
                Route::get('bank-accounts/{bankAccount}/edit', [BankAccountController::class, 'edit'])->name('bank-accounts.edit');
                Route::put('bank-accounts/{bankAccount}', [BankAccountController::class, 'update'])->name('bank-accounts.update');
                Route::delete('bank-accounts/{bankAccount}', [BankAccountController::class, 'destroy'])->name('bank-accounts.destroy');
                Route::patch('bank-accounts/{bankAccount}/toggle-status', [BankAccountController::class, 'toggleStatus'])->name('bank-accounts.toggle-status');
                Route::post('bank-accounts/{bankAccount}/reconcile', [BankAccountController::class, 'reconcile'])->name('bank-accounts.reconcile');

                // Payments
                Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
                Route::get('payments/create', [PaymentController::class, 'create'])->name('payments.create');
                Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
                Route::get('payments/get-invoice-balance', [PaymentController::class, 'getInvoiceBalance'])->name('payments.get-invoice-balance');
                Route::get('payments/get-bill-balance', [PaymentController::class, 'getBillBalance'])->name('payments.get-bill-balance');
                Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
                Route::get('payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit');
                Route::put('payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
                Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
                Route::post('payments/{payment}/complete', [PaymentController::class, 'complete'])->name('payments.complete');

                // Attachments
                Route::get('attachments', [AttachmentController::class, 'index'])->name('attachments.index');
                Route::get('attachments/create', [AttachmentController::class, 'create'])->name('attachments.create');
                Route::post('attachments', [AttachmentController::class, 'store'])->name('attachments.store');
                Route::get('attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
                Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
                Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
                Route::patch('attachments/{attachment}/toggle-public', [AttachmentController::class, 'togglePublic'])->name('attachments.toggle-public');
            });

            // Purchasing
            Route::prefix('purchasing')->name('purchasing.')->group(function () {
                // Suppliers
                Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
                Route::get('suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
                Route::post('suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
                Route::get('suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
                Route::get('suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
                Route::put('suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
                Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
                Route::patch('suppliers/{supplier}/toggle-status', [SupplierController::class, 'toggleStatus'])->name('suppliers.toggle-status');

                // Purchase Orders
                Route::get('purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
                Route::get('purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
                Route::post('purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
                Route::get('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
                Route::get('purchase-orders/{purchaseOrder}/edit', [PurchaseOrderController::class, 'edit'])->name('purchase-orders.edit');
                Route::put('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update'])->name('purchase-orders.update');
                Route::delete('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'destroy'])->name('purchase-orders.destroy');
                Route::post('purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
                Route::post('purchase-orders/{purchaseOrder}/send', [PurchaseOrderController::class, 'send'])->name('purchase-orders.send');
                Route::post('purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');

                // Goods Receipts
                Route::get('goods-receipts', [GoodsReceiptController::class, 'index'])->name('goods-receipts.index');
                Route::get('goods-receipts/create', [GoodsReceiptController::class, 'create'])->name('goods-receipts.create');
                Route::post('goods-receipts', [GoodsReceiptController::class, 'store'])->name('goods-receipts.store');
                Route::get('goods-receipts/get-po-lines', [GoodsReceiptController::class, 'getPoLines'])->name('goods-receipts.get-po-lines');
                Route::get('goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'show'])->name('goods-receipts.show');
                Route::get('goods-receipts/{goodsReceipt}/edit', [GoodsReceiptController::class, 'edit'])->name('goods-receipts.edit');
                Route::put('goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'update'])->name('goods-receipts.update');
                Route::delete('goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'destroy'])->name('goods-receipts.destroy');

                // Bills
                Route::get('bills', [BillController::class, 'index'])->name('bills.index');
                Route::get('bills/create', [BillController::class, 'create'])->name('bills.create');
                Route::post('bills', [BillController::class, 'store'])->name('bills.store');
                Route::get('bills/{bill}', [BillController::class, 'show'])->name('bills.show');
                Route::get('bills/{bill}/edit', [BillController::class, 'edit'])->name('bills.edit');
                Route::put('bills/{bill}', [BillController::class, 'update'])->name('bills.update');
                Route::delete('bills/{bill}', [BillController::class, 'destroy'])->name('bills.destroy');
                Route::post('bills/{bill}/approve', [BillController::class, 'approve'])->name('bills.approve');
            });

            // Sales
            Route::prefix('sales')->name('sales.')->group(function () {
                // Quotes
                Route::get('quotes', [QuoteController::class, 'index'])->name('quotes.index');
                Route::get('quotes/create', [QuoteController::class, 'create'])->name('quotes.create');
                Route::post('quotes', [QuoteController::class, 'store'])->name('quotes.store');
                Route::get('quotes/{quote}', [QuoteController::class, 'show'])->name('quotes.show');
                Route::get('quotes/{quote}/edit', [QuoteController::class, 'edit'])->name('quotes.edit');
                Route::put('quotes/{quote}', [QuoteController::class, 'update'])->name('quotes.update');
                Route::delete('quotes/{quote}', [QuoteController::class, 'destroy'])->name('quotes.destroy');
                Route::post('quotes/{quote}/send', [QuoteController::class, 'send'])->name('quotes.send');
                Route::post('quotes/{quote}/accept', [QuoteController::class, 'accept'])->name('quotes.accept');
                Route::post('quotes/{quote}/reject', [QuoteController::class, 'reject'])->name('quotes.reject');
                Route::post('quotes/{quote}/convert-to-order', [QuoteController::class, 'convertToOrder'])->name('quotes.convert-to-order');

                // Orders
                Route::get('orders', [SalesOrderController::class, 'index'])->name('orders.index');
                Route::get('orders/create', [SalesOrderController::class, 'create'])->name('orders.create');
                Route::post('orders', [SalesOrderController::class, 'store'])->name('orders.store');
                Route::get('orders/{order}', [SalesOrderController::class, 'show'])->name('orders.show');
                Route::get('orders/{order}/edit', [SalesOrderController::class, 'edit'])->name('orders.edit');
                Route::put('orders/{order}', [SalesOrderController::class, 'update'])->name('orders.update');
                Route::delete('orders/{order}', [SalesOrderController::class, 'destroy'])->name('orders.destroy');
                Route::post('orders/{order}/confirm', [SalesOrderController::class, 'confirm'])->name('orders.confirm');
                Route::post('orders/{order}/ship', [SalesOrderController::class, 'ship'])->name('orders.ship');
                Route::post('orders/{order}/deliver', [SalesOrderController::class, 'deliver'])->name('orders.deliver');

                // Delivery Notes
                Route::get('delivery-notes', [DeliveryNoteController::class, 'index'])->name('delivery-notes.index');
                Route::get('delivery-notes/create', [DeliveryNoteController::class, 'create'])->name('delivery-notes.create');
                Route::post('delivery-notes', [DeliveryNoteController::class, 'store'])->name('delivery-notes.store');
                Route::get('delivery-notes/get-order-lines', [DeliveryNoteController::class, 'getOrderLines'])->name('delivery-notes.get-order-lines');
                Route::get('delivery-notes/{deliveryNote}', [DeliveryNoteController::class, 'show'])->name('delivery-notes.show');
                Route::get('delivery-notes/{deliveryNote}/edit', [DeliveryNoteController::class, 'edit'])->name('delivery-notes.edit');
                Route::put('delivery-notes/{deliveryNote}', [DeliveryNoteController::class, 'update'])->name('delivery-notes.update');
                Route::delete('delivery-notes/{deliveryNote}', [DeliveryNoteController::class, 'destroy'])->name('delivery-notes.destroy');

                // Invoices
                Route::get('invoices', [ErpInvoiceController::class, 'index'])->name('invoices.index');
                Route::get('invoices/create', [ErpInvoiceController::class, 'create'])->name('invoices.create');
                Route::post('invoices', [ErpInvoiceController::class, 'store'])->name('invoices.store');
                Route::get('invoices/{invoice}', [ErpInvoiceController::class, 'show'])->name('invoices.show');
                Route::get('invoices/{invoice}/edit', [ErpInvoiceController::class, 'edit'])->name('invoices.edit');
                Route::put('invoices/{invoice}', [ErpInvoiceController::class, 'update'])->name('invoices.update');
                Route::delete('invoices/{invoice}', [ErpInvoiceController::class, 'destroy'])->name('invoices.destroy');
                Route::post('invoices/{invoice}/send', [ErpInvoiceController::class, 'send'])->name('invoices.send');
                Route::post('invoices/{invoice}/record-payment', [ErpInvoiceController::class, 'recordPayment'])->name('invoices.record-payment');

                // Credit Notes
                Route::get('credit-notes', [CreditNoteController::class, 'index'])->name('credit-notes.index');
                Route::get('credit-notes/create', [CreditNoteController::class, 'create'])->name('credit-notes.create');
                Route::post('credit-notes', [CreditNoteController::class, 'store'])->name('credit-notes.store');
                Route::get('credit-notes/{creditNote}', [CreditNoteController::class, 'show'])->name('credit-notes.show');
                Route::get('credit-notes/{creditNote}/edit', [CreditNoteController::class, 'edit'])->name('credit-notes.edit');
                Route::put('credit-notes/{creditNote}', [CreditNoteController::class, 'update'])->name('credit-notes.update');
                Route::delete('credit-notes/{creditNote}', [CreditNoteController::class, 'destroy'])->name('credit-notes.destroy');
                Route::post('credit-notes/{creditNote}/issue', [CreditNoteController::class, 'issue'])->name('credit-notes.issue');
                Route::post('credit-notes/{creditNote}/apply', [CreditNoteController::class, 'apply'])->name('credit-notes.apply');
            });

            // Inventory
            Route::prefix('inventory')->name('inventory.')->group(function () {
                // Batches
                Route::get('batches', [BatchController::class, 'index'])->name('batches.index');
                Route::get('batches/create', [BatchController::class, 'create'])->name('batches.create');
                Route::post('batches', [BatchController::class, 'store'])->name('batches.store');
                Route::get('batches/expiring', [BatchController::class, 'expiring'])->name('batches.expiring');
                Route::get('batches/{batch}', [BatchController::class, 'show'])->name('batches.show');
                Route::get('batches/{batch}/edit', [BatchController::class, 'edit'])->name('batches.edit');
                Route::put('batches/{batch}', [BatchController::class, 'update'])->name('batches.update');
                Route::delete('batches/{batch}', [BatchController::class, 'destroy'])->name('batches.destroy');

                // Stock Movements
                Route::get('stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');
                Route::get('stock-movements/create', [StockMovementController::class, 'create'])->name('stock-movements.create');
                Route::post('stock-movements', [StockMovementController::class, 'store'])->name('stock-movements.store');
                Route::get('stock-movements/adjustment', [StockMovementController::class, 'adjustment'])->name('stock-movements.adjustment');
                Route::get('stock-movements/{stockMovement}', [StockMovementController::class, 'show'])->name('stock-movements.show');
                Route::delete('stock-movements/{stockMovement}', [StockMovementController::class, 'destroy'])->name('stock-movements.destroy');
            });

            // Accounting
            Route::prefix('accounting')->name('accounting.')->group(function () {
                // Accounts
                Route::get('accounts', [AccountController::class, 'index'])->name('accounts.index');
                Route::get('accounts/create', [AccountController::class, 'create'])->name('accounts.create');
                Route::post('accounts', [AccountController::class, 'store'])->name('accounts.store');
                Route::get('accounts/tree', [AccountController::class, 'tree'])->name('accounts.tree');
                Route::get('accounts/{account}', [AccountController::class, 'show'])->name('accounts.show');
                Route::get('accounts/{account}/edit', [AccountController::class, 'edit'])->name('accounts.edit');
                Route::put('accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
                Route::delete('accounts/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy');
                Route::patch('accounts/{account}/toggle-status', [AccountController::class, 'toggleStatus'])->name('accounts.toggle-status');

                // Journal Entries
                Route::get('journal-entries', [JournalEntryController::class, 'index'])->name('journal-entries.index');
                Route::get('journal-entries/create', [JournalEntryController::class, 'create'])->name('journal-entries.create');
                Route::post('journal-entries', [JournalEntryController::class, 'store'])->name('journal-entries.store');
                Route::get('journal-entries/{journalEntry}', [JournalEntryController::class, 'show'])->name('journal-entries.show');
                Route::get('journal-entries/{journalEntry}/edit', [JournalEntryController::class, 'edit'])->name('journal-entries.edit');
                Route::put('journal-entries/{journalEntry}', [JournalEntryController::class, 'update'])->name('journal-entries.update');
                Route::delete('journal-entries/{journalEntry}', [JournalEntryController::class, 'destroy'])->name('journal-entries.destroy');
                Route::post('journal-entries/{journalEntry}/post', [JournalEntryController::class, 'post'])->name('journal-entries.post');
                Route::post('journal-entries/{journalEntry}/reverse', [JournalEntryController::class, 'reverse'])->name('journal-entries.reverse');

                // Trial Balance
                Route::get('trial-balance', [TrialBalanceController::class, 'index'])->name('trial-balance.index');
                Route::get('trial-balance/print', [TrialBalanceController::class, 'print'])->name('trial-balance.print');
                Route::get('trial-balance/by-type', [TrialBalanceController::class, 'byType'])->name('trial-balance.by-type');
            });

            // POS
            Route::prefix('pos')->name('pos.')->group(function () {
                // Transactions
                Route::get('transactions', [PosTransactionController::class, 'index'])->name('transactions.index');
                Route::get('transactions/create', [PosTransactionController::class, 'create'])->name('transactions.create');
                Route::post('transactions', [PosTransactionController::class, 'store'])->name('transactions.store');
                Route::get('transactions/{transaction}', [PosTransactionController::class, 'show'])->name('transactions.show');
                Route::delete('transactions/{transaction}', [PosTransactionController::class, 'destroy'])->name('transactions.destroy');
                Route::post('transactions/{transaction}/void', [PosTransactionController::class, 'void'])->name('transactions.void');
                Route::post('transactions/{transaction}/refund', [PosTransactionController::class, 'refund'])->name('transactions.refund');

                // Cash Drawers
                Route::get('cash-drawers', [CashDrawerController::class, 'index'])->name('cash-drawers.index');
                Route::get('cash-drawers/create', [CashDrawerController::class, 'create'])->name('cash-drawers.create');
                Route::post('cash-drawers', [CashDrawerController::class, 'store'])->name('cash-drawers.store');
                Route::get('cash-drawers/{cashDrawer}', [CashDrawerController::class, 'show'])->name('cash-drawers.show');
                Route::get('cash-drawers/{cashDrawer}/edit', [CashDrawerController::class, 'edit'])->name('cash-drawers.edit');
                Route::put('cash-drawers/{cashDrawer}', [CashDrawerController::class, 'update'])->name('cash-drawers.update');
                Route::delete('cash-drawers/{cashDrawer}', [CashDrawerController::class, 'destroy'])->name('cash-drawers.destroy');
                Route::patch('cash-drawers/{cashDrawer}/toggle-status', [CashDrawerController::class, 'toggleStatus'])->name('cash-drawers.toggle-status');
                Route::get('cash-drawers/{cashDrawer}/count', [CashDrawerController::class, 'countForm'])->name('cash-drawers.count');
                Route::post('cash-drawers/{cashDrawer}/count', [CashDrawerController::class, 'count'])->name('cash-drawers.count.submit');
            });
        });
    });
});
