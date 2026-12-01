@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Marketing</div>
            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.dashboard') }}">
                                <i class="bx bx-home-alt"></i>
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.coupons.index') }}">
                                Coupons & Discounts
                            </a>
                        </li>
                        <li class="breadcrumb-item active">Create</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h6 class="mb-0 text-uppercase">Create Coupon / Discount</h6>
                <small class="text-muted">
                    Configure a coupon code or automatic discount rule.
                </small>
            </div>

            <a href="{{ route('admin.coupons.index') }}" class="btn btn-light">
                <i class="bx bx-arrow-back me-1"></i> Back
            </a>
        </div>

        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Rule Information</h6>
            </div>

            <div class="card-body">
                @include('admin.coupons._form')
            </div>
        </div>

    </div>
</div>
@endsection