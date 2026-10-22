@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Categories</h4>
                <p class="text-muted mb-0">
                    Manage your store categories and organize products.
                </p>
            </div>

            <a href="{{ route('admin.categories.create') }}"
                class="btn btn-primary">
                <i class="bx bx-plus me-1"></i>
                Add Category
            </a>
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
            {{ session('error') }}
            <button type="button" class="btn-close"
                data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Please check the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Category Table --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="mb-1">All Categories</h5>
                    <small class="text-muted">
                        Total categories: {{ $categories->total() }}
                    </small>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th style="width: 70px;">Image</th>
                                <th>Category</th>
                                <th>Parent Category</th>
                                <th class="text-center">Products</th>
                                <th class="text-center">Sort Order</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($categories as $category)
                            <tr>
                                <td>
                                    @if ($category->image)
                                    <img
                                        src="{{ asset('storage/' . ltrim($category->image, '/')) }}"
                                        alt="{{ $category->name }}"
                                        width="48"
                                        height="48"
                                        class="rounded border"
                                        style="object-fit: cover;"
                                        loading="lazy">
                                    @else
                                    <div class="rounded border d-flex align-items-center justify-content-center bg-light text-secondary"
                                        style="width: 48px; height: 48px;">
                                        <i class="bx bx-category fs-4"></i>
                                    </div>
                                    @endif
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $category->name }}
                                    </div>
                                    <small class="text-muted">
                                        {{ $category->slug }}
                                    </small>
                                </td>

                                <td>
                                    {{ $category->parent?->name ?? '—' }}
                                </td>

                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        {{ $category->products_count }}
                                    </span>
                                </td>

                                <td class="text-center">
                                    {{ $category->sort_order }}
                                </td>

                                <td class="text-center">
                                    @if ($category->status)
                                    <span class="badge bg-success">Active</span>
                                    @else
                                    <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>

                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a
                                            href="{{ route('admin.categories.edit', $category) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Edit category"
                                            aria-label="Edit {{ $category->name }}">
                                            <i class="bx bx-edit-alt"></i>
                                        </a>

                                        <form
                                            action="{{ route('admin.categories.destroy', $category) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this category?');">
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete category"
                                                aria-label="Delete {{ $category->name }}">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="bx bx-category fs-1 text-muted"></i>
                                    <h6 class="mt-2 mb-1">No categories found</h6>
                                    <p class="text-muted mb-3">
                                        Create your first category to organize store products.
                                    </p>
                                    <a href="{{ route('admin.categories.create') }}"
                                        class="btn btn-primary btn-sm">
                                        <i class="bx bx-plus me-1"></i>
                                        Add Category
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{-- Pagination --}}
                <div class="mt-3">
                    {{ $categories->links() }}
                </div>
            </div>
        </div>

    </div>
</div>
@endsection