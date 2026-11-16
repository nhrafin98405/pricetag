@extends('layouts.admin.app')

@section('title', 'Create Product Variant')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Breadcrumb --}}
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Products</div>

            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.products.index') }}">
                                <i class="bx bx-package"></i>
                            </a>
                        </li>

                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.products.variants.index', $product) }}">
                                Variants
                            </a>
                        </li>

                        <li class="breadcrumb-item active">
                            Create Variant
                        </li>
                    </ol>
                </nav>
            </div>
        </div>

        {{-- Heading --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
            <div>
                <h6 class="mb-1 text-uppercase">Create Product Variant</h6>

                <p class="text-muted mb-0">
                    Add a new variation for {{ $product->name }}.
                </p>
            </div>

            <a href="{{ route('admin.products.variants.index', $product) }}"
                class="btn btn-light border mt-2 mt-sm-0">
                <i class="bx bx-arrow-back me-1"></i>
                Back to Variants
            </a>
        </div>

        {{-- Validation Summary --}}
        @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-start">
                <i class="bx bx-error-circle fs-4 me-2"></i>

                <div>
                    <strong>Please correct the following errors:</strong>

                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <button type="button" class="btn-close"
                data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        {{-- Parent Product --}}
        <div class="card radius-10 mb-4">
            <div class="card-body">
                <small class="text-muted">Parent Product</small>
                <h6 class="mb-1">{{ $product->name }}</h6>

                <span class="badge bg-info text-dark">
                    {{ ucfirst($product->product_type) }} Product
                </span>
            </div>
        </div>

        {{-- Variant Form --}}
        <form
            action="{{ route('admin.products.variants.store', $product) }}"
            method="POST">

            @csrf

            @include('admin.products.variants._form', [
            'product' => $product,
            'variant' => null,
            'attributes' => $attributes,
            'selectedAttributeValues' => [],
            ])

        </form>

    </div>
</div>
@endsection