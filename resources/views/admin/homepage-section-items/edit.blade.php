@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Homepage CMS</div>

            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.dashboard') }}">
                                <i class="bx bx-home-alt"></i>
                            </a>
                        </li>

                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.homepage-section-items.index') }}">
                                Homepage Section Items
                            </a>
                        </li>

                        <li class="breadcrumb-item active">Edit Item</li>
                    </ol>
                </nav>
            </div>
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
                <h5 class="mb-0">Edit Homepage Section Item</h5>

                <small class="text-secondary">
                    Update item #{{ $item->id }}
                </small>
            </div>

            <div class="card-body">
                <form
                    action="{{ route('admin.homepage-section-items.update', $item) }}"
                    method="POST">
                    @csrf
                    @method('PUT')

                    @include('admin.homepage-section-items._form', [
                    'item' => $item,
                    'sections' => $sections,
                    'targets' => $targets,
                    'submitLabel' => 'Save Changes',
                    ])
                </form>
            </div>
        </div>

    </div>
</div>
@endsection