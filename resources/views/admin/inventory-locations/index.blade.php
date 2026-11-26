@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Inventory Locations</h4>
                <p class="text-muted mb-0">
                    Manage storage locations inside your warehouses.
                </p>
            </div>

            <a href="{{ route('admin.inventory-locations.create') }}"
                class="btn btn-primary">
                <i class="bx bx-plus me-1"></i>
                Add Location
            </a>
        </div>

        {{-- Success Message --}}
        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        {{-- Error Messages --}}
        @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        {{-- Location Table --}}
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Location List</h5>
            </div>

            <div class="card-body">

                <div class="table-responsive">
                    <table class="table align-middle table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Location</th>
                                <th>Warehouse</th>
                                <th>Code</th>
                                <th>Type</th>
                                <th>Storage Details</th>
                                <th>Stock Records</th>
                                <th>Movements</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($locations as $location)
                            <tr>
                                <td>
                                    {{ $locations->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $location->name }}
                                    </div>

                                    @if($location->is_default)
                                    <span class="badge bg-success">
                                        Default Location
                                    </span>
                                    @endif
                                </td>

                                <td>
                                    {{ $location->warehouse->name ?? 'N/A' }}
                                </td>

                                <td>
                                    <span class="badge bg-light text-dark border">
                                        {{ $location->code }}
                                    </span>
                                </td>

                                <td>
                                    {{ ucwords(str_replace('_', ' ', $location->type)) }}
                                </td>

                                <td>
                                    <small class="text-muted">
                                        @if($location->aisle)
                                        Aisle: {{ $location->aisle }}<br>
                                        @endif

                                        @if($location->rack)
                                        Rack: {{ $location->rack }}<br>
                                        @endif

                                        @if($location->shelf)
                                        Shelf: {{ $location->shelf }}<br>
                                        @endif

                                        @if($location->bin)
                                        Bin: {{ $location->bin }}<br>
                                        @endif

                                        @if(
                                        ! $location->aisle &&
                                        ! $location->rack &&
                                        ! $location->shelf &&
                                        ! $location->bin
                                        )
                                        —
                                        @endif
                                    </small>
                                </td>

                                <td>
                                    {{ $location->stocks_count }}
                                </td>

                                <td>
                                    {{ $location->movements_count }}
                                </td>

                                <td>
                                    @if($location->status)
                                    <span class="badge bg-success">Active</span>
                                    @else
                                    <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>

                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('admin.inventory-locations.edit', $location) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Edit Location">
                                            <i class="bx bx-edit"></i>
                                        </a>

                                        <form action="{{ route('admin.inventory-locations.destroy', $location) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this location?');">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete Location">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            @empty
                            <tr>
                                <td colspan="10" class="text-center py-5">
                                    <div class="mb-2">
                                        <i class="bx bx-map-pin fs-1 text-muted"></i>
                                    </div>

                                    <h6 class="mb-1">No Inventory Locations Found</h6>

                                    <p class="text-muted mb-3">
                                        Create your first storage location to organize warehouse inventory.
                                    </p>

                                    <a href="{{ route('admin.inventory-locations.create') }}"
                                        class="btn btn-primary btn-sm">
                                        <i class="bx bx-plus me-1"></i>
                                        Create Location
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div class="mt-3">
                    {{ $locations->links() }}
                </div>

            </div>
        </div>

    </div>
</div>
@endsection