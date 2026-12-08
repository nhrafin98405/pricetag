@extends('layouts.admin.app')

@section('content')

<div class="page-wrapper email-campaign-page">
    <div class="page-content">

        {{-- Breadcrumb --}}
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
                        <li class="breadcrumb-item active" aria-current="page">
                            Email Campaigns
                        </li>
                    </ol>
                </nav>
            </div>
        </div>

        {{-- Page Header --}}
        <div class="mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="text-primary fs-4">
                            <i class="bx bx-envelope"></i>
                        </span>
                        <h5 class="mb-0">Email Campaigns</h5>
                    </div>

                    <p class="text-muted mb-0">
                        Create and manage promotional emails and website update campaigns.
                    </p>
                </div>

                @can('email-campaigns.create')
                <a href="{{ route('admin.email-campaigns.create') }}"
                    class="btn btn-primary px-3">
                    <i class="bx bx-plus me-1"></i>
                    Create Campaign
                </a>
                @endcan
            </div>
        </div>

        {{-- Flash Messages --}}
        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bx bx-check-circle me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bx bx-error-circle me-1"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        {{-- Summary Cards --}}
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 mb-4">

            <div class="col">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-0 text-white">Total Campaigns</p>
                                <h4 class="my-1 text-white">
                                    {{ $statistics['total'] }}
                                </h4>
                                <p class="mb-0 font-13 text-white">
                                    All email campaigns
                                </p>
                            </div>
                            <div class="widgets-icons bg-light-transparent text-white ms-auto">
                                <i class="bx bx-envelope"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-0 text-white">Drafts</p>
                                <h4 class="my-1 text-white">
                                    {{ $statistics['draft'] }}
                                </h4>
                                <p class="mb-0 font-13 text-white">
                                    Not yet dispatched
                                </p>
                            </div>
                            <div class="widgets-icons bg-light-transparent text-white ms-auto">
                                <i class="bx bx-edit"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-0 text-white">Scheduled</p>
                                <h4 class="my-1 text-white">
                                    {{ $statistics['scheduled'] }}
                                </h4>
                                <p class="mb-0 font-13 text-white">
                                    Waiting for dispatch
                                </p>
                            </div>
                            <div class="widgets-icons bg-light-transparent text-white ms-auto">
                                <i class="bx bx-calendar"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-0 text-white">Sent Campaigns</p>
                                <h4 class="my-1 text-white">
                                    {{ $statistics['sent'] }}
                                </h4>
                                <p class="mb-0 font-13 text-white">
                                    Successfully completed
                                </p>
                            </div>
                            <div class="widgets-icons bg-light-transparent text-white ms-auto">
                                <i class="bx bx-check-double"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- Campaign List Card --}}
        <div class="card">

            <div class="card-header bg-transparent py-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <h6 class="mb-1">Campaign Records</h6>
                        <small class="text-muted">
                            View campaign details and delivery progress
                        </small>
                    </div>

                    <span class="badge bg-light text-dark border p-2">
                        <i class="bx bx-layer text-primary me-1"></i>
                        Total Results:
                        <strong>{{ $campaigns->total() }}</strong>
                    </span>
                </div>
            </div>

            <div class="card-body">

                {{-- Search & Filters --}}
                <form method="GET"
                    action="{{ route('admin.email-campaigns.index') }}"
                    class="mb-4">

                    <div class="row g-3">

                        <div class="col-xl-5 col-md-6">
                            <label class="form-label fw-semibold">
                                Search Campaigns
                            </label>

                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bx bx-search"></i>
                                </span>

                                <input type="text"
                                    name="search"
                                    class="form-control"
                                    placeholder="Search by campaign name or subject..."
                                    value="{{ request('search') }}">
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <label class="form-label fw-semibold">
                                Campaign Type
                            </label>

                            <select name="type" class="form-select">
                                <option value="">All Types</option>

                                <option value="website_update"
                                    @selected(request('type')==='website_update' )>
                                    Website Update
                                </option>

                                <option value="offer"
                                    @selected(request('type')==='offer' )>
                                    Offer / Promotion
                                </option>
                            </select>
                        </div>

                        <div class="col-xl-2 col-md-6">
                            <label class="form-label fw-semibold">
                                Status
                            </label>

                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>

                                @foreach([
                                'draft',
                                'scheduled',
                                'queued',
                                'processing',
                                'sent',
                                'partially_failed',
                                'failed',
                                'cancelled'
                                ] as $status)
                                <option value="{{ $status }}"
                                    @selected(request('status')===$status)>
                                    {{ ucwords(str_replace('_', ' ', $status)) }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-xl-2 col-md-6">
                            <label class="form-label d-none d-xl-block">
                                &nbsp;
                            </label>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-grow-1">
                                    <i class="bx bx-filter-alt me-1"></i>
                                    Filter
                                </button>

                                <a href="{{ route('admin.email-campaigns.index') }}"
                                    class="btn btn-light border"
                                    title="Reset Filters">
                                    <i class="bx bx-refresh fs-5"></i>
                                </a>
                            </div>
                        </div>

                    </div>
                </form>

                {{-- Campaign Table --}}
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th width="55">#</th>
                                <th>Campaign</th>
                                <th>Type</th>
                                <th>Audience</th>
                                <th>Recipients</th>
                                <th>Delivery</th>
                                <th>Status</th>
                                <th>Schedule</th>
                                <th class="text-center" width="190">Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($campaigns as $campaign)

                            <tr>
                                <td>
                                    {{ $campaigns->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $campaign->name }}
                                    </div>
                                    <small class="text-muted">
                                        {{ \Illuminate\Support\Str::limit($campaign->subject, 55) }}
                                    </small>
                                </td>

                                <td>
                                    @if($campaign->type === 'website_update')
                                    <span class="badge bg-info text-dark">
                                        Website Update
                                    </span>
                                    @else
                                    <span class="badge bg-primary">
                                        Offer
                                    </span>
                                    @endif
                                </td>

                                <td>
                                    @if($campaign->target_type === 'tier')
                                    <span class="badge bg-light text-dark border">
                                        {{ $campaign->membershipTier?->name ?? 'Tier unavailable' }}
                                    </span>
                                    @else
                                    <span class="text-muted">All eligible members</span>
                                    @endif
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ number_format($campaign->recipients_count) }}
                                    </div>
                                    <small class="text-muted">Audience records</small>
                                </td>

                                <td>
                                    <div class="small">
                                        <span class="text-success">
                                            <i class="bx bx-check"></i>
                                            {{ number_format($campaign->sent_count) }}
                                        </span>
                                        <span class="text-muted mx-1">/</span>
                                        <span class="text-danger">
                                            <i class="bx bx-x"></i>
                                            {{ number_format($campaign->failed_count) }}
                                        </span>
                                    </div>
                                    <small class="text-muted">Sent / Failed</small>
                                </td>

                                <td>
                                    @php
                                    $statusClasses = [
                                    'draft' => 'bg-secondary',
                                    'scheduled' => 'bg-info text-dark',
                                    'queued' => 'bg-primary',
                                    'processing' => 'bg-warning text-dark',
                                    'sent' => 'bg-success',
                                    'partially_failed' => 'bg-warning text-dark',
                                    'failed' => 'bg-danger',
                                    'cancelled' => 'bg-dark',
                                    ];
                                    @endphp

                                    <span class="badge {{ $statusClasses[$campaign->status] ?? 'bg-secondary' }}">
                                        {{ ucwords(str_replace('_', ' ', $campaign->status)) }}
                                    </span>
                                </td>

                                <td>
                                    @if($campaign->scheduled_at)
                                    <div class="small fw-semibold">
                                        {{ $campaign->scheduled_at->format('d M Y') }}
                                    </div>
                                    <small class="text-muted">
                                        {{ $campaign->scheduled_at->format('h:i A') }}
                                    </small>
                                    @else
                                    <span class="text-muted">Not scheduled</span>
                                    @endif
                                </td>

                                <td>
                                    <div class="d-flex align-items-center justify-content-center gap-1 flex-wrap">

                                        @can('email-campaigns.view')
                                        <a href="{{ route('admin.email-campaigns.recipients', $campaign) }}"
                                            class="btn btn-sm btn-outline-info"
                                            title="Recipients">
                                            <i class="bx bx-group"></i>
                                        </a>
                                        @endcan

                                        @if(in_array($campaign->status, ['draft', 'scheduled'], true))
                                        @can('email-campaigns.edit')
                                        <a href="{{ route('admin.email-campaigns.edit', $campaign) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Edit">
                                            <i class="bx bx-edit"></i>
                                        </a>
                                        @endcan
                                        @endif

                                        @if(in_array($campaign->status, ['draft', 'scheduled'], true))
                                        @can('email-campaigns.manage')
                                        <form action="{{ route('admin.email-campaigns.send-now', $campaign) }}"
                                            method="POST"
                                            onsubmit="return confirm('Send this campaign to the eligible audience now?');">
                                            @csrf
                                            <button type="submit"
                                                class="btn btn-sm btn-outline-success"
                                                title="Send Now">
                                                <i class="bx bx-send"></i>
                                            </button>
                                        </form>
                                        @endcan
                                        @endif

                                        @if(in_array($campaign->status, ['draft', 'scheduled', 'queued', 'processing'], true))
                                        @can('email-campaigns.manage')
                                        <form action="{{ route('admin.email-campaigns.cancel', $campaign) }}"
                                            method="POST"
                                            onsubmit="return confirm('Cancel this campaign? Pending emails will be skipped.');">
                                            @csrf
                                            <button type="submit"
                                                class="btn btn-sm btn-outline-warning"
                                                title="Cancel">
                                                <i class="bx bx-x-circle"></i>
                                            </button>
                                        </form>
                                        @endcan
                                        @endif

                                        @if($campaign->status === 'draft' && $campaign->recipients_count == 0)
                                        @can('email-campaigns.delete')
                                        <form action="{{ route('admin.email-campaigns.destroy', $campaign) }}"
                                            method="POST"
                                            onsubmit="return confirm('Permanently delete this draft campaign?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                        @endcan
                                        @endif

                                    </div>
                                </td>
                            </tr>

                            @empty

                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <i class="bx bx-envelope fs-1 text-muted"></i>

                                    <h6 class="mt-3 mb-1">
                                        No Email Campaigns Found
                                    </h6>

                                    <p class="text-muted mb-3">
                                        Create your first campaign to communicate with opted-in customers.
                                    </p>

                                    @can('email-campaigns.create')
                                    <a href="{{ route('admin.email-campaigns.create') }}"
                                        class="btn btn-primary btn-sm">
                                        <i class="bx bx-plus me-1"></i>
                                        Create First Campaign
                                    </a>
                                    @endcan
                                </td>
                            </tr>

                            @endforelse

                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if($campaigns->hasPages())
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">

                    <small class="text-muted">
                        Showing {{ $campaigns->firstItem() }}
                        to {{ $campaigns->lastItem() }}
                        of {{ $campaigns->total() }} results
                    </small>

                    <div>
                        {{ $campaigns->links() }}
                    </div>

                </div>
                @endif

            </div>
        </div>

    </div>
</div>

@endsection