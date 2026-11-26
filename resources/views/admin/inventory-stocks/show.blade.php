@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Stock Details</h4>
                <p class="text-muted mb-0">
                    View product inventory information and movement history.
                </p>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('admin.inventory-stocks.edit', $inventoryStock) }}"
                    class="btn btn-primary">
                    <i class="bx bx-edit me-1"></i>
                    Edit Settings
                </a>

                <a href="{{ route('admin.inventory-stocks.index') }}"
                    class="btn btn-outline-secondary">
                    <i class="bx bx-arrow-back me-1"></i>
                    Back
                </a>
            </div>
        </div>

        {{-- Stock Status --}}
        @if(!$inventoryStock->status)
        <div class="alert alert-secondary">
            This stock record is currently inactive.
        </div>
        @elseif($inventoryStock->is_low_stock)
        <div class="alert alert-warning">
            <i class="bx bx-error-circle me-1"></i>
            Low stock alert: Available quantity has reached the reorder level.
        </div>
        @endif

        {{-- Product Information --}}
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Product & Storage Information</h5>
            </div>

            <div class="card-body">
                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Product</label>
                        <div class="fw-semibold">
                            {{ $inventoryStock->product->name ?? 'N/A' }}
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Product Variant</label>
                        <div class="fw-semibold">
                            {{ $inventoryStock->productVariant->name ?? 'No Variant' }}
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Warehouse</label>
                        <div class="fw-semibold">
                            {{ $inventoryStock->warehouse->name ?? 'N/A' }}
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Storage Location</label>
                        <div class="fw-semibold">
                            {{ $inventoryStock->location->name ?? 'N/A' }}
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Last Counted At</label>
                        <div class="fw-semibold">
                            {{ $inventoryStock->last_counted_at?->format('d M Y, h:i A') ?? 'Not counted yet' }}
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="text-muted small">Stock Status</label>
                        <div>
                            @if(!$inventoryStock->status)
                            <span class="badge bg-secondary">Inactive</span>
                            @elseif($inventoryStock->is_low_stock)
                            <span class="badge bg-danger">Low Stock</span>
                            @else
                            <span class="badge bg-success">In Stock</span>
                            @endif
                        </div>
                    </div>

                </div>
            </div>
        </div>

        {{-- Stock Summary --}}
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4">

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <p class="text-muted mb-1">Physical Stock</p>
                        <h4 class="mb-0">
                            {{ number_format($inventoryStock->quantity) }}
                        </h4>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <p class="text-muted mb-1">Reserved Quantity</p>
                        <h4 class="mb-0">
                            {{ number_format($inventoryStock->reserved_quantity) }}
                        </h4>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <p class="text-muted mb-1">Available Quantity</p>
                        <h4 class="mb-0">
                            {{ number_format($inventoryStock->available_quantity) }}
                        </h4>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <p class="text-muted mb-1">Reorder Level</p>
                        <h4 class="mb-0">
                            {{ number_format($inventoryStock->reorder_level) }}
                        </h4>
                    </div>
                </div>
            </div>

        </div>

        {{-- Reorder Settings --}}
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Reorder Settings</h5>
            </div>

            <div class="card-body">
                <div class="row">

                    <div class="col-md-6">
                        <label class="text-muted small">Reorder Level</label>
                        <div class="fw-semibold">
                            {{ number_format($inventoryStock->reorder_level) }}
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="text-muted small">Reorder Quantity</label>
                        <div class="fw-semibold">
                            {{ number_format($inventoryStock->reorder_quantity) }}
                        </div>
                    </div>

                </div>
            </div>
        </div>

        {{-- Movement History --}}
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Stock Movement History</h5>
            </div>

            <div class="card-body">

                <div class="table-responsive">
                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Date & Time</th>
                                <th>Movement Type</th>
                                <th>Quantity Change</th>
                                <th>Before</th>
                                <th>After</th>
                                <th>Reason</th>
                                <th>Performed By</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($movements as $movement)
                            <tr>
                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    {{ $movement->occurred_at?->format('d M Y, h:i A') ?? 'N/A' }}
                                </td>

                                <td>
                                    <span class="badge bg-light text-dark border">
                                        {{ ucwords(str_replace('_', ' ', $movement->type)) }}
                                    </span>
                                </td>

                                <td>
                                    @if($movement->quantity > 0)
                                    <span class="text-success fw-semibold">
                                        +{{ number_format($movement->quantity) }}
                                    </span>
                                    @elseif($movement->quantity < 0)
                                        <span class="text-danger fw-semibold">
                                        {{ number_format($movement->quantity) }}
                                        </span>
                                        @else
                                        0
                                        @endif
                                </td>

                                <td>
                                    {{ number_format($movement->quantity_before) }}
                                </td>

                                <td>
                                    {{ number_format($movement->quantity_after) }}
                                </td>

                                <td>
                                    {{ $movement->reason ?? '—' }}
                                </td>

                                <td>
                                    {{ $movement->creator->name ?? 'System' }}
                                </td>
                            </tr>

                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="bx bx-history fs-1 text-muted"></i>
                                    <h6 class="mb-1">No Movement History</h6>
                                    <p class="text-muted mb-0">
                                        No stock movements have been recorded yet.
                                    </p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>

                <div class="mt-3">
                    {{ $movements->links() }}
                </div>

            </div>
        </div>

    </div>
</div>
@endsection