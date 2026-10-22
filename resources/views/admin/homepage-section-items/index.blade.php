@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Homepage Section Items</h4>
                <p class="text-secondary mb-0">
                    Manage products, categories and collections displayed in homepage sections.
                </p>
            </div>

            <a href="{{ route('admin.homepage-section-items.create') }}"
                class="btn btn-primary">
                <i class="bx bx-plus me-1"></i> Add Section Item
            </a>
        </div>

        {{-- Success Message --}}
        @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}

            <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close"></button>
        </div>
        @endif

        {{-- Validation Errors --}}
        @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please check the following errors:</strong>

            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Items Table --}}
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    All Section Items ({{ $items->total() }})
                </h5>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Target</th>
                                <th>Homepage Section</th>
                                <th>Type</th>
                                <th>Order</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($items as $item)
                            <tr>
                                {{-- Row Number --}}
                                <td>
                                    {{ $items->firstItem() + $loop->index }}
                                </td>

                                {{-- Target Information --}}
                                <td>
                                    <div class="fw-semibold">
                                        {{ $item->resolvedTarget?->name ?? 'Target unavailable' }}
                                    </div>

                                    <small class="text-secondary">
                                        ID: {{ $item->item_id }}
                                    </small>
                                </td>

                                {{-- Section --}}
                                <td>
                                    <div class="fw-semibold">
                                        {{ $item->section?->name ?? 'Section unavailable' }}
                                    </div>

                                    @if ($item->section?->slug)
                                    <small class="text-secondary">
                                        {{ $item->section->slug }}
                                    </small>
                                    @endif
                                </td>

                                {{-- Target Type --}}
                                <td>
                                    @php
                                    $typeLabels = [
                                    'product' => 'Product',
                                    'category' => 'Category',
                                    'collection' => 'Collection',
                                    ];

                                    $typeColors = [
                                    'product' => 'bg-primary',
                                    'category' => 'bg-info text-dark',
                                    'collection' => 'bg-warning text-dark',
                                    ];
                                    @endphp

                                    <span class="badge {{ $typeColors[$item->item_type] ?? 'bg-secondary' }}">
                                        {{ $typeLabels[$item->item_type] ?? ucfirst($item->item_type) }}
                                    </span>
                                </td>

                                {{-- Sort Order --}}
                                <td>
                                    {{ $item->sort_order }}
                                </td>

                                {{-- Status --}}
                                <td>
                                    @if ($item->is_active)
                                    <span class="badge bg-success">
                                        Active
                                    </span>
                                    @else
                                    <span class="badge bg-secondary">
                                        Inactive
                                    </span>
                                    @endif
                                </td>

                                {{-- Actions --}}
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.homepage-section-items.edit', $item) }}"
                                        class="btn btn-sm btn-outline-primary"
                                        title="Edit section item">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>

                                    <form
                                        action="{{ route('admin.homepage-section-items.destroy', $item) }}"
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Delete this homepage section item?');">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                            title="Delete section item">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="bx bx-layer fs-1 text-secondary"></i>

                                    <h6 class="mt-2">
                                        No homepage section items yet
                                    </h6>

                                    <p class="text-secondary mb-3">
                                        Add products, categories or collections
                                        to your homepage sections.
                                    </p>

                                    <a href="{{ route('admin.homepage-section-items.create') }}"
                                        class="btn btn-primary btn-sm">
                                        <i class="bx bx-plus me-1"></i>
                                        Add First Item
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if ($items->hasPages())
                <div class="mt-3">
                    {{ $items->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection