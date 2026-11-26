@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Edit Inventory Location</h4>
                <p class="text-muted mb-0">
                    Update location information and settings.
                </p>
            </div>

            <a href="{{ route('admin.inventory-locations.index') }}"
                class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i>
                Back to Locations
            </a>
        </div>

        {{-- Validation Errors --}}
        @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Edit Form --}}
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    Update: {{ $inventoryLocation->name }}
                </h5>
            </div>

            <div class="card-body">
                <form action="{{ route('admin.inventory-locations.update', $inventoryLocation) }}"
                    method="POST">

                    @csrf
                    @method('PUT')

                    @include('admin.inventory-locations._form')

                </form>
            </div>
        </div>

    </div>
</div>
@endsection