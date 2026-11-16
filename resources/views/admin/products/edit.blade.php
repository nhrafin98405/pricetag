@extends('layouts.admin.app')

@section('title', 'Edit Product')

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
                            <a href="{{ route('admin.products.index') }}">
                                Product List
                            </a>
                        </li>

                        <li class="breadcrumb-item active" aria-current="page">
                            Edit Product
                        </li>
                    </ol>
                </nav>
            </div>

            <div class="ms-auto">
                <a href="{{ route('admin.products.index') }}"
                    class="btn btn-light border">
                    <i class="bx bx-arrow-back me-1"></i>
                    Back to Products
                </a>
            </div>
        </div>

        {{-- Page Heading --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
            <div>
                <h6 class="mb-1 text-uppercase">Edit Product</h6>

                <p class="text-muted mb-0">
                    Update product information, pricing, images and settings.
                </p>
            </div>

            <div class="mt-2 mt-sm-0">
                <span class="badge {{ $product->status ? 'bg-success' : 'bg-secondary' }}">
                    {{ $product->status ? 'Active' : 'Inactive' }}
                </span>

                @if ($product->featured)
                <span class="badge bg-warning text-dark">
                    Featured
                </span>
                @endif
            </div>
        </div>

        {{-- Validation Errors --}}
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

            <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close"></button>
        </div>
        @endif

        {{-- Success Message --}}
        @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bx bx-check-circle me-1"></i>
            {{ session('success') }}

            <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close"></button>
        </div>
        @endif

        {{-- Product Form --}}
        <form
            action="{{ route('admin.products.update', $product) }}"
            method="POST"
            enctype="multipart/form-data">

            @csrf
            @method('PUT')

            @include('admin.products._form', [
            'product' => $product,
            'categories' => $categories,
            'collections' => $collections,
            ])

        </form>

    </div>
</div>
@endsection