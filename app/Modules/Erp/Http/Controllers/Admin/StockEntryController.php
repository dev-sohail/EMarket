<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryLot;
use App\Models\Product;
use App\Models\StockEntry;
use App\Modules\Erp\Contracts\StockEntryServiceInterface;
use App\Modules\Erp\Services\Inventory\StockEntryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockEntryController extends Controller
{
    public function __construct(protected StockEntryServiceInterface $entries) {}

    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'type' => 'nullable|in:'.implode(',', StockEntryService::TYPES),
            'lot' => 'nullable|string|max:100',
        ]);

        $search = trim((string) $request->query('search', ''));
        $lot = trim((string) $request->query('lot', ''));

        $entries = StockEntry::with(['product', 'variant', 'lot'])
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('entry_number', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%"));
            }))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($lot !== '', fn ($q) => $q->whereHas('lot', fn ($l) => $l->where('lot_number', $lot)->orWhere('_id', $lot)))
            ->latest('entry_date')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.inventory.stock-entries.index', [
            'entries' => $entries,
            'types' => StockEntryService::TYPES,
            'filters' => [
                'search' => $search,
                'type' => (string) $request->query('type', ''),
                'lot' => $lot,
            ],
        ]);
    }

    public function lots(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,depleted',
        ]);

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $lots = InventoryLot::with(['product', 'variant'])
            ->withCount('entries')
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('lot_number', 'like', "%{$search}%")
                    ->orWhere('supplier', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%"));
            }))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderBy('status')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.inventory.stock-entries.lots', [
            'lots' => $lots,
            'filters' => ['search' => $search, 'status' => $status],
        ]);
    }

    public function create(Request $request)
    {
        $type = (string) $request->query('type', 'receipt');

        return view('admin.inventory.stock-entries.create', [
            'products' => Product::whereNull('deleted_at')->with('variants')->orderBy('name')->get(),
            'types' => StockEntryService::TYPES,
            'defaults' => [
                'type' => in_array($type, StockEntryService::TYPES, true) ? $type : 'receipt',
                'product_id' => (string) $request->query('product_id', ''),
                'variant_id' => (string) $request->query('variant_id', ''),
                'lot_number' => (string) $request->query('lot_number', ''),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $admin = auth()->guard('admin')->user();

        $type = (string) $request->input('type');
        $quantityRule = $type === 'adjustment'
            ? 'required|integer|not_in:0|between:-1000000,1000000'
            : 'required|integer|min:1|max:1000000';

        $validated = $request->validate([
            'type' => 'required|in:'.implode(',', StockEntryService::TYPES),
            'product_id' => ['required', 'string', Rule::exists('products', '_id')->whereNull('deleted_at')],
            'variant_id' => ['nullable', 'string', Rule::exists('product_variants', '_id')
                ->where('product_id', $request->input('product_id'))
                ->whereNull('deleted_at')],
            'lot_number' => 'nullable|string|max:100',
            'quantity' => $quantityRule,
            'unit_cost' => 'nullable|numeric|min:0',
            'entry_date' => 'nullable|date',
            'received_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:entry_date',
            'supplier' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $entry = $this->entries->post($validated, $admin?->getKey());
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.inventory.stock-entries.show', $entry->getKey())
            ->with('success', 'Stock entry posted. Lot and on-hand balances were updated.');
    }

    public function show(StockEntry $stockEntry)
    {
        $stockEntry->load(['product', 'variant', 'lot', 'user']);

        $lotEntries = $stockEntry->lot_id
            ? StockEntry::where('lot_id', $stockEntry->lot_id)->latest()->get()
            : collect();

        return view('admin.inventory.stock-entries.show', [
            'entry' => $stockEntry,
            'lotEntries' => $lotEntries,
        ]);
    }
}
