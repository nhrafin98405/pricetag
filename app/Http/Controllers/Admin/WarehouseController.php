<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(): View
    {
        $warehouses = Warehouse::query()
            ->withCount([
                'locations',
                'stocks',
                'movements',
            ])
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10);

        return view('admin.warehouses.index', compact('warehouses'));
    }

    public function create(): View
    {
        return view('admin.warehouses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateWarehouse($request);

        DB::transaction(function () use ($validated) {
            $makeDefault = (bool) ($validated['is_default'] ?? false);

            if ($makeDefault) {
                Warehouse::query()
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            Warehouse::create($validated);
        });

        return redirect()
            ->route('admin.warehouses.index')
            ->with('success', 'Warehouse created successfully.');
    }

    public function edit(Warehouse $warehouse): View
    {
        return view('admin.warehouses.edit', compact('warehouse'));
    }

    public function update(
        Request $request,
        Warehouse $warehouse
    ): RedirectResponse {
        $validated = $this->validateWarehouse(
            $request,
            $warehouse
        );

        DB::transaction(function () use ($validated, $warehouse) {
            $makeDefault = (bool) ($validated['is_default'] ?? false);

            if ($makeDefault) {
                Warehouse::query()
                    ->where('id', '!=', $warehouse->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $warehouse->update($validated);
        });

        return redirect()
            ->route('admin.warehouses.index')
            ->with('success', 'Warehouse updated successfully.');
    }

    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        if ($warehouse->locations()->exists()) {
            return back()->withErrors([
                'warehouse' => 'This warehouse has inventory locations. Please remove or reassign them first.',
            ]);
        }

        if ($warehouse->stocks()->exists()) {
            return back()->withErrors([
                'warehouse' => 'This warehouse has stock records and cannot be deleted.',
            ]);
        }

        if ($warehouse->movements()->exists()) {
            return back()->withErrors([
                'warehouse' => 'This warehouse has inventory movement history and cannot be deleted.',
            ]);
        }

        if ($warehouse->is_default) {
            return back()->withErrors([
                'warehouse' => 'Please assign another default warehouse before deleting this warehouse.',
            ]);
        }

        $warehouse->delete();

        return redirect()
            ->route('admin.warehouses.index')
            ->with('success', 'Warehouse moved to trash successfully.');
    }

    private function validateWarehouse(
        Request $request,
        ?Warehouse $warehouse = null
    ): array {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('warehouses', 'code')
                    ->ignore($warehouse?->id),
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'address' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'city' => [
                'nullable',
                'string',
                'max:100',
            ],

            'state' => [
                'nullable',
                'string',
                'max:100',
            ],

            'postal_code' => [
                'nullable',
                'string',
                'max:30',
            ],

            'country' => [
                'required',
                'string',
                'max:100',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'manager_name' => [
                'nullable',
                'string',
                'max:255',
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
    }
}
