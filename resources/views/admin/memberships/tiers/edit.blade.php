@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Breadcrumb --}}
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Membership</div>

            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.dashboard') }}">
                                <i class="bx bx-home-alt"></i>
                            </a>
                        </li>

                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.membership-tiers.index') }}">
                                Membership Tiers
                            </a>
                        </li>

                        <li class="breadcrumb-item active" aria-current="page">
                            Edit
                        </li>
                    </ol>
                </nav>
            </div>
        </div>

        {{-- Page Header --}}
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div>
                <h4 class="mb-1">Edit Membership Tier</h4>
                <p class="mb-0 text-secondary">
                    Update membership tier information, benefits and upgrade criteria.
                </p>
            </div>
        </div>

        {{-- Validation Errors --}}
        @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <h6 class="mb-2">
                <i class="bx bx-error-circle me-1"></i>
                Please correct the following errors:
            </h6>

            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>

            <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>
        </div>
        @endif

        @include('admin.memberships.tiers._form', [
        'tier' => $tier,
        'formAction' => route('admin.membership-tiers.update', $tier),
        'formMethod' => 'PUT',
        'submitLabel' => 'Update Membership Tier',
        ])

    </div>
</div>
@endsection