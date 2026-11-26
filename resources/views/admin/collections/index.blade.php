@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Collections</h4>
                <p class="text-muted mb-0">
                    Manage product collections and organize curated products.
                </p>
            </div>

            <a href="{{ route('admin.collections.create') }}"
                class="btn btn-primary">
                <i class="bx bx-plus me-1"></i>
                Add Collection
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

        {{-- Collection Table --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="mb-1">All Collections</h5>
                    <small class="text-muted">
                        Total collections: {{ $collections->total() }}
                    </small>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th style="width: 70px;">Image</th>
                                <th>Collection</th>
                                <th class="text-center">Products</th>
                                <th class="text-center">Sort Order</th>
                                <th class="text-center">Schedule</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($collections as $collection)
                            <tr>
                                <td>
                                    @if ($collection->image)
                                    <img
                                        src="{{ asset('storage/' . ltrim($collection->image, '/')) }}"
                                        alt="{{ $collection->name }}"
                                        width="48"
                                        height="48"
                                        class="rounded border"
                                        style="object-fit: cover;"
                                        loading="lazy">
                                    @else
                                    <div class="rounded border d-flex align-items-center justify-content-center bg-light text-secondary"
                                        style="width: 48px; height: 48px;">
                                        <i class="bx bx-collection fs-4"></i>
                                    </div>
                                    @endif
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $collection->name }}
                                    </div>
                                    <small class="text-muted">
                                        {{ $collection->slug }}
                                    </small>
                                </td>

                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        {{ $collection->products_count }}
                                    </span>
                                </td>

                                <td class="text-center">
                                    {{ $collection->sort_order }}
                                </td>

                                <td class="text-center">
                                    @if ($collection->starts_at || $collection->ends_at)
                                    <small class="d-block">
                                        {{ $collection->starts_at?->format('d M Y') ?? 'No start' }}
                                    </small>
                                    <small class="text-muted">
                                        {{ $collection->ends_at?->format('d M Y') ?? 'No end' }}
                                    </small>
                                    @else
                                    <span class="text-muted">No schedule</span>
                                    @endif
                                </td>

                                <td class="text-center">
                                    @if ($collection->status)
                                    <span class="badge bg-success">Active</span>
                                    @else
                                    <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>

                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a
                                            href="{{ route('admin.collections.edit', $collection) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Edit collection"
                                            aria-label="Edit {{ $collection->name }}">
                                            <i class="bx bx-edit-alt"></i>
                                        </a>

                                        <form
                                            action="{{ route('admin.collections.destroy', $collection) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this collection?');">
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete collection"
                                                aria-label="Delete {{ $collection->name }}">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="bx bx-collection fs-1 text-muted"></i>
                                    <h6 class="mt-2 mb-1">No collections found</h6>
                                    <p class="text-muted mb-3">
                                        Create your first collection to organize curated products.
                                    </p>
                                    <a href="{{ route('admin.collections.create') }}"
                                        class="btn btn-primary btn-sm">
                                        <i class="bx bx-plus me-1"></i>
                                        Add Collection
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div class="mt-3">
                    {{ $collections->links() }}
                </div>
            </div>
        </div>

    </div>
</div>
@endsection