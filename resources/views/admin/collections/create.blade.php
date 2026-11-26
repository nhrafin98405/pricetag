@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Create Collection</h4>
                <p class="text-muted mb-0">
                    Create a collection and assign products to it.
                </p>
            </div>

            <a href="{{ route('admin.collections.index') }}" class="btn btn-light border">
                <i class="bx bx-arrow-back me-1"></i>
                Back to Collections
            </a>
        </div>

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
                <h5 class="mb-0">Collection Information</h5>
            </div>

            <div class="card-body">
                <form
                    action="{{ route('admin.collections.store') }}"
                    method="POST"
                    enctype="multipart/form-data">

                    @include('admin.collections._form')

                </form>
            </div>
        </div>

    </div>
</div>
@endsection