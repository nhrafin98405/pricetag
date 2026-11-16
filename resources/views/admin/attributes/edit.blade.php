@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="mb-4">
            <h4 class="mb-1">Edit Attribute</h4>
            <p class="text-muted mb-0">
                Update attribute information and settings.
            </p>
        </div>

        {{-- Validation Errors --}}
        @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please check the following:</strong>

            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="card radius-10">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bx bx-edit-alt me-1"></i>
                    Update Attribute
                </h5>
            </div>

            <div class="card-body">
                <form action="{{ route('admin.attributes.update', $attribute) }}"
                    method="POST">

                    @method('PUT')

                    @include('admin.attributes._form')

                </form>
            </div>
        </div>

    </div>
</div>
@endsection