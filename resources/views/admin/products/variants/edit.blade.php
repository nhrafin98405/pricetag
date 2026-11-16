@extends('layouts.admin.app')

@section('title', 'Edit Product Variant')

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
                            Edit Variant
                        </li>
                    </ol>
                </nav>
            </div>
        </div>

        {{-- Heading --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
            <div>
                <h6 class="mb-1 text-uppercase">Edit Product Variant</h6>

                <p class="text-muted mb-0">
                    Update {{ $variant->name }} for {{ $product->name }}.
                </p>
            </div>

            <div class="d-flex align-items-center gap-2 mt-2 mt-sm-0">
                <span class="badge {{ $variant->status ? 'bg-success' : 'bg-secondary' }}">
                    {{ $variant->status ? 'Active' : 'Inactive' }}
                </span>

                <a href="{{ route('admin.products.variants.index', $product) }}"
                    class="btn btn-light border">
                    <i class="bx bx-arrow-back me-1"></i>
                    Back to Variants
                </a>
            </div>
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

        {{-- Variant Form --}}
        <form
            action="{{ route('admin.products.variants.update', [$product, $variant]) }}"
            method="POST">

            @csrf
            @method('PUT')

            @include('admin.products.variants._form', [
            'product' => $product,
            'variant' => $variant,
            'attributes' => $attributes,
            'selectedAttributeValues' => $selectedAttributeValues,
            ])

        </form>

    </div>
</div>
@endsection