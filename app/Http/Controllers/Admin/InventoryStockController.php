<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryStockController extends Controller
{
    public function __construct(
        private readonly InventoryStockService $stockService
    ) {}

    /**
     * Display inventory stock records with search and filters.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],

            'warehouse_id' => [
                'nullable',
                'integer',
            ],

            'location_id' => [
                'nullable',
                'integer',
            ],

            'stock_status' => [
                'nullable',
                'string',
                Rule::in([
                    'in_stock',
                    'low_stock',
                    'out_of_stock',
                    'inactive',
                ]),
            ],
        ]);

        $search = trim($filters['search'] ?? '');

        $stocksQuery = InventoryStock::query()
            ->with([
                'warehouse',
                'location',
                'product',
                'productVariant',
            ])
            ->withCount('movements');

        /*
        |--------------------------------------------------------------------------
        | Product / SKU / Variant Search
        |--------------------------------------------------------------------------
        */

        if ($search !== '') {
            $stocksQuery->where(function ($query) use ($search) {
                $query->whereHas('product', function ($productQuery) use ($search) {
                    $productQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                })
                    ->orWhereHas('productVariant', function ($variantQuery) use ($search) {
                        $variantQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Warehouse Filter
        |--------------------------------------------------------------------------
        */

        if (!empty($filters['warehouse_id'])) {
            $stocksQuery->where(
                'warehouse_id',
                $filters['warehouse_id']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Storage Location Filter
        |--------------------------------------------------------------------------
        */

        if (!empty($filters['location_id'])) {
            $stocksQuery->where(
                'location_id',
                $filters['location_id']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Stock Status Filter
        |--------------------------------------------------------------------------
        */

        $stockStatus = $filters['stock_status'] ?? '';

        switch ($stockStatus) {
            case 'in_stock':

                $stocksQuery
                    ->where('status', true)
                    ->whereRaw(
                        '(quantity - reserved_quantity) > reorder_level'
                    );

                break;

            case 'low_stock':

                $stocksQuery
                    ->where('status', true)
                    ->whereRaw(
                        '(quantity - reserved_quantity) > 0'
                    )
                    ->whereRaw(
                        '(quantity - reserved_quantity) <= reorder_level'
                    );

                break;

            case 'out_of_stock':

                $stocksQuery
                    ->where('status', true)
                    ->whereRaw(
                        '(quantity - reserved_quantity) <= 0'
                    );

                break;

            case 'inactive':

                $stocksQuery->where('status', false);

                break;
        }

        /*
        |--------------------------------------------------------------------------
        | Sorting & Pagination
        |--------------------------------------------------------------------------
        */

        $stocks = $stocksQuery
            ->orderBy('product_id')
            ->orderBy('warehouse_id')
            ->orderBy('location_id')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | Filter Dropdown Data
        |--------------------------------------------------------------------------
        */

        $warehouses = Warehouse::query()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $locations = InventoryLocation::query()
            ->with('warehouse')
            ->orderBy('warehouse_id')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return view('admin.inventory-stocks.index', compact(
            'stocks',
            'warehouses',
            'locations',
            'filters'
        ));
    }

    /**
     * Show the form for creating opening stock.
     */
    public function create(): View
    {
        $warehouses = Warehouse::query()
            ->where('status', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $locations = InventoryLocation::query()
            ->where('status', true)
            ->with('warehouse')
            ->orderBy('warehouse_id')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->where('track_inventory', true)
            ->orderBy('name')
            ->get();

        $variants = ProductVariant::query()
            ->where('status', true)
            ->with('product')
            ->whereHas('product', function ($query) {
                $query->where('track_inventory', true)
                    ->where('product_type', 'variable');
            })
            ->orderBy('product_id')
            ->orderBy('name')
            ->get();

        return view(
            'admin.inventory-stocks.create',
            compact('warehouses', 'locations', 'products', 'variants')
        );
    }

    /**
     * Store a new opening stock record.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateStock($request);

        $this->stockService->createOpeningStock(
            $validated,
            auth()->id()
        );

        return redirect()
            ->route('admin.inventory-stocks.index')
            ->with('success', 'Opening stock created successfully.');
    }

    /**
     * Show stock details.
     */
    public function show(InventoryStock $inventoryStock): View
    {
        $inventoryStock->load([
            'warehouse',
            'location',
            'product',
            'productVariant',
        ]);

        $movements = $inventoryStock->movements()
            ->with('creator')
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.inventory-stocks.show', compact(
            'inventoryStock',
            'movements'
        ));
    }

    /**
     * Show the form for editing stock settings.
     */
    public function edit(InventoryStock $inventoryStock): View
    {
        $inventoryStock->load([
            'warehouse',
            'location',
            'product',
            'productVariant',
        ]);

        return view(
            'admin.inventory-stocks.edit',
            compact('inventoryStock')
        );
    }

    /**
     * Update reorder settings and status only.
     */
    public function update(
        Request $request,
        InventoryStock $inventoryStock
    ): RedirectResponse {
        $validated = $request->validate([
            'reorder_level' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],

            'reorder_quantity' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],

            'status' => [
                'required',
                'boolean',
            ],
        ]);

        $this->stockService->updateStockSettings(
            $inventoryStock->id,
            $validated
        );

        return redirect()
            ->route('admin.inventory-stocks.index')
            ->with('success', 'Stock settings updated successfully.');
    }

    /**
     * Delete a stock record only when it has no history or quantity.
     */
    public function destroy(
        InventoryStock $inventoryStock
    ): RedirectResponse {
        if ($inventoryStock->movements()->exists()) {
            return back()->withErrors([
                'stock' => 'This stock has movement history and cannot be deleted.',
            ]);
        }

        if (
            $inventoryStock->quantity > 0 ||
            $inventoryStock->reserved_quantity > 0
        ) {
            return back()->withErrors([
                'stock' => 'Stock with physical or reserved quantity cannot be deleted.',
            ]);
        }

        $inventoryStock->delete();

        return redirect()
            ->route('admin.inventory-stocks.index')
            ->with('success', 'Empty stock record deleted successfully.');
    }

    /**
     * Validate opening stock data.
     */
    private function validateStock(Request $request): array
    {
        return $request->validate([
            'warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')
                    ->where(fn($query) => $query
                        ->where('status', true)
                        ->whereNull('deleted_at')),
            ],

            'location_id' => [
                'required',
                'integer',
                Rule::exists('inventory_locations', 'id')
                    ->where(fn($query) => $query
                        ->where('warehouse_id', $request->input('warehouse_id'))
                        ->where('status', true)
                        ->whereNull('deleted_at')),
            ],

            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where(fn($query) => $query
                        ->where('track_inventory', true)
                        ->whereNull('deleted_at')),
            ],

            'product_variant_id' => [
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')
                    ->where(fn($query) => $query
                        ->where('product_id', $request->input('product_id'))
                        ->where('status', true)),
            ],

            'quantity' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],

            'reorder_level' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],

            'reorder_quantity' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],

            'status' => [
                'required',
                'boolean',
            ],
        ]);
    }
}
