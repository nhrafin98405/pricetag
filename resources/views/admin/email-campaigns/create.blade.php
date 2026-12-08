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
                            <a href="{{ route('admin.email-campaigns.index') }}">
                                Email Campaigns
                            </a>
                        </li>
                        <li class="breadcrumb-item active">Create</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="mb-4">
            <h5 class="mb-1">
                <i class="bx bx-envelope text-primary me-1"></i>
                Create Email Campaign
            </h5>
            <p class="text-muted mb-0">
                Configure your campaign content, audience and schedule.
            </p>
        </div>

        <div class="card">
            <div class="card-header bg-transparent py-3">
                <h6 class="mb-0">Campaign Configuration</h6>
            </div>

            <div class="card-body">
                @include('admin.email-campaigns._form')
            </div>
        </div>

    </div>
</div>

@endsection