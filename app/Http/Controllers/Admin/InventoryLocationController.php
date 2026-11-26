<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryLocation;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryLocationController extends Controller
{
    public function index(): View
    {
        $locations = InventoryLocation::query()
            ->with('warehouse')
            ->withCount(['stocks', 'movements'])
            ->orderBy('warehouse_id')
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.inventory-locations.index', compact('locations'));
    }

    public function create(): View
    {
        $warehouses = Warehouse::query()
            ->where('status', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return view('admin.inventory-locations.create', compact('warehouses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateLocation($request);

        DB::transaction(function () use ($validated) {
            // Lock the warehouse to prevent concurrent default changes.
            Warehouse::query()
                ->whereKey($validated['warehouse_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $hasDefault = InventoryLocation::query()
                ->where('warehouse_id', $validated['warehouse_id'])
                ->where('status', true)
                ->where('is_default', true)
                ->exists();

            // First active location becomes the default automatically.
            $makeDefault = (bool) ($validated['is_default'] ?? false)
                || (! $hasDefault && (bool) $validated['status']);

            if ($makeDefault) {
                InventoryLocation::query()
                    ->where('warehouse_id', $validated['warehouse_id'])
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            InventoryLocation::create([
                ...$validated,
                'is_default' => $makeDefault,
            ]);
        });

        return redirect()
            ->route('admin.inventory-locations.index')
            ->with('success', 'Inventory location created successfully.');
    }

    public function edit(InventoryLocation $inventoryLocation): View
    {
        $warehouses = Warehouse::query()
            ->where('status', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return view(
            'admin.inventory-locations.edit',
            compact('inventoryLocation', 'warehouses')
        );
    }

    public function update(
        Request $request,
        InventoryLocation $inventoryLocation
    ): RedirectResponse {
        $validated = $this->validateLocation(
            $request,
            $inventoryLocation
        );

        // Do not move a location that already has stock or history.
        if (
            (int) $inventoryLocation->warehouse_id !== (int) $validated['warehouse_id']
            && (
                $inventoryLocation->stocks()->exists()
                || $inventoryLocation->movements()->exists()
            )
        ) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'This location has stock or movement history and cannot be moved to another warehouse.',
            ]);
        }

        DB::transaction(function () use ($validated, $inventoryLocation) {
            Warehouse::query()
                ->whereKey($validated['warehouse_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $hasOtherDefault = InventoryLocation::query()
                ->where('warehouse_id', $validated['warehouse_id'])
                ->where('id', '!=', $inventoryLocation->id)
                ->where('status', true)
                ->where('is_default', true)
                ->exists();

            if (
                $inventoryLocation->is_default
                && ! $validated['status']
                && ! $hasOtherDefault
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Assign another active default location before deactivating this location.',
                ]);
            }

            $makeDefault = (bool) ($validated['is_default'] ?? false);

            if (! $makeDefault && ! $hasOtherDefault && $validated['status']) {
                $makeDefault = true;
            }

            if ($makeDefault) {
                InventoryLocation::query()
                    ->where('warehouse_id', $validated['warehouse_id'])
                    ->where('id', '!=', $inventoryLocation->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $inventoryLocation->update([
                ...$validated,
                'is_default' => $makeDefault,
            ]);
        });

        return redirect()
            ->route('admin.inventory-locations.index')
            ->with('success', 'Inventory location updated successfully.');
    }

    public function destroy(
        InventoryLocation $inventoryLocation
    ): RedirectResponse {
        if ($inventoryLocation->stocks()->exists()) {
            return back()->withErrors([
                'location' => 'This location has stock records and cannot be deleted.',
            ]);
        }

        if ($inventoryLocation->movements()->exists()) {
            return back()->withErrors([
                'location' => 'This location has inventory movement history and cannot be deleted.',
            ]);
        }

        if ($inventoryLocation->is_default) {
            return back()->withErrors([
                'location' => 'Assign another default location before deleting this location.',
            ]);
        }

        $inventoryLocation->delete();

        return redirect()
            ->route('admin.inventory-locations.index')
            ->with('success', 'Inventory location moved to trash successfully.');
    }

    private function validateLocation(
        Request $request,
        ?InventoryLocation $inventoryLocation = null
    ): array {
        $validated = $request->validate([
            'warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')
                    ->where(fn($query) => $query
                        ->where('status', true)
                        ->whereNull('deleted_at')),
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('inventory_locations', 'code')
                    ->where(fn($query) => $query
                        ->where('warehouse_id', $request->input('warehouse_id')))
                    ->ignore($inventoryLocation?->id),
            ],

            'type' => [
                'required',
                'string',
                'max:30',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'aisle' => [
                'nullable',
                'string',
                'max:50',
            ],

            'rack' => [
                'nullable',
                'string',
                'max:50',
            ],

            'shelf' => [
                'nullable',
                'string',
                'max:50',
            ],

            'bin' => [
                'nullable',
                'string',
                'max:50',
            ],

            'sort_order' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],

            'status' => [
                'required',
                'boolean',
            ],

            'is_default' => [
                'nullable',
                'boolean',
            ],
        ]);

        if (
            ! $validated['status']
            && ($validated['is_default'] ?? false)
        ) {
            throw ValidationException::withMessages([
                'is_default' => 'An inactive location cannot be the default location.',
            ]);
        }

        return $validated;
    }
}
