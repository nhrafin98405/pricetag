@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Attributes</h4>
                <p class="text-muted mb-0">
                    Manage product attributes such as Size, Color and Material.
                </p>
            </div>

            <a href="{{ route('admin.attributes.create') }}"
                class="btn btn-primary">
                <i class="bx bx-plus me-1"></i>
                Add Attribute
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

        {{-- Attribute Table --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="mb-1">All Attributes</h5>
                    <small class="text-muted">
                        Total attributes: {{ $attributes->total() }}
                    </small>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Attribute</th>
                                <th>Type</th>
                                <th class="text-center">Values</th>
                                <th class="text-center">Sort Order</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($attributes as $attribute)
                            <tr>
                                <td>
                                    <div class="fw-semibold">
                                        {{ $attribute->name }}
                                    </div>

                                    <small class="text-muted">
                                        {{ $attribute->slug }}
                                    </small>
                                </td>

                                <td>
                                    <span class="badge bg-light text-dark border">
                                        {{ config(
                                                'attributes.types.' . $attribute->type . '.label',
                                                ucfirst(str_replace('_', ' ', $attribute->type))
                                            ) }}
                                    </span>

                                    @if (
                                    config(
                                    'attributes.types.' . $attribute->type . '.variant_compatible',
                                    false
                                    )
                                    )
                                    <small class="d-block text-success mt-1">
                                        Variant compatible
                                    </small>
                                    @else
                                    <small class="d-block text-muted mt-1">
                                        Specification
                                    </small>
                                    @endif
                                </td>

                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        {{ $attribute->values_count }}
                                    </span>
                                </td>

                                <td class="text-center">
                                    {{ $attribute->sort_order }}
                                </td>

                                <td class="text-center">
                                    @if ($attribute->status)
                                    <span class="badge bg-success">Active</span>
                                    @else
                                    <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>

                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">

                                        
                                        <a href="{{ route('admin.attributes.values.index', $attribute) }}"
                                            class="btn btn-sm btn-outline-success"
                                            title="Manage attribute values"
                                            aria-label="Manage values for {{ $attribute->name }}">
                                            <i class="bx bx-list-ul"></i>
                                        </a>

                                        
                                        <a href="{{ route('admin.attributes.edit', $attribute) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Edit attribute"
                                            aria-label="Edit {{ $attribute->name }}">
                                            <i class="bx bx-edit-alt"></i>
                                        </a>

                                        <form
                                            action="{{ route('admin.attributes.destroy', $attribute) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this attribute?');">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete attribute"
                                                aria-label="Delete {{ $attribute->name }}">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="bx bx-slider-alt fs-1 text-muted"></i>

                                    <h6 class="mt-2 mb-1">No attributes found</h6>

                                    <p class="text-muted mb-3">
                                        Create your first attribute to organize product variations.
                                    </p>

                                    <a href="{{ route('admin.attributes.create') }}"
                                        class="btn btn-primary btn-sm">
                                        <i class="bx bx-plus me-1"></i>
                                        Add Attribute
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div class="mt-3">
                    {{ $attributes->links() }}
                </div>
            </div>
        </div>

    </div>
</div>
@endsection