@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
            <div>
                <h4 class="mb-1">{{ $attribute->name }} Values</h4>
                <p class="mb-0 text-secondary">
                    Manage values for this product attribute.
                </p>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('admin.attributes.index') }}"
                    class="btn btn-outline-secondary">
                    <i class="bx bx-arrow-back"></i> Back
                </a>

                <a href="{{ route('admin.attributes.values.create', $attribute) }}"
                    class="btn btn-primary">
                    <i class="bx bx-plus"></i> Add Value
                </a>
            </div>
        </div>

        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        <div class="card radius-10 mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-1">Attribute Information</h5>
                    <small class="text-secondary">
                        Attribute: {{ $attribute->name }}
                    </small>
                </div>

                <span class="badge bg-light-primary text-primary">
                    {{ config('attributes.types.' . $attribute->type . '.label', ucfirst($attribute->type)) }}
                </span>
            </div>

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <small class="text-secondary d-block">Attribute Name</small>
                        <strong>{{ $attribute->name }}</strong>
                    </div>

                    <div class="col-md-4">
                        <small class="text-secondary d-block">Attribute Slug</small>
                        <strong>{{ $attribute->slug }}</strong>
                    </div>

                    <div class="col-md-4">
                        <small class="text-secondary d-block">Total Values</small>
                        <strong>{{ $values->total() }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="card radius-10">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Attribute Values</h5>
                <span class="badge bg-light-primary text-primary">
                    {{ $values->total() }} Values
                </span>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Value</th>
                                <th>Slug</th>
                                @if($attribute->type === 'color')
                                <th>Color</th>
                                @endif
                                <th>Variants</th>
                                <th>Sort Order</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($values as $value)
                            <tr>
                                <td>
                                    <strong>{{ $value->value }}</strong>
                                </td>

                                <td>
                                    <small class="text-secondary">
                                        {{ $value->slug }}
                                    </small>
                                </td>

                                @if($attribute->type === 'color')
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span
                                            style="display:inline-block;width:24px;height:24px;border:1px solid #dee2e6;border-radius:5px;background:{{ $value->color_code ?? '#ffffff' }};">
                                        </span>
                                        <small>{{ $value->color_code }}</small>
                                    </div>
                                </td>
                                @endif

                                <td>
                                    <span class="badge bg-light-info text-info">
                                        {{ $value->product_variants_count }}
                                    </span>
                                </td>

                                <td>{{ $value->sort_order }}</td>

                                <td>
                                    @if($value->status)
                                    <span class="badge bg-light-success text-success">
                                        Active
                                    </span>
                                    @else
                                    <span class="badge bg-light-secondary text-secondary">
                                        Inactive
                                    </span>
                                    @endif
                                </td>

                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="{{ route('admin.attributes.values.edit', [$attribute, $value]) }}"
                                            class="btn btn-sm btn-outline-primary">
                                            <i class="bx bx-edit"></i>
                                        </a>

                                        <form action="{{ route('admin.attributes.values.destroy', [$attribute, $value]) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this value?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                class="btn btn-sm btn-outline-danger">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ $attribute->type === 'color' ? 7 : 6 }}"
                                    class="text-center py-5">
                                    <i class="bx bx-list-ul fs-1 text-secondary"></i>
                                    <h6 class="mt-2">No Values Found</h6>
                                    <p class="text-secondary mb-3">
                                        Add your first value for {{ $attribute->name }}.
                                    </p>

                                    <a href="{{ route('admin.attributes.values.create', $attribute) }}"
                                        class="btn btn-primary btn-sm">
                                        <i class="bx bx-plus"></i> Add First Value
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $values->links() }}
                </div>
            </div>
        </div>

    </div>
</div>
@endsection