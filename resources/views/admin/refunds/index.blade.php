@extends('layouts.admin.app')

@section('content')

<div class="page-wrapper">
    <div class="page-content">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h4 class="mb-1">Refund Management</h4>
                <p class="text-muted mb-0">
                    Review, approve and manage customer payment refunds.
                </p>
            </div>
        </div>

        {{-- Flash Messages --}}
        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Please check the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        {{-- Summary Cards --}}
        <div class="row g-3 mb-4">

            <div class="col-xl col-md-4 col-sm-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Total Refunds</p>
                        <h3 class="mb-0">
                            {{ number_format($statusCounts['all']) }}
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-xl col-md-4 col-sm-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Pending</p>
                        <h3 class="mb-0 text-warning">
                            {{ number_format($statusCounts['pending']) }}
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-xl col-md-4 col-sm-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Processed</p>
                        <h3 class="mb-0 text-success">
                            {{ number_format($statusCounts['processed']) }}
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-xl col-md-4 col-sm-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Failed</p>
                        <h3 class="mb-0 text-danger">
                            {{ number_format($statusCounts['failed']) }}
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-xl col-md-4 col-sm-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Cancelled</p>
                        <h3 class="mb-0 text-secondary">
                            {{ number_format($statusCounts['cancelled']) }}
                        </h3>
                    </div>
                </div>
            </div>

        </div>

        {{-- Filters --}}
        <div class="card mb-4">
            <div class="card-body">

                <form method="GET" action="{{ route('admin.refunds.index') }}">

                    <div class="row g-3 align-items-end">

                        <div class="col-lg-4 col-md-6">
                            <label class="form-label">Search Refund</label>
                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Refund number, order or transaction..."
                                value="{{ request('search') }}">
                        </div>

                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">Payment Provider</label>
                            <select name="provider" class="form-select">
                                <option value="">All Providers</option>

                                @foreach($providers as $provider)
                                <option
                                    value="{{ $provider }}"
                                    @selected(request('provider')===$provider)>
                                    {{ ucwords(str_replace('_', ' ', $provider)) }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">Refund Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>

                                <option value="pending" @selected(request('status')==='pending' )>
                                    Pending
                                </option>

                                <option value="processed" @selected(request('status')==='processed' )>
                                    Processed
                                </option>

                                <option value="failed" @selected(request('status')==='failed' )>
                                    Failed
                                </option>

                                <option value="cancelled" @selected(request('status')==='cancelled' )>
                                    Cancelled
                                </option>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-6 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">
                                Search
                            </button>

                            <a
                                href="{{ route('admin.refunds.index') }}"
                                class="btn btn-light border">
                                Reset
                            </a>
                        </div>

                    </div>

                </form>

            </div>
        </div>

        {{-- Refund Table --}}
        <div class="card">

            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Refund Requests</h5>

                <span class="text-muted small">
                    {{ $refunds->total() }} refunds found
                </span>
            </div>

            <div class="card-body p-0">

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead>
                            <tr>
                                <th class="ps-3">Refund</th>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Provider</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th class="text-end pe-3">Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($refunds as $refund)

                            <tr>

                                <td class="ps-3">
                                    <div class="fw-semibold">
                                        {{ $refund->refund_number }}
                                    </div>

                                    <small class="text-muted">
                                        {{ strtoupper($refund->method ?? 'N/A') }}
                                    </small>
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $refund->order?->order_number ?? 'N/A' }}
                                    </div>

                                    <small class="text-muted">
                                        Payment:
                                        {{ $refund->payment?->payment_number ?? 'N/A' }}
                                    </small>
                                </td>

                                <td>
                                    @if($refund->order?->user)
                                    <div class="fw-semibold">
                                        {{ $refund->order->user->name }}
                                    </div>

                                    <small class="text-muted">
                                        {{ $refund->order->user->email }}
                                    </small>
                                    @else
                                    <span class="text-muted">Guest Customer</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="badge bg-light text-dark">
                                        {{ ucwords(str_replace('_', ' ', $refund->provider)) }}
                                    </span>
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $refund->currency }}
                                        {{ number_format((float) $refund->amount, 2) }}
                                    </div>
                                </td>

                                <td>
                                    @switch($refund->status)

                                    @case('pending')
                                    <span class="badge bg-warning-subtle text-warning">
                                        Pending
                                    </span>
                                    @break

                                    @case('processed')
                                    <span class="badge bg-success-subtle text-success">
                                        Processed
                                    </span>
                                    @break

                                    @case('failed')
                                    <span class="badge bg-danger-subtle text-danger">
                                        Failed
                                    </span>
                                    @break

                                    @case('cancelled')
                                    <span class="badge bg-secondary-subtle text-secondary">
                                        Cancelled
                                    </span>
                                    @break

                                    @default
                                    <span class="badge bg-light text-dark">
                                        {{ ucfirst($refund->status) }}
                                    </span>

                                    @endswitch
                                </td>

                                <td>
                                    <div>
                                        {{ $refund->created_at?->format('d M Y') ?? 'N/A' }}
                                    </div>

                                    <small class="text-muted">
                                        {{ $refund->created_at?->format('h:i A') }}
                                    </small>
                                </td>

                                <td class="text-end pe-3">
                                    <a
                                        href="{{ route('admin.refunds.show', $refund) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        View Details
                                    </a>
                                </td>

                            </tr>

                            @empty

                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <div class="mb-2">
                                        <i class="material-icons-outlined" style="font-size: 40px;">
                                            payments
                                        </i>
                                    </div>

                                    <h6>No Refunds Found</h6>

                                    <p class="mb-0">
                                        Refund requests will appear here.
                                    </p>
                                </td>
                            </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

            @if($refunds->hasPages())
            <div class="card-footer">
                {{ $refunds->links() }}
            </div>
            @endif

        </div>

    </div>
</div>

@endsection