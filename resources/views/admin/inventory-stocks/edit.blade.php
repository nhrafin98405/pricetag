@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Edit Stock Settings</h4>
                <p class="text-muted mb-0">
                    Update reorder settings and stock availability.
                </p>
            </div>

            <a href="{{ route('admin.inventory-stocks.index') }}"
                class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i>
                Back to Stock List
            </a>
        </div>

        {{-- Success Message --}}
        @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
        @endif

        {{-- Validation Errors --}}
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

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Stock Information</h5>
            </div>

            <div class="card-body">

                {{-- Product Information --}}
                <div class="row mb-4">

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Product</label>
                        <div class="fw-semibold">
                            {{ $inventoryStock->product->name ?? 'N/A' }}
                        </div>

                        @if($inventoryStock->productVariant)
                        <small class="text-muted">
                            Variant: {{ $inventoryStock->productVariant->name }}
                        </small>
                        @endif
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Warehouse</label>
                        <div class="fw-semibold">
                            {{ $inventoryStock->warehouse->name ?? 'N/A' }}
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Storage Location</label>
                        <div class="fw-semibold">
                            {{ $inventoryStock->location->name ?? 'N/A' }}
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Physical Stock</label>
                        <div class="fw-semibold fs-5">
                            {{ number_format($inventoryStock->quantity) }}
                        </div>
                        <small class="text-muted">
                            Quantity can only be changed through inventory operations.
                        </small>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Reserved Quantity</label>
                        <div class="fw-semibold">
                            {{ number_format($inventoryStock->reserved_quantity) }}
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Available Quantity</label>
                        <div class="fw-semibold">
                            {{ number_format($inventoryStock->available_quantity) }}
                        </div>
                    </div>

                </div>

                <hr>

                <h6 class="mb-3">Reorder Settings</h6>

                <form action="{{ route('admin.inventory-stocks.update', $inventoryStock) }}"
                    method="POST">

                    @csrf
                    @method('PUT')

                    <div class="row">

                        {{-- Reorder Level --}}
                        <div class="col-md-6 mb-3">
                            <label for="reorder_level" class="form-label">
                                Reorder Level <span class="text-danger">*</span>
                            </label>

                            <input type="number"
                                name="reorder_level"
                                id="reorder_level"
                                class="form-control @error('reorder_level') is-invalid @enderror"
                                value="{{ old('reorder_level', $inventoryStock->reorder_level) }}"
                                min="0"
                                max="4294967295"
                                required>

                            @error('reorder_level')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Reorder Quantity --}}
                        <div class="col-md-6 mb-3">
                            <label for="reorder_quantity" class="form-label">
                                Reorder Quantity <span class="text-danger">*</span>
                            </label>

                            <input type="number"
                                name="reorder_quantity"
                                id="reorder_quantity"
                                class="form-control @error('reorder_quantity') is-invalid @enderror"
                                value="{{ old('reorder_quantity', $inventoryStock->reorder_quantity) }}"
                                min="0"
                                max="4294967295"
                                required>

                            @error('reorder_quantity')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Status --}}
                        <div class="col-md-6 mb-3">
                            <label class="form-label d-block">Stock Status</label>

                            <input type="hidden" name="status" value="0">

                            <div class="form-check form-switch">
                                <input type="checkbox"
                                    name="status"
                                    id="status"
                                    value="1"
                                    class="form-check-input"
                                    @checked((bool) old('status', $inventoryStock->status))>

                                <label class="form-check-label" for="status">
                                    Active
                                </label>
                            </div>

                            @error('status')
                            <div class="text-danger small">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">

                        <a href="{{ route('admin.inventory-stocks.index') }}"
                            class="btn btn-outline-secondary">
                            Cancel
                        </a>

                        <button type="submit" class="btn btn-primary">
                            <i class="bx bx-save me-1"></i>
                            Update Stock Settings
                        </button>

                    </div>

                </form>

            </div>
        </div>

    </div>
</div>
@endsection