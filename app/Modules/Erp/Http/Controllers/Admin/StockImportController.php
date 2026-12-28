<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockImport;
use App\Modules\Erp\Contracts\StockEntryServiceInterface;
use App\Modules\Erp\Contracts\StockImportServiceInterface;
use App\Modules\Erp\Services\Inventory\StockEntryService;
use Illuminate\Http\Request;

class StockImportController extends Controller
{
    public function __construct(
        protected StockImportServiceInterface $importer,
        protected StockEntryServiceInterface $entries
    ) {}

    public function index()
    {
        $imports = StockImport::latest()->paginate(20);

        return view('admin.inventory.imports.index', compact('imports'));
    }

    public function create()
    {
        return view('admin.inventory.imports.create', [
            'types' => StockEntryService::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'stock_file' => 'required|file|mimes:csv,txt|max:2048',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $import = $this->importer->create(
                $validated,
                $request->file('stock_file'),
                auth()->guard('admin')->user()?->getKey()
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.inventory.imports.show', $import->getKey())
            ->with('success', $import->failed_rows > 0
                ? 'Import staged with row errors. Fix the file and import again, or post the valid rows.'
                : 'Import staged. Review the rows, then post them to stock.');
    }

    public function show(StockImport $stockImport)
    {
        $stockImport->load('rows.product', 'rows.variant');

        return view('admin.inventory.imports.show', ['import' => $stockImport]);
    }

    public function post(StockImport $stockImport)
    {
        if ($stockImport->status === 'posted') {
            return back()->with('error', 'This import has already been posted.');
        }

        $stockImport = $this->entries->postImport($stockImport);

        return back()->with(
            $stockImport->failed_rows > 0 ? 'error' : 'success',
            $stockImport->failed_rows > 0
                ? "Posted {$stockImport->processed_rows} rows; {$stockImport->failed_rows} rows failed."
                : "Posted {$stockImport->processed_rows} rows to stock."
        );
    }
}
