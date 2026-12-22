@extends('layouts.admin.app')

@section('content')

<div class="page-wrapper">
    <div class="page-content">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h4 class="mb-1">Payment Management</h4>
                <p class="text-muted mb-0">
                    Monitor transactions, verify manual payments and confirm COD collections.
                </p>
            </div>
        </div>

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
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Summary Cards --}}
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Total Payments</p>
                                <h4 class="mb-0">{{ number_format($statusCounts['all'] ?? 0) }}</h4>
                            </div>
                            <div class="ms-auto text-primary fs-2">
                                <i class="bx bx-wallet"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Pending</p>
                                <h4 class="mb-0">{{ number_format($statusCounts['pending'] ?? 0) }}</h4>
                            </div>
                            <div class="ms-auto text-warning fs-2">
                                <i class="bx bx-time-five"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Paid</p>
                                <h4 class="mb-0">{{ number_format($statusCounts['paid'] ?? 0) }}</h4>
                            </div>
                            <div class="ms-auto text-success fs-2">
                                <i class="bx bx-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Failed</p>
                                <h4 class="mb-0">{{ number_format($statusCounts['failed'] ?? 0) }}</h4>
                            </div>
                            <div class="ms-auto text-danger fs-2">
                                <i class="bx bx-x-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- Filters --}}
        <div class="card radius-10 mb-4">
            <div class="card-body">

                <form method="GET" action="{{ route('admin.payments.index') }}">
                    <div class="row g-3 align-items-end">

                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">Search</label>
                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                value="{{ request('search') }}"
                                placeholder="Payment, order, customer or transaction...">
                        </div>

                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>
                                @foreach(['pending', 'processing', 'paid', 'failed', 'cancelled', 'refunded'] as $status)
                                <option
                                    value="{{ $status }}"
                                    @selected(request('status')===$status)>
                                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Provider</label>
                            <select name="provider" class="form-select">
                                <option value="">All Providers</option>
                                @foreach($providers as $provider)
                                <option
                                    value="{{ $provider }}"
                                    @selected(request('provider')===$provider)>
                                    {{ ucfirst(str_replace('_', ' ', $provider)) }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Method</label>
                            <select name="method" class="form-select">
                                <option value="">All Methods</option>
                                @foreach($methods as $method)
                                <option
                                    value="{{ $method }}"
                                    @selected(request('method')===$method)>
                                    {{ ucfirst(str_replace('_', ' ', $method)) }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-3 col-md-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <i class="bx bx-search me-1"></i> Filter
                            </button>

                            <a href="{{ route('admin.payments.index') }}" class="btn btn-light">
                                Reset
                            </a>
                        </div>

                    </div>
                </form>

            </div>
        </div>

        {{-- Payments Table --}}
        <div class="card radius-10">
            <div class="card-header bg-transparent">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Payment Transactions</h5>
                    <span class="text-muted small">
                        {{ $payments->total() }} records
                    </span>
                </div>
            </div>

            <div class="card-body">

                <div class="table-responsive">
                    <table class="table align-middle table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Payment</th>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Provider / Method</th>
                                <th>Transaction ID</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($payments as $payment)

                            @php
                            $statusClass = match($payment->status) {
                            'paid' => 'success',
                            'pending', 'processing' => 'warning',
                            'failed', 'cancelled' => 'danger',
                            'refunded' => 'info',
                            default => 'secondary',
                            };

                            $customerName = $payment->order?->customer_name
                            ?? $payment->order?->user?->name
                            ?? 'Guest Customer';
                            @endphp

                            <tr>
                                <td>
                                    <a
                                        href="{{ route('admin.payments.show', $payment) }}"
                                        class="fw-semibold text-primary">
                                        {{ $payment->payment_number }}
                                    </a>
                                    <div class="text-muted small">
                                        ID: {{ $payment->id }}
                                    </div>
                                </td>

                                <td>
                                    @if($payment->order)
                                    <a
                                        href="{{ route('admin.payments.show', $payment) }}"
                                        class="text-dark fw-semibold">
                                        {{ $payment->order->order_number }}
                                    </a>
                                    @else
                                    <span class="text-muted">N/A</span>
                                    @endif
                                </td>

                                <td>
                                    <div class="fw-semibold">{{ $customerName }}</div>
                                    <div class="text-muted small">
                                        {{ $payment->order?->customer_email ?? $payment->order?->user?->email ?? '—' }}
                                    </div>
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ ucfirst(str_replace('_', ' ', $payment->provider)) }}
                                    </div>
                                    <div class="text-muted small">
                                        {{ ucfirst(str_replace('_', ' ', $payment->method)) }}
                                    </div>
                                </td>

                                <td>
                                    {{ $payment->transaction_id ?: '—' }}
                                </td>

                                <td class="fw-semibold text-nowrap">
                                    {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}
                                </td>

                                <td>
                                    <span class="badge bg-{{ $statusClass }}">
                                        {{ ucfirst(str_replace('_', ' ', $payment->status)) }}
                                    </span>
                                </td>

                                <td class="text-nowrap">
                                    {{ $payment->created_at?->format('d M Y') ?? '—' }}
                                    <div class="text-muted small">
                                        {{ $payment->created_at?->format('h:i A') }}
                                    </div>
                                </td>

                                <td class="text-end">
                                    <a
                                        href="{{ route('admin.payments.show', $payment) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="bx bx-show"></i> View
                                    </a>
                                </td>
                            </tr>

                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <i class="bx bx-wallet fs-1 text-muted"></i>
                                    <h6 class="mt-2">No Payments Found</h6>
                                    <p class="text-muted mb-0">
                                        Payment transactions will appear here when available.
                                    </p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $payments->links() }}
                </div>

            </div>
        </div>

    </div>
</div>

@endsection