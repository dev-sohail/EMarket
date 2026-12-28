<?php

namespace App\Modules\Erp\Providers;

use App\Models\Account;
use App\Models\Batch;
use App\Models\Bill;
use App\Models\BillLine;
use App\Models\CashDrawer;
use App\Models\Company;
use App\Models\CreditNote;
use App\Models\CreditNoteLine;
use App\Models\Customer;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteLine;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptLine;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\PaymentMethod;
use App\Models\PosShift;
use App\Models\PosTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Modules\Erp\Contracts\BatchInventoryServiceInterface;
use App\Modules\Erp\Contracts\InventoryServiceInterface;
use App\Modules\Erp\Contracts\JournalServiceInterface;
use App\Modules\Erp\Contracts\StockEntryServiceInterface;
use App\Modules\Erp\Contracts\StockImportServiceInterface;
use App\Modules\Erp\Services\Accounting\JournalService;
use App\Modules\Erp\Services\Inventory\BatchInventoryService;
use App\Modules\Erp\Services\Inventory\InventoryService;
use App\Modules\Erp\Services\Inventory\StockEntryService;
use App\Modules\Erp\Services\Inventory\StockImportService;
use App\Modules\Erp\Services\POS\PosService;
use App\Modules\Erp\Services\Purchasing\PurchasingService;
use App\Modules\Erp\Services\Sales\SalesService;
use Illuminate\Support\ServiceProvider;

class ErpModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(InventoryServiceInterface::class, InventoryService::class);
        $this->app->bind(StockEntryServiceInterface::class, StockEntryService::class);
        $this->app->bind(StockImportServiceInterface::class, StockImportService::class);

        // ERP services keep singleton semantics from the former ErpServiceProvider.
        $this->app->singleton(JournalServiceInterface::class, fn ($app) => new JournalService(
            $app->make(JournalEntry::class),
            $app->make(JournalLine::class),
            $app->make(Account::class)
        ));
        $this->app->alias(JournalServiceInterface::class, JournalService::class);

        $this->app->singleton(BatchInventoryServiceInterface::class, fn ($app) => new BatchInventoryService(
            $app->make(Batch::class),
            $app->make(StockMovement::class),
            $app->make(Location::class)
        ));
        $this->app->alias(BatchInventoryServiceInterface::class, BatchInventoryService::class);

        $this->app->singleton(PurchasingService::class, fn ($app) => new PurchasingService(
            $app->make(PurchaseOrder::class),
            $app->make(PurchaseOrderLine::class),
            $app->make(GoodsReceipt::class),
            $app->make(GoodsReceiptLine::class),
            $app->make(Bill::class),
            $app->make(BillLine::class),
            $app->make(Supplier::class),
            $app->make(Product::class),
            $app->make(ProductVariant::class),
            $app->make(Location::class),
            $app->make(Batch::class),
            $app->make(BatchInventoryServiceInterface::class),
            $app->make(JournalServiceInterface::class)
        ));

        $this->app->singleton(SalesService::class, fn ($app) => new SalesService(
            $app->make(Quote::class),
            $app->make(QuoteLine::class),
            $app->make(Order::class),
            $app->make(OrderLine::class),
            $app->make(DeliveryNote::class),
            $app->make(DeliveryNoteLine::class),
            $app->make(Invoice::class),
            $app->make(InvoiceLine::class),
            $app->make(CreditNote::class),
            $app->make(CreditNoteLine::class),
            $app->make(Customer::class),
            $app->make(Product::class),
            $app->make(ProductVariant::class),
            $app->make(Location::class),
            $app->make(Batch::class),
            $app->make(Company::class),
            $app->make(BatchInventoryServiceInterface::class),
            $app->make(JournalServiceInterface::class)
        ));

        $this->app->singleton(PosService::class, fn ($app) => new PosService(
            $app->make(PosShift::class),
            $app->make(PosTransaction::class),
            $app->make(CashDrawer::class),
            $app->make(Invoice::class),
            $app->make(InvoiceLine::class),
            $app->make(Customer::class),
            $app->make(Product::class),
            $app->make(ProductVariant::class),
            $app->make(PaymentMethod::class),
            $app->make(Location::class),
            $app->make(BatchInventoryServiceInterface::class),
            $app->make(JournalServiceInterface::class)
        ));
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(base_path('routes/erp.php'));
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'erp');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/erp.php', 'erp');
    }
}
