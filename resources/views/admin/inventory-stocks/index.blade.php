@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Stock Management</h4>
                <p class="text-muted mb-0">
                    Manage product stock across warehouses and storage locations.
                </p>
            </div>

            <a href="{{ route('admin.inventory-stocks.create') }}"
                class="btn btn-primary">
                <i class="bx bx-plus me-1"></i>
                Add Opening Stock
            </a>
        </div>

        {{-- Success Message --}}
        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        {{-- Error Messages --}}
        @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        {{-- Search & Filters --}}
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bx bx-filter-alt me-1"></i>
                    Search & Filter Stock
                </h5>
            </div>

            <div class="card-body">
                <form action="{{ route('admin.inventory-stocks.index') }}"
                    method="GET">

                    <div class="row g-3">

                        {{-- Search --}}
                        <div class="col-lg-4 col-md-6">
                            <label for="search" class="form-label">
                                Search Product / SKU / Variant
                            </label>

                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bx bx-search"></i>
                                </span>

                                <input type="text"
                                    name="search"
                                    id="search"
                                    class="form-control"
                                    placeholder="Product name, SKU or variant..."
                                    value="{{ request('search') }}">
                            </div>
                        </div>

                        {{-- Warehouse --}}
                        <div class="col-lg-3 col-md-6">
                            <label for="warehouse_id" class="form-label">
                                Warehouse
                            </label>

                            <select name="warehouse_id"
                                id="warehouse_id"
                                class="form-select">

                                <option value="">All Warehouses</option>

                                @foreach($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}"
                                    {{ (string) request('warehouse_id') === (string) $warehouse->id ? 'selected' : '' }}>

                                    {{ $warehouse->name }}
                                    @if(!$warehouse->status)
                                    (Inactive)
                                    @endif

                                </option>
                                @endforeach

                            </select>
                        </div>

                        {{-- Location --}}
                        <div class="col-lg-3 col-md-6">
                            <label for="location_id" class="form-label">
                                Storage Location
                            </label>

                            <select name="location_id"
                                id="location_id"
                                class="form-select">

                                <option value="">All Locations</option>

                                @foreach($locations as $location)
                                <option value="{{ $location->id }}"
                                    data-warehouse="{{ $location->warehouse_id }}"
                                    {{ (string) request('location_id') === (string) $location->id ? 'selected' : '' }}>

                                    {{ $location->name }}
                                    ({{ $location->warehouse->name ?? 'N/A' }})

                                    @if(!$location->status)
                                    - Inactive
                                    @endif

                                </option>
                                @endforeach

                            </select>
                        </div>

                        {{-- Stock Status --}}
                        <div class="col-lg-2 col-md-6">
                            <label for="stock_status" class="form-label">
                                Stock Status
                            </label>

                            <select name="stock_status"
                                id="stock_status"
                                class="form-select">

                                <option value="">All Status</option>

                                <option value="in_stock"
                                    {{ request('stock_status') === 'in_stock' ? 'selected' : '' }}>
                                    In Stock
                                </option>

                                <option value="low_stock"
                                    {{ request('stock_status') === 'low_stock' ? 'selected' : '' }}>
                                    Low Stock
                                </option>

                                <option value="out_of_stock"
                                    {{ request('stock_status') === 'out_of_stock' ? 'selected' : '' }}>
                                    Out of Stock
                                </option>

                                <option value="inactive"
                                    {{ request('stock_status') === 'inactive' ? 'selected' : '' }}>
                                    Inactive
                                </option>

                            </select>
                        </div>

                        {{-- Buttons --}}
                        <div class="col-12">
                            <div class="d-flex flex-wrap gap-2">

                                <button type="submit" class="btn btn-primary">
                                    <i class="bx bx-search me-1"></i>
                                    Search & Filter
                                </button>

                                <a href="{{ route('admin.inventory-stocks.index') }}"
                                    class="btn btn-outline-secondary">
                                    <i class="bx bx-reset me-1"></i>
                                    Reset
                                </a>

                            </div>
                        </div>

                    </div>
                </form>
            </div>
        </div>

        {{-- Stock Table --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0">Inventory Stock List</h5>

                <span class="text-muted small">
                    Total Records: {{ number_format($stocks->total()) }}
                </span>
            </div>

            <div class="card-body">

                <div class="table-responsive">
                    <table class="table align-middle table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Product</th>
                                <th>Warehouse</th>
                                <th>Location</th>
                                <th>Physical Stock</th>
                                <th>Reserved</th>
                                <th>Available</th>
                                <th>Reorder Level</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($stocks as $stock)
                            <tr>
                                <td>
                                    {{ $stocks->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $stock->product->name ?? 'N/A' }}
                                    </div>

                                    @if($stock->product)
                                    <small class="text-muted d-block">
                                        SKU: {{ $stock->product->sku }}
                                    </small>
                                    @endif

                                    @if($stock->productVariant)
                                    <small class="text-muted d-block">
                                        Variant: {{ $stock->productVariant->name }}
                                    </small>

                                    <small class="text-muted d-block">
                                        Variant SKU: {{ $stock->productVariant->sku }}
                                    </small>
                                    @endif
                                </td>

                                <td>
                                    {{ $stock->warehouse->name ?? 'N/A' }}
                                </td>

                                <td>
                                    {{ $stock->location->name ?? 'N/A' }}
                                </td>

                                <td>
                                    <span class="fw-semibold">
                                        {{ number_format($stock->quantity) }}
                                    </span>
                                </td>

                                <td>
                                    {{ number_format($stock->reserved_quantity) }}
                                </td>

                                <td>
                                    <span class="fw-semibold {{ $stock->available_quantity <= $stock->reorder_level ? 'text-danger' : 'text-success' }}">
                                        {{ number_format($stock->available_quantity) }}
                                    </span>
                                </td>

                                <td>
                                    {{ number_format($stock->reorder_level) }}
                                </td>

                                <td>
                                    @if(!$stock->status)
                                    <span class="badge bg-secondary">Inactive</span>

                                    @elseif($stock->available_quantity <= 0)
                                        <span class="badge bg-dark">Out of Stock</span>

                                        @elseif($stock->is_low_stock)
                                        <span class="badge bg-danger">Low Stock</span>

                                        @else
                                        <span class="badge bg-success">In Stock</span>
                                        @endif
                                </td>

                                <td>
                                    <div class="d-flex gap-2">

                                        <a href="{{ route('admin.inventory-stocks.show', $stock) }}"
                                            class="btn btn-sm btn-outline-info"
                                            title="View Stock">
                                            <i class="bx bx-show"></i>
                                        </a>

                                        <a href="{{ route('admin.inventory-stocks.edit', $stock) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Edit Stock Settings">
                                            <i class="bx bx-edit"></i>
                                        </a>

                                        @if($stock->quantity == 0 && $stock->reserved_quantity == 0 && !$stock->movements_count)
                                        <form action="{{ route('admin.inventory-stocks.destroy', $stock) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this empty stock record?');">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete Empty Stock">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                        @endif

                                    </div>
                                </td>
                            </tr>

                            @empty
                            <tr>
                                <td colspan="10" class="text-center py-5">
                                    <div class="mb-2">
                                        <i class="bx bx-package fs-1 text-muted"></i>
                                    </div>

                                    <h6 class="mb-1">No Stock Records Found</h6>

                                    <p class="text-muted mb-3">
                                        No inventory records match your search or filter criteria.
                                    </p>

                                    <a href="{{ route('admin.inventory-stocks.index') }}"
                                        class="btn btn-outline-secondary btn-sm">
                                        <i class="bx bx-reset me-1"></i>
                                        Clear Filters
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div class="mt-3">
                    {{ $stocks->links() }}
                </div>

            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const warehouseSelect = document.getElementById('warehouse_id');
        const locationSelect = document.getElementById('location_id');

        if (!warehouseSelect || !locationSelect) {
            return;
        }

        function filterLocations() {
            const warehouseId = warehouseSelect.value;
            const selectedLocation = locationSelect.value;

            Array.from(locationSelect.options).forEach(function(option) {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                const optionWarehouse = option.dataset.warehouse;

                option.hidden = warehouseId !== '' &&
                    optionWarehouse !== warehouseId;
            });

            const selectedOption = locationSelect.options[locationSelect.selectedIndex];

            if (
                selectedOption &&
                selectedOption.value &&
                selectedOption.hidden
            ) {
                locationSelect.value = '';
            }
        }

        warehouseSelect.addEventListener('change', filterLocations);

        filterLocations();
    });
</script>
@endpush