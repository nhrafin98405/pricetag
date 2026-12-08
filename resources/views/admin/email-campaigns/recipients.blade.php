@extends('layouts.admin.app')

@section('content')

<div class="page-wrapper">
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
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.email-campaigns.index') }}">
                                Email Campaigns
                            </a>
                        </li>
                        <li class="breadcrumb-item active">
                            Recipients
                        </li>
                    </ol>
                </nav>
            </div>
        </div>

        {{-- Header --}}
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
            <div>
                <h5 class="mb-1">
                    <i class="bx bx-group text-primary me-1"></i>
                    Campaign Recipients
                </h5>

                <p class="text-muted mb-0">
                    {{ $emailCampaign->name }}
                </p>
            </div>

            <a href="{{ route('admin.email-campaigns.index') }}"
                class="btn btn-light border">
                <i class="bx bx-arrow-back me-1"></i>
                Back to Campaigns
            </a>
        </div>

        {{-- Campaign Summary --}}
        <div class="card mb-4">
            <div class="card-body">
                <div class="row g-3">

                    <div class="col-md-3">
                        <small class="text-muted d-block">Campaign Subject</small>
                        <strong>{{ $emailCampaign->subject }}</strong>
                    </div>

                    <div class="col-md-3">
                        <small class="text-muted d-block">Total Recipients</small>
                        <strong>{{ number_format($emailCampaign->total_recipients) }}</strong>
                    </div>

                    <div class="col-md-2">
                        <small class="text-muted d-block">Sent</small>
                        <strong class="text-success">
                            {{ number_format($emailCampaign->sent_count) }}
                        </strong>
                    </div>

                    <div class="col-md-2">
                        <small class="text-muted d-block">Failed</small>
                        <strong class="text-danger">
                            {{ number_format($emailCampaign->failed_count) }}
                        </strong>
                    </div>

                    <div class="col-md-2">
                        <small class="text-muted d-block">Status</small>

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

                        <span class="badge {{ $statusClasses[$emailCampaign->status] ?? 'bg-secondary' }}">
                            {{ ucwords(str_replace('_', ' ', $emailCampaign->status)) }}
                        </span>
                    </div>

                </div>
            </div>
        </div>

        {{-- Recipient List --}}
        <div class="card">

            <div class="card-header bg-transparent py-3">
                <h6 class="mb-0">Delivery Records</h6>
            </div>

            <div class="card-body">

                {{-- Search & Filter --}}
                <form method="GET"
                    action="{{ route('admin.email-campaigns.recipients', $emailCampaign) }}"
                    class="mb-4">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">
                                Search Recipient
                            </label>

                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bx bx-search"></i>
                                </span>

                                <input type="text"
                                    name="search"
                                    class="form-control"
                                    placeholder="Search name or email..."
                                    value="{{ request('search') }}">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">
                                Delivery Status
                            </label>

                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>

                                @foreach(['pending', 'queued', 'sent', 'failed', 'skipped'] as $status)
                                <option value="{{ $status }}"
                                    @selected(request('status')===$status)>
                                    {{ ucfirst($status) }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label d-none d-md-block">
                                &nbsp;
                            </label>

                            <div class="d-flex gap-2">
                                <button type="submit"
                                    class="btn btn-primary flex-grow-1">
                                    <i class="bx bx-filter-alt me-1"></i>
                                    Filter
                                </button>

                                <a href="{{ route('admin.email-campaigns.recipients', $emailCampaign) }}"
                                    class="btn btn-light border"
                                    title="Reset">
                                    <i class="bx bx-refresh fs-5"></i>
                                </a>
                            </div>
                        </div>

                    </div>
                </form>

                {{-- Table --}}
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th width="55">#</th>
                                <th>Customer</th>
                                <th>Email Address</th>
                                <th>Status</th>
                                <th>Attempts</th>
                                <th>Sent At</th>
                                <th>Last Error</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($recipients as $recipient)

                            <tr>
                                <td>
                                    {{ $recipients->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $recipient->user?->name ?? 'Customer unavailable' }}
                                    </div>
                                </td>

                                <td>
                                    {{ $recipient->email }}
                                </td>

                                <td>
                                    @php
                                    $recipientStatusClasses = [
                                    'pending' => 'bg-secondary',
                                    'queued' => 'bg-primary',
                                    'sent' => 'bg-success',
                                    'failed' => 'bg-danger',
                                    'skipped' => 'bg-warning text-dark',
                                    ];
                                    @endphp

                                    <span class="badge {{ $recipientStatusClasses[$recipient->status] ?? 'bg-secondary' }}">
                                        {{ ucfirst($recipient->status) }}
                                    </span>
                                </td>

                                <td>
                                    {{ $recipient->attempts }}
                                </td>

                                <td>
                                    @if($recipient->sent_at)
                                    <div class="small fw-semibold">
                                        {{ $recipient->sent_at->format('d M Y') }}
                                    </div>
                                    <small class="text-muted">
                                        {{ $recipient->sent_at->format('h:i A') }}
                                    </small>
                                    @else
                                    <span class="text-muted">—</span>
                                    @endif
                                </td>

                                <td>
                                    @if($recipient->last_error)
                                    <span class="text-danger small"
                                        title="{{ $recipient->last_error }}">
                                        {{ \Illuminate\Support\Str::limit($recipient->last_error, 65) }}
                                    </span>
                                    @else
                                    <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>

                            @empty

                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="bx bx-group fs-1 text-muted"></i>

                                    <h6 class="mt-3 mb-1">
                                        No Recipients Found
                                    </h6>

                                    <p class="text-muted mb-0">
                                        No recipient records match your search or filter.
                                    </p>
                                </td>
                            </tr>

                            @endforelse

                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if($recipients->hasPages())
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">

                    <small class="text-muted">
                        Showing {{ $recipients->firstItem() }}
                        to {{ $recipients->lastItem() }}
                        of {{ $recipients->total() }} results
                    </small>

                    <div>
                        {{ $recipients->links() }}
                    </div>

                </div>
                @endif

            </div>
        </div>

    </div>
</div>

@endsection