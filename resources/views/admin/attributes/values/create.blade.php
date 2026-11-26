@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="mb-1">Add Attribute Value</h4>
                <p class="mb-0 text-secondary">
                    Add a new value to {{ $attribute->name }}.
                </p>
            </div>

            <a href="{{ route('admin.attributes.values.index', $attribute) }}"
                class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back"></i> Back
            </a>
        </div>

        <div class="card radius-10">
            <div class="card-header">
                <h5 class="mb-0">Value Information</h5>
            </div>

            <div class="card-body">
                <form action="{{ route('admin.attributes.values.store', $attribute) }}"
                    method="POST">

                    @include('admin.attributes.values._form')

                </form>
            </div>
        </div>

    </div>
</div>
@endsection