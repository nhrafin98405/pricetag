@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h4 class="mb-1">Edit Homepage Banner</h4>
                <p class="text-secondary mb-0">
                    Update banner: {{ $banner->name }}
                </p>
            </div>

            <a href="{{ route('admin.homepage-banners.index') }}"
                class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i> Back to Banners
            </a>
        </div>

        @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please correct the following errors:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Banner Information</h5>
            </div>

            <div class="card-body">
                <form action="{{ route('admin.homepage-banners.update', $banner) }}"
                    method="POST"
                    enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    @include('admin.homepage-banners._form', [
                    'banner' => $banner,
                    'submitLabel' => 'Save Changes'
                    ])
                </form>
            </div>
        </div>
    </div>
</div>
@endsection