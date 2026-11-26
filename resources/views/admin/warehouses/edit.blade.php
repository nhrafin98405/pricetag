@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Edit Warehouse</h4>
                <p class="text-muted mb-0">
                    Update information for "{{ $warehouse->name }}".
                </p>
            </div>

            <a href="{{ route('admin.warehouses.index') }}"
                class="btn btn-light border">
                <i class="bx bx-arrow-back me-1"></i>
                Back to Warehouses
            </a>
        </div>

        {{-- Validation Errors --}}
        @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please fix the following errors:</strong>

            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Warehouse Information</h5>
            </div>

            <div class="card-body">

                <form
                    action="{{ route('admin.warehouses.update', $warehouse) }}"
                    method="POST">

                    @csrf
                    @method('PUT')

                    @include('admin.warehouses._form')

                </form>

            </div>
        </div>

    </div>
</div>
@endsection