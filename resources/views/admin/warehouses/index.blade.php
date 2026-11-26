@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Warehouses</h4>
                <p class="text-muted mb-0">
                    Manage your warehouses and inventory storage facilities.
                </p>
            </div>

            <a href="{{ route('admin.warehouses.create') }}"
                class="btn btn-primary">
                <i class="bx bx-plus me-1"></i>
                Add Warehouse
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

        {{-- Validation Errors --}}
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

        {{-- Warehouse Table --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="mb-1">All Warehouses</h5>
                    <small class="text-muted">
                        Total warehouses: {{ $warehouses->total() }}
                    </small>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">

                        <thead>
                            <tr>
                                <th>Warehouse</th>
                                <th>Location</th>
                                <th>Manager & Contact</th>
                                <th class="text-center">Locations</th>
                                <th class="text-center">Stock Records</th>
                                <th class="text-center">Movements</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($warehouses as $warehouse)
                            <tr>

                                {{-- Warehouse Information --}}
                                <td>
                                    <div class="fw-semibold">
                                        {{ $warehouse->name }}

                                        @if ($warehouse->is_default)
                                        <span class="badge bg-primary ms-1">
                                            Default
                                        </span>
                                        @endif
                                    </div>

                                    <small class="text-muted">
                                        Code: {{ $warehouse->code }}
                                    </small>
                                </td>

                                {{-- Address --}}
                                <td>
                                    <div>
                                        {{ $warehouse->city ?: '—' }}
                                        @if ($warehouse->state)
                                        , {{ $warehouse->state }}
                                        @endif
                                    </div>

                                    <small class="text-muted">
                                        {{ $warehouse->country }}
                                    </small>
                                </td>

                                {{-- Manager & Contact --}}
                                <td>
                                    <div class="fw-semibold">
                                        {{ $warehouse->manager_name ?: '—' }}
                                    </div>

                                    @if ($warehouse->phone)
                                    <small class="text-muted d-block">
                                        <i class="bx bx-phone me-1"></i>
                                        {{ $warehouse->phone }}
                                    </small>
                                    @endif

                                    @if ($warehouse->email)
                                    <small class="text-muted d-block">
                                        <i class="bx bx-envelope me-1"></i>
                                        {{ $warehouse->email }}
                                    </small>
                                    @endif
                                </td>

                                {{-- Locations --}}
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        {{ $warehouse->locations_count }}
                                    </span>
                                </td>

                                {{-- Stock Records --}}
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        {{ $warehouse->stocks_count }}
                                    </span>
                                </td>

                                {{-- Movements --}}
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        {{ $warehouse->movements_count }}
                                    </span>
                                </td>

                                {{-- Status --}}
                                <td class="text-center">
                                    @if ($warehouse->status)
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
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">

                                        <a
                                            href="{{ route('admin.warehouses.edit', $warehouse) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Edit warehouse"
                                            aria-label="Edit {{ $warehouse->name }}">
                                            <i class="bx bx-edit-alt"></i>
                                        </a>

                                        <form
                                            action="{{ route('admin.warehouses.destroy', $warehouse) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this warehouse?');">

                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete warehouse"
                                                aria-label="Delete {{ $warehouse->name }}">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>

                                    </div>
                                </td>

                            </tr>

                            @empty

                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="bx bx-buildings fs-1 text-muted"></i>

                                    <h6 class="mt-2 mb-1">
                                        No warehouses found
                                    </h6>

                                    <p class="text-muted mb-3">
                                        Create your first warehouse to manage inventory.
                                    </p>

                                    <a href="{{ route('admin.warehouses.create') }}"
                                        class="btn btn-primary btn-sm">
                                        <i class="bx bx-plus me-1"></i>
                                        Add Warehouse
                                    </a>
                                </td>
                            </tr>

                            @endforelse
                        </tbody>

                    </table>
                </div>

                {{-- Pagination --}}
                <div class="mt-3">
                    {{ $warehouses->links() }}
                </div>

            </div>
        </div>

    </div>
</div>
@endsection