# Module Consolidation Plan — OrbitTech (Laravel 13)

You are a senior Laravel software engineer. Your task is to refactor the OrbitTech Laravel 13 e-commerce application from a flat service/controller layout into a modular domain-driven architecture under app/Modules/.

Working Directory
/Users/macbook/OrbitTech_web/E_OrbitTech

Project Context (read AGENTS.md and .ai/rules/ first)
Laravel 13, PHP 8.4.29, all models extend App\Models\PrefixedModel (string _id PK, no id column).
Do not run php artisan test while bootstrap/cache/config.php exists. Use composer test (clears caches first).
Tests run on in-memory SQLite; production is MySQL. SQLite silently resolves unknown columns.
Route caching is real: new/changed routes take effect only after php artisan route:cache or route:clear.
setting() swallows Throwable; writes must invalidate settings cache.
No host node/npm; frontend build via container. View changes need php artisan view:clear.
GitHub push is blocked (no PAT/SSH). Commit locally only; do not push.

Target Module Structure
app/
├── Modules/
│   ├── Catalog/
│   │   ├── Services/
│   │   │   ├── ProductService.php
│   │   │   ├── CategoryService.php
│   │   │   ├── BrandService.php
│   │   │   ├── AttributeService.php
│   │   │   ├── CatalogCache.php
│   │   │   └── BannerPresentationService.php
│   │   ├── Http/Controllers/
│   │   │   ├── Admin/  (ProductController, BannerController, CategoryController, BrandController)
│   │   │   └── Store/ (ProductController, CategoryController, BrandController, FlashSaleController)
│   │   ├── Providers/CatalogModuleServiceProvider.php
│   │   └── Database/Migrations/
│   ├── Commerce/
│   │   ├── Services/   CartService, CheckoutService, OrderService, InvoiceService, CouponService, ShippingService, ReturnService
│   │   ├── Http/Controllers/
│   │   │   ├── Admin/  (OrderController, InvoiceController, CouponController, ShippingController, ReturnController)
│   │   │   ├── Store/  (CartController, ShopController)
│   │   │   └── Ajax/   (CartController, CheckoutController, ReturnController)
│   │   ├── Providers/CommerceModuleServiceProvider.php
│   │   └── Database/Migrations/
│   ├── Payments/
│   │   ├── Services/   PaymentService
│   │   ├── Http/Controllers/StripeController.php
│   │   └── Providers/PaymentsModuleServiceProvider.php
│   ├── Erp/
│   │   ├── Services/   Accounting/JournalService, Inventory/InventoryService, POS/PosService, Purchasing/PurchasingService, Sales/SalesService
│   │   ├── Http/Controllers/Admin/Erp/*
│   │   └── Providers/ErpModuleServiceProvider.php
│   ├── Customer/
│   │   ├── Services/   AffiliateService
│   │   ├── Http/Controllers/
│   │   │   ├── Admin/   (CustomerController, RoleController, UserController, Auth/*, AffiliateController)
│   │   │   └── Store/   (CustomerController)
│   │   └── Providers/CustomerModuleServiceProvider.php
│   ├── Content/
│   │   ├── Services/   MediaLibraryService, ReviewService
│   │   ├── Http/Controllers/
│   │   │   ├── Admin/   (MediaController, BlogPostController, PageController, FaqController, PopupController, ReviewController)
│   │   │   └── Store/   (BlogController, PageController, FaqController)
│   │   └── Providers/ContentModuleServiceProvider.php
│   └── System/
│       ├── Services/   Api/*, Audit/*, Install/*, ReportService, MarketingService, Shared/*, AnalyticsService
│       ├── Http/Controllers/ Admin: Setting, ApiManagement, Report, AuditLog, Notification, ChatShop, Enquiry, Campaign, Dashboard
│       └── Providers/SystemModuleServiceProvider.php
├── Models/              (103 models — STAY FLAT in app/Models/)
├── Http/Controllers/Controller.php        (base — stays)
├── Http/Middleware/                       (stays shared)
├── Providers/
│   ├── AppServiceProvider.php             (thin — global composers only)
│   └── ModuleServiceProvider.php          (registers all 7 module providers)
├── Services/                              (empty after migration)
└── Console/Commands/                      (stays)
Module Contract (every module must have)
Providers\{Name}ModuleServiceProvider.php with register() (binds service interfaces) and boot() (registers routes with prefix/middleware, loads views/migrations/config).
Services/ — domain logic; cross-module calls via container (app(Interface::class)), never new.
Http/Controllers/{Admin|Store|Ajax}/ — thin HTTP layer calling services only.
Database/Migrations/ — module-owned migrations with prefixed names.
config/{module}.php — module config, merged via config([...]).
What Stays Shared (Shared Kernel — DO NOT MOVE)
app/Models/ (all 103 models + PrefixedModel.php)
app/Http/Controllers/Controller.php
app/Http/Middleware/
app/Providers/AppServiceProvider.php
app/Console/Commands/
bootstrap/, config/ (non-module), routes/
resources/lang/, resources/views/layouts/
Route Strategy
Each module registers routes inside its provider using Route::prefix('admin/catalog')->middleware(['web','auth.admin'])->group(...) etc.
Main routes/admin.php, web.php, ajax.php become thin require includes of module route files.
After every phase: run php artisan route:cache and verify routes load.
Bootstrap Flow
public/index.php → bootstrap/app.php → ModuleServiceProvider::register() (all 7) → each module boot() → AppServiceProvider::boot() (global composers last).

Merge Sequence (execute in order)
Phase	Module	Contents	Risk
1	Content	Media, Blog, Page, Faq, Review, Popup, Enquiry	Low
2	Customer	Customer, User, Role, Permission, Wishlist, Affiliate	Medium
3	Catalog	Product, Category, Brand, Attribute, Banner, FlashSale	Medium
4	Erp	ERP sub-services, Inventory, Stock, Company, Location, Supplier, Pos*	Medium
5	Commerce	Cart, Checkout, Order, Invoice, Coupon, Shipping, Return	High
6	Payments	Payment, Tax, Stripe webhook	High
7	System	Setting, Api, Audit, Install, Report, Marketing, Shared, Analytics	Low

Per-Phase Execution Steps
For each module in order:

Create app/Modules/{Module}/ directory tree: Services/, Http/Controllers/{Admin|Store|Ajax}/, Providers/, Database/Migrations/, config/.
Move service files from app/Services/ to app/Modules/{Module}/Services/; update PHP namespaces to App\Modules\{Module}\Services\....
Move controllers to app/Modules/{Module}/Http/Controllers/{Admin|Store|Ajax}/; update namespaces and all use imports.
Create Providers/{Module}ModuleServiceProvider.php:
register(): bind service interfaces to implementations in $this->app->bind().
boot(): load routes ($this->loadRoutesFrom()), views ($this->loadViewsFrom()), migrations ($this->loadMigrationsFrom()), config ($this->mergeConfigFrom()).
Register the provider in config/app.php providers array OR bootstrap via a new app/Providers/ModuleServiceProvider.php.
Extract module routes into routes/{module}.php; include from main routes/admin.php, web.php, or ajax.php.
Update all use App\Services\... references across the codebase to App\Modules\{Module}\Services\....
Run composer dump-autoload.
Run php artisan view:clear (if views moved).
Run composer test — all tests must pass (896 tests, 1 pre-existing ERP failure is acceptable).
Run php artisan route:cache and verify / returns HTTP 200.
Commit locally with message: Refactor: extract {Module} module. Do not push.
Validation Criteria (must hold after every phase)
composer test passes (896 tests, only the 1 pre-existing PrefixedModelRelationTest ERP failure allowed).
php artisan route:cache succeeds without errors.
curl -s -o /dev/null -w "%{http_code}" http://localhost:8000/ returns 200.
No use App\Services\ references remain for moved services.
app/Services/ directory is empty (except Shared/ if not yet moved).
grep -rn "App\\Services\\{moved_module}" app/ routes/ tests/ returns no results.
What NOT to Touch
app/Models/ — stay flat (moving models requires rewriting all relation definitions).
app/Models/PrefixedModel.php — base trait, globally loadable.
InstallController.php — pre-bootstrap.
app/Console/Commands/OrganizeMediaLibrary.php — keep until Content module stabilizes.
Do not push to GitHub (no credentials). Commit locally only.
Deliverable
After completing all 7 phases, provide:

Final app/Modules/ directory tree.
List of committed module service providers.
Confirmation that composer test passes and route:cache works.
Any deviations from the plan with justification.
Begin with Phase 1 (Content module). Do not proceed to the next phase until the current phase passes all validation criteria.
