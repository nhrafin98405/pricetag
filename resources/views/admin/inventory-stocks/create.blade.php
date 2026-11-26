@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Add Opening Stock</h4>
                <p class="text-muted mb-0">
                    Record the initial quantity of a product in a warehouse location.
                </p>
            </div>

            <a href="{{ route('admin.inventory-stocks.index') }}"
                class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i>
                Back to Stock List
            </a>
        </div>

        {{-- Validation Errors --}}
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

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Opening Stock Information</h5>
            </div>

            <div class="card-body">

                <div class="alert alert-info">
                    <i class="bx bx-info-circle me-1"></i>
                    Opening stock creates the initial inventory record.
                    Once saved, quantity changes must be recorded through Stock Adjustment or other inventory operations.
                </div>

                <form action="{{ route('admin.inventory-stocks.store') }}"
                    method="POST">

                    @csrf

                    @include('admin.inventory-stocks._form')

                </form>

            </div>
        </div>

    </div>
</div>
@endsection