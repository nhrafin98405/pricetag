@extends('layouts.admin.app')

@section('title', 'Products')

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
                        <li class="breadcrumb-item active" aria-current="page">
                            Products
                        </li>
                    </ol>
                </nav>
            </div>

            <div class="ms-auto">
                <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
                    <i class="bx bx-plus me-1"></i>
                    Add Product
                </a>
            </div>
        </div>

        {{-- Page Heading --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
            <div>
                <h6 class="mb-1 text-uppercase">Product Management</h6>
                <p class="text-muted mb-0">
                    Manage your PriceTag products, pricing and catalog visibility.
                </p>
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

        @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Please check the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>

            <button type="button" class="btn-close"
                data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        {{-- Summary Cards --}}
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">

            <div class="col">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Products Found</p>
                                <h4 class="mb-0">{{ $products->total() }}</h4>
                            </div>
                            <div class="ms-auto widget-icon bg-light-primary text-primary rounded-circle">
                                <i class="bx bx-package fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Current Page</p>
                                <h4 class="mb-0">{{ $products->currentPage() }}</h4>
                            </div>
                            <div class="ms-auto widget-icon bg-light-info text-info rounded-circle">
                                <i class="bx bx-list-ol fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Active Filters</p>
                                <h4 class="mb-0">
                                    {{ collect(request()->only('search', 'status', 'product_type'))->filter(fn ($value) => $value !== null && $value !== '')->count() }}
                                </h4>
                            </div>
                            <div class="ms-auto widget-icon bg-light-warning text-warning rounded-circle">
                                <i class="bx bx-filter-alt fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Per Page</p>
                                <h4 class="mb-0">{{ $products->perPage() }}</h4>
                            </div>
                            <div class="ms-auto widget-icon bg-light-success text-success rounded-circle">
                                <i class="bx bx-table fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- Search and Filters --}}
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="bx bx-filter-alt me-1"></i>
                    Search & Filters
                </h6>
            </div>

            <div class="card-body">
                <form method="GET" action="{{ route('admin.products.index') }}">
                    <div class="row g-3 align-items-end">

                        <div class="col-lg-5 col-md-6">
                            <label for="search" class="form-label">Search Products</label>

                            <input
                                type="text"
                                name="search"
                                id="search"
                                class="form-control"
                                value="{{ request('search') }}"
                                placeholder="Product name, SKU or slug...">
                        </div>

                        <div class="col-lg-3 col-md-6">
                            <label for="status" class="form-label">Status</label>

                            <select name="status" id="status" class="form-select">
                                <option value="">All Statuses</option>
                                <option value="1" @selected(request('status')==='1' )>
                                    Active
                                </option>
                                <option value="0" @selected(request('status')==='0' )>
                                    Inactive
                                </option>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-6">
                            <label for="product_type" class="form-label">Product Type</label>

                            <select name="product_type" id="product_type" class="form-select">
                                <option value="">All Types</option>
                                <option value="simple"
                                    @selected(request('product_type')==='simple' )>
                                    Simple
                                </option>
                                <option value="variable"
                                    @selected(request('product_type')==='variable' )>
                                    Variable
                                </option>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-6 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-fill">
                                <i class="bx bx-search me-1"></i>
                                Filter
                            </button>

                            <a href="{{ route('admin.products.index') }}"
                                class="btn btn-light border"
                                title="Clear filters">
                                <i class="bx bx-reset"></i>
                            </a>
                        </div>

                    </div>
                </form>
            </div>
        </div>

        {{-- Products Table --}}
        <div class="card radius-10">
            <div class="card-header">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h6 class="mb-0">All Products</h6>

                    <span class="text-muted small">
                        Showing {{ $products->firstItem() ?? 0 }}
                        – {{ $products->lastItem() ?? 0 }}
                        of {{ $products->total() }} products
                    </span>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th style="min-width: 260px;">Product</th>
                                <th>SKU</th>
                                <th>Type</th>
                                <th>Price</th>
                                <th>Categories</th>
                                <th class="text-center">Variants</th>
                                <th class="text-center">Images</th>
                                <th>Status</th>
                                <th class="text-center">Featured</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($products as $product)
                            @php
                            $primaryMedia = $product->media->first(
                            fn ($media) => $media->type === 'image' && $media->is_primary
                            );

                            $firstImage = $primaryMedia
                            ?? $product->media->first(fn ($media) => $media->type === 'image');
                            @endphp

                            <tr>
                                {{-- Product --}}
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        @if ($firstImage)
                                        <img
                                            src="{{ $firstImage->external_url ?: asset('storage/' . ltrim($firstImage->file_path ?? '', '/')) }}"
                                            alt="{{ $firstImage->alt_text ?: $product->name }}"
                                            class="rounded border"
                                            style="width: 55px; height: 55px; object-fit: cover;">
                                        @else
                                        <div class="rounded border bg-light d-flex align-items-center justify-content-center"
                                            style="width: 55px; height: 55px; flex-shrink: 0;">
                                            <i class="bx bx-image text-secondary fs-3"></i>
                                        </div>
                                        @endif

                                        <div>
                                            <div class="fw-semibold">
                                                {{ $product->name }}
                                            </div>

                                            <small class="text-muted">
                                                {{ $product->slug }}
                                            </small>

                                            @if ($product->brand)
                                            <div class="small text-muted">
                                                {{ $product->brand }}
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- SKU --}}
                                <td>
                                    <span class="text-nowrap">
                                        {{ $product->sku ?: '—' }}
                                    </span>
                                </td>

                                {{-- Product Type --}}
                                <td>
                                    @if ($product->product_type === 'variable')
                                    <span class="badge bg-info text-dark">Variable</span>
                                    @else
                                    <span class="badge bg-light text-dark border">Simple</span>
                                    @endif
                                </td>

                                {{-- Price --}}
                                <td>
                                    <div class="fw-semibold text-nowrap">
                                        {{ number_format((float) $product->price, 2) }}
                                    </div>

                                    @if ($product->compare_at_price !== null
                                    && (float) $product->compare_at_price > (float) $product->price)
                                    <small class="text-muted text-decoration-line-through">
                                        {{ number_format((float) $product->compare_at_price, 2) }}
                                    </small>
                                    @endif
                                </td>

                                {{-- Categories --}}
                                <td>
                                    @forelse ($product->categories as $category)
                                    <span class="badge bg-light text-dark border mb-1">
                                        {{ $category->name }}
                                    </span>
                                    @empty
                                    <span class="text-muted">—</span>
                                    @endforelse
                                </td>

                                {{-- Variants --}}
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        {{ $product->variants_count }}
                                    </span>
                                </td>

                                {{-- Images --}}
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        {{ $product->media_count }}
                                    </span>
                                </td>

                                {{-- Status --}}
                                <td>
                                    @if ($product->status)
                                    <span class="badge bg-success">Active</span>
                                    @else
                                    <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>

                                {{-- Featured --}}
                                <td class="text-center">
                                    @if ($product->featured)
                                    <i class="bx bxs-star text-warning fs-5"
                                        title="Featured"></i>
                                    @else
                                    <span class="text-muted">—</span>
                                    @endif
                                </td>

                                
                                {{-- Actions --}}
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">

                                        @if ($product->product_type === 'variable' || $product->variants_count > 0)
                                        <a
                                            href="{{ route('admin.products.variants.index', $product) }}"
                                            class="btn btn-sm btn-outline-info"
                                            title="Manage Variants">
                                            <i class="bx bx-layer"></i>
                                        </a>
                                        @endif

                                        <a
                                            href="{{ route('admin.products.edit', $product) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Edit Product">
                                            <i class="bx bx-edit"></i>
                                        </a>

                                        <form
                                            action="{{ route('admin.products.destroy', $product) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this product?');">

                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete Product">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="10" class="text-center py-5">
                                    <div class="mb-3">
                                        <i class="bx bx-package text-muted"
                                            style="font-size: 3rem;"></i>
                                    </div>

                                    <h6>No Products Found</h6>

                                    <p class="text-muted mb-3">
                                        @if (request()->hasAny(['search', 'status', 'product_type']))
                                        No products match your current search or filters.
                                        Try changing the filters.
                                        @else
                                        You haven't added any products yet.
                                        @endif
                                    </p>

                                    <a href="{{ route('admin.products.create') }}"
                                        class="btn btn-primary">
                                        <i class="bx bx-plus me-1"></i>
                                        Add Your First Product
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if ($products->hasPages())
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-4">
                    <div class="text-muted small">
                        Page {{ $products->currentPage() }}
                        of {{ $products->lastPage() }}
                    </div>

                    <div>
                        {{ $products->links() }}
                    </div>
                </div>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection