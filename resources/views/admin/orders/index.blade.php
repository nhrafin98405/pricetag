@extends('layouts.admin.app')

@section('content')

<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h4 class="mb-1">Order Management</h4>
                <p class="text-muted mb-0">
                    Manage customer orders, monitor fulfillment and track payment status.
                </p>
            </div>
        </div>

        {{-- Alerts --}}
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
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 mb-4">

            {{-- Total Orders --}}
            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Total Orders</p>
                                <h4 class="mb-0">
                                    {{ number_format($statusCounts['all'] ?? 0) }}
                                </h4>
                            </div>
                            <div class="ms-auto text-primary fs-2">
                                <i class="bx bx-package"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Pending --}}
            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Pending</p>
                                <h4 class="mb-0">
                                    {{ number_format($statusCounts['pending'] ?? 0) }}
                                </h4>
                            </div>
                            <div class="ms-auto text-warning fs-2">
                                <i class="bx bx-time-five"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Confirmed --}}
            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Confirmed</p>
                                <h4 class="mb-0">
                                    {{ number_format($statusCounts['confirmed'] ?? 0) }}
                                </h4>
                            </div>
                            <div class="ms-auto text-info fs-2">
                                <i class="bx bx-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Processing --}}
            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Processing</p>
                                <h4 class="mb-0">
                                    {{ number_format($statusCounts['processing'] ?? 0) }}
                                </h4>
                            </div>
                            <div class="ms-auto text-primary fs-2">
                                <i class="bx bx-loader-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Completed --}}
            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Completed</p>
                                <h4 class="mb-0">
                                    {{ number_format($statusCounts['completed'] ?? 0) }}
                                </h4>
                            </div>
                            <div class="ms-auto text-success fs-2">
                                <i class="bx bx-check-double"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Cancelled --}}
            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Cancelled</p>
                                <h4 class="mb-0">
                                    {{ number_format($statusCounts['cancelled'] ?? 0) }}
                                </h4>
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

                <form method="GET" action="{{ route('admin.orders.index') }}">

                    <div class="row g-3 align-items-end">

                        {{-- Search --}}
                        <div class="col-lg-4 col-md-6">
                            <label class="form-label">Search Orders</label>

                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                value="{{ $filters['search'] ?? '' }}"
                                placeholder="Order, customer, phone or transaction...">
                        </div>

                        {{-- Order Status --}}
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Order Status</label>

                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>

                                @foreach([
                                'pending',
                                'confirmed',
                                'processing',
                                'completed',
                                'cancelled'
                                ] as $status)

                                <option
                                    value="{{ $status }}"
                                    @selected(($filters['status'] ?? '' )===$status)>
                                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                                </option>

                                @endforeach
                            </select>
                        </div>

                        {{-- Payment Status --}}
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Payment Status</label>

                            <select name="payment_status" class="form-select">
                                <option value="">All Payment Statuses</option>

                                @foreach([
                                'pending',
                                'processing',
                                'paid',
                                'failed',
                                'partially_refunded',
                                'refunded',
                                'cancelled'
                                ] as $status)

                                <option
                                    value="{{ $status }}"
                                    @selected(($filters['payment_status'] ?? '' )===$status)>
                                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                                </option>

                                @endforeach
                            </select>
                        </div>

                        {{-- Fulfillment Status --}}
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Fulfillment</label>

                            <select name="fulfillment_status" class="form-select">
                                <option value="">All Fulfillment</option>

                                @foreach([
                                'unfulfilled',
                                'partially_fulfilled',
                                'fulfilled'
                                ] as $status)

                                <option
                                    value="{{ $status }}"
                                    @selected(($filters['fulfillment_status'] ?? '' )===$status)>
                                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                                </option>

                                @endforeach
                            </select>
                        </div>

                        {{-- Date From --}}
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Date From</label>

                            <input
                                type="date"
                                name="date_from"
                                class="form-control"
                                value="{{ $filters['date_from'] ?? '' }}">
                        </div>

                        {{-- Date To --}}
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Date To</label>

                            <input
                                type="date"
                                name="date_to"
                                class="form-control"
                                value="{{ $filters['date_to'] ?? '' }}">
                        </div>

                        {{-- Buttons --}}
                        <div class="col-lg-3 col-md-6 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <i class="bx bx-search me-1"></i>
                                Filter
                            </button>

                            <a
                                href="{{ route('admin.orders.index') }}"
                                class="btn btn-light">
                                Reset
                            </a>
                        </div>

                    </div>

                </form>

            </div>
        </div>

        {{-- Orders Table --}}
        <div class="card radius-10">

            <div class="card-header bg-transparent">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">Customer Orders</h5>

                    <span class="text-muted small">
                        {{ number_format($orders->total()) }} records
                    </span>
                </div>
            </div>

            <div class="card-body">

                <div class="table-responsive">

                    <table class="table align-middle table-hover">

                        <thead class="table-light">
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Order Total</th>
                                <th>Payment</th>
                                <th>Order Status</th>
                                <th>Fulfillment</th>
                                <th>Date</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($orders as $order)

                            @php
                            $orderStatusClass = match($order->status) {
                            'pending' => 'warning',
                            'confirmed' => 'info',
                            'processing' => 'primary',
                            'completed' => 'success',
                            'cancelled' => 'danger',
                            default => 'secondary',
                            };

                            $paymentStatusClass = match($order->payment_status) {
                            'paid' => 'success',
                            'pending', 'processing' => 'warning',
                            'failed', 'cancelled' => 'danger',
                            'partially_refunded', 'refunded' => 'info',
                            default => 'secondary',
                            };

                            $fulfillmentStatusClass = match($order->fulfillment_status) {
                            'fulfilled' => 'success',
                            'partially_fulfilled' => 'warning',
                            'unfulfilled' => 'secondary',
                            default => 'secondary',
                            };

                            $customerName = $order->customer_name
                            ?: $order->user?->name
                            ?: 'Guest Customer';

                            $customerEmail = $order->customer_email
                            ?: $order->user?->email;
                            @endphp

                            <tr>

                                {{-- Order --}}
                                <td>
                                    <a
                                        href="{{ route('admin.orders.show', $order) }}"
                                        class="fw-semibold text-primary">
                                        {{ $order->order_number }}
                                    </a>

                                    <div class="text-muted small">
                                        ID: {{ $order->id }}
                                    </div>
                                </td>

                                {{-- Customer --}}
                                <td>
                                    <div class="fw-semibold">
                                        {{ $customerName }}
                                    </div>

                                    <div class="text-muted small">
                                        {{ $customerEmail ?: '—' }}
                                    </div>

                                    @if($order->customer_phone)
                                    <div class="text-muted small">
                                        {{ $order->customer_phone }}
                                    </div>
                                    @endif
                                </td>

                                {{-- Items --}}
                                <td>
                                    <span class="fw-semibold">
                                        {{ number_format($order->items_count ?? 0) }}
                                    </span>

                                    <span class="text-muted small">
                                        {{ ($order->items_count ?? 0) === 1 ? 'Item' : 'Items' }}
                                    </span>
                                </td>

                                {{-- Order Total --}}
                                <td class="fw-semibold text-nowrap">
                                    {{ $order->currency }}
                                    {{ number_format((float) $order->grand_total, 2) }}
                                </td>

                                {{-- Payment Status --}}
                                <td>
                                    <span class="badge bg-{{ $paymentStatusClass }}">
                                        {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
                                    </span>

                                    @if($order->payments->isNotEmpty())
                                    <div class="text-muted small mt-1">
                                        {{ $order->payments->count() }}
                                        {{ $order->payments->count() === 1 ? 'Payment' : 'Payments' }}
                                    </div>
                                    @endif
                                </td>

                                {{-- Order Status --}}
                                <td>
                                    <span class="badge bg-{{ $orderStatusClass }}">
                                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                    </span>
                                </td>

                                {{-- Fulfillment --}}
                                <td>
                                    <span class="badge bg-{{ $fulfillmentStatusClass }}">
                                        {{ ucfirst(str_replace('_', ' ', $order->fulfillment_status)) }}
                                    </span>
                                </td>

                                {{-- Date --}}
                                <td class="text-nowrap">
                                    {{ $order->created_at?->format('d M Y') ?? '—' }}

                                    <div class="text-muted small">
                                        {{ $order->created_at?->format('h:i A') }}
                                    </div>
                                </td>

                                {{-- Action --}}
                                <td class="text-end">
                                    <a
                                        href="{{ route('admin.orders.show', $order) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="bx bx-show"></i>
                                        View
                                    </a>
                                </td>

                            </tr>

                            @empty

                            <tr>
                                <td colspan="9" class="text-center py-5">

                                    <i class="bx bx-package fs-1 text-muted"></i>

                                    <h6 class="mt-2">No Orders Found</h6>

                                    <p class="text-muted mb-0">
                                        Customer orders will appear here when available.
                                    </p>

                                </td>
                            </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                {{-- Pagination --}}
                <div class="mt-3">
                    {{ $orders->links() }}
                </div>

            </div>
        </div>

    </div>
</div>

@endsection