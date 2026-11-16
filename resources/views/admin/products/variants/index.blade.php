@extends('layouts.admin.app')

@section('title', 'Product Variants')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Breadcrumb --}}
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Catalog</div>

            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.products.index') }}">
                                <i class="bx bx-package"></i>
                            </a>
                        </li>

                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.products.index') }}">
                                Products
                            </a>
                        </li>

                        <li class="breadcrumb-item active">
                            Variants
                        </li>
                    </ol>
                </nav>
            </div>

            <div class="ms-auto">
                <a href="{{ route('admin.products.variants.create', $product) }}"
                    class="btn btn-primary">
                    <i class="bx bx-plus me-1"></i>
                    Add Variant
                </a>
            </div>
        </div>

        {{-- Heading --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
            <div>
                <h6 class="mb-1 text-uppercase">Product Variants</h6>
                <p class="text-muted mb-0">
                    Manage variations of {{ $product->name }}.
                </p>
            </div>

            <a href="{{ route('admin.products.index') }}"
                class="btn btn-light border mt-2 mt-sm-0">
                <i class="bx bx-arrow-back me-1"></i>
                Back to Products
            </a>
        </div>

        {{-- Product Information --}}
        <div class="card radius-10 mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <small class="text-muted">Parent Product</small>
                        <h5 class="mb-1">{{ $product->name }}</h5>

                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge bg-info text-dark">
                                {{ ucfirst($product->product_type) }} Product
                            </span>

                            <span class="badge bg-light text-dark border">
                                SKU: {{ $product->sku ?: '—' }}
                            </span>
                        </div>
                    </div>

                    <div class="text-sm-end">
                        <small class="text-muted">Base Product Price</small>
                        <h5 class="mb-0">
                            {{ number_format((float) $product->price, 2) }}
                        </h5>
                    </div>
                </div>
            </div>
        </div>

        {{-- Flash Messages --}}
        @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bx bx-check-circle me-1"></i>
            {{ session('success') }}

            <button type="button" class="btn-close"
                data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bx bx-error-circle me-1"></i>
            {{ session('error') }}

            <button type="button" class="btn-close"
                data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        {{-- Summary --}}
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 mb-4">

            <div class="col">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary">Total Variants</p>
                        <h4 class="mb-0">{{ $variants->total() }}</h4>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary">Current Page</p>
                        <h4 class="mb-0">{{ $variants->currentPage() }}</h4>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <p class="mb-1 text-secondary">Parent Product</p>
                        <h6 class="mb-0">{{ $product->name }}</h6>
                    </div>
                </div>
            </div>

        </div>

        {{-- Variants Table --}}
        <div class="card radius-10">
            <div class="card-header">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h6 class="mb-0">All Variants</h6>

                    <span class="text-muted small">
                        Showing {{ $variants->firstItem() ?? 0 }}
                        - {{ $variants->lastItem() ?? 0 }}
                        of {{ $variants->total() }} variants
                    </span>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th style="min-width: 180px;">Variant</th>
                                <th>SKU</th>
                                <th>Attributes</th>
                                <th>Price</th>
                                <th>Weight</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($variants as $variant)
                            <tr>
                                <td>
                                    <div class="fw-semibold">
                                        {{ $variant->name }}
                                    </div>

                                    <small class="text-muted">
                                        ID: {{ $variant->id }}
                                    </small>
                                </td>

                                <td>
                                    <span class="text-nowrap">
                                        {{ $variant->sku }}
                                    </span>
                                </td>

                                <td>
                                    @forelse ($variant->attributeValues as $attributeValue)
                                    <span class="badge bg-light text-dark border mb-1">
                                        {{ $attributeValue->attribute->name ?? 'Attribute' }}:
                                        {{ $attributeValue->value }}
                                    </span>
                                    @empty
                                    <span class="text-muted">—</span>
                                    @endforelse
                                </td>

                                <td>
                                    @if ($variant->price !== null)
                                    <span class="fw-semibold">
                                        {{ number_format((float) $variant->price, 2) }}
                                    </span>
                                    @else
                                    <span class="text-muted">
                                        Use product price
                                    </span>
                                    @endif

                                    @if ($variant->compare_at_price !== null)
                                    <div>
                                        <small class="text-muted text-decoration-line-through">
                                            {{ number_format((float) $variant->compare_at_price, 2) }}
                                        </small>
                                    </div>
                                    @endif
                                </td>

                                <td>
                                    {{ $variant->weight !== null
                                        ? number_format((float) $variant->weight, 3)
                                        : '—' }}
                                </td>

                                <td>
                                    @if ($variant->status)
                                    <span class="badge bg-success">Active</span>
                                    @else
                                    <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>

                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">

                                        <a href="{{ route('admin.products.variants.edit', [$product, $variant]) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Edit Variant">
                                            <i class="bx bx-edit"></i>
                                        </a>

                                        <form
                                            action="{{ route('admin.products.variants.destroy', [$product, $variant]) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this variant?');">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete Variant">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="mb-3">
                                        <i class="bx bx-layer text-muted"
                                            style="font-size: 3rem;"></i>
                                    </div>

                                    <h6>No Variants Found</h6>

                                    <p class="text-muted mb-3">
                                        This product doesn't have any variants yet.
                                    </p>

                                    <a href="{{ route('admin.products.variants.create', $product) }}"
                                        class="btn btn-primary">
                                        <i class="bx bx-plus me-1"></i>
                                        Create First Variant
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if ($variants->hasPages())
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-4">
                    <div class="text-muted small">
                        Page {{ $variants->currentPage() }}
                        of {{ $variants->lastPage() }}
                    </div>

                    {{ $variants->links() }}
                </div>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection