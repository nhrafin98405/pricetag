@extends('layouts.admin.app')

@section('content')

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
?: $order->user?->email
?: '—';

$customerPhone = $order->customer_phone ?: '—';

$hasLateSuccessfulPayment = $order->status === 'cancelled'
&& $order->payments->contains(
fn ($payment) => $payment->status === 'paid'
);

$paymentStatusClasses = [
'paid' => 'success',
'pending' => 'warning',
'processing' => 'warning',
'failed' => 'danger',
'cancelled' => 'danger',
'refunded' => 'info',
'partially_refunded' => 'info',
];

$shippingFields = [
'shipping_first_name' => 'First Name',
'shipping_last_name' => 'Last Name',
'shipping_company_name' => 'Company',
'shipping_phone' => 'Phone',
'shipping_address_line_1' => 'Address Line 1',
'shipping_address_line_2' => 'Address Line 2',
'shipping_area' => 'Area',
'shipping_city' => 'City',
'shipping_state' => 'State / Division',
'shipping_postal_code' => 'Postal Code',
'shipping_country' => 'Country',
];

$billingFields = [
'billing_first_name' => 'First Name',
'billing_last_name' => 'Last Name',
'billing_company_name' => 'Company',
'billing_phone' => 'Phone',
'billing_address_line_1' => 'Address Line 1',
'billing_address_line_2' => 'Address Line 2',
'billing_area' => 'Area',
'billing_city' => 'City',
'billing_state' => 'State / Division',
'billing_postal_code' => 'Postal Code',
'billing_country' => 'Country',
];

$hasShippingAddress = collect($shippingFields)
->keys()
->contains(fn ($field) => filled($order->getAttribute($field)));

$hasBillingAddress = collect($billingFields)
->keys()
->contains(fn ($field) => filled($order->getAttribute($field)));
@endphp

<div class="page-wrapper">
    <div class="page-content">

        {{-- Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <div>
                <h4 class="mb-1">Order Details</h4>
                <p class="text-muted mb-0">
                    Review order information, payment transactions and manage order lifecycle.
                </p>
            </div>

            <a href="{{ route('admin.orders.index') }}" class="btn btn-light">
                <i class="bx bx-arrow-back me-1"></i>
                Back to Orders
            </a>

            <a href="{{ route('admin.orders.invoice', $order) }}"
                target="_blank"
                rel="noopener"
                class="btn btn-outline-primary">
                <i class="bx bx-printer me-1"></i>
                Invoice / Print
            </a>
            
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
            <strong>Please correct the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Late Successful Payment Warning --}}
        @if($hasLateSuccessfulPayment)
        <div class="alert alert-warning d-flex align-items-start gap-2">
            <i class="bx bx-error-circle fs-4"></i>
            <div>
                <strong>Late Successful Payment Detected</strong>
                <div>
                    This order is cancelled, but at least one payment has been marked as paid.
                    Review the payment transactions and arrange reconciliation or refund if required.
                    The cancelled order status has been preserved.
                </div>
            </div>
        </div>
        @endif

        {{-- Order Summary --}}
        <div class="row g-3 mb-4">

            <div class="col-lg-3 col-md-6">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Order Number</p>
                        <h5 class="mb-0">{{ $order->order_number }}</h5>
                        <small class="text-muted">ID: {{ $order->id }}</small>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Grand Total</p>
                        <h5 class="mb-0">
                            {{ $order->currency }}
                            {{ number_format((float) $order->grand_total, 2) }}
                        </h5>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Order Status</p>
                        <h5 class="mb-0">
                            <span class="badge bg-{{ $orderStatusClass }}">
                                {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                            </span>
                        </h5>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Payment Status</p>
                        <h5 class="mb-0">
                            <span class="badge bg-{{ $paymentStatusClass }}">
                                {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
                            </span>
                        </h5>
                    </div>
                </div>
            </div>

        </div>

        <div class="row g-4">

            {{-- Left Column --}}
            <div class="col-lg-8">

                {{-- Customer Information --}}
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Customer Information</h5>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="text-muted small">Customer Name</label>
                                <div class="fw-semibold">{{ $customerName }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="text-muted small">Email Address</label>
                                <div>{{ $customerEmail }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="text-muted small">Phone Number</label>
                                <div>{{ $customerPhone }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="text-muted small">Customer Account</label>
                                <div>
                                    @if($order->user)
                                    <span class="badge bg-success">Registered Customer</span>
                                    @else
                                    <span class="badge bg-secondary">Guest Customer</span>
                                    @endif
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                {{-- Address Information --}}
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Address Information</h5>
                    </div>

                    <div class="card-body">
                        <div class="row g-4">

                            {{-- Shipping Address --}}
                            <div class="col-md-6">
                                <h6 class="fw-semibold mb-3">
                                    <i class="bx bx-package me-1 text-primary"></i>
                                    Shipping Address
                                </h6>

                                @if($hasShippingAddress)
                                @foreach($shippingFields as $field => $label)
                                @if(filled($order->getAttribute($field)))
                                <div class="mb-2">
                                    <label class="text-muted small">
                                        {{ $label }}
                                    </label>
                                    <div>{{ $order->getAttribute($field) }}</div>
                                </div>
                                @endif
                                @endforeach
                                @else
                                <p class="text-muted mb-0">
                                    No shipping address available.
                                </p>
                                @endif
                            </div>

                            {{-- Billing Address --}}
                            <div class="col-md-6">
                                <h6 class="fw-semibold mb-3">
                                    <i class="bx bx-receipt me-1 text-primary"></i>
                                    Billing Address
                                </h6>

                                @if($hasBillingAddress)
                                @foreach($billingFields as $field => $label)
                                @if(filled($order->getAttribute($field)))
                                <div class="mb-2">
                                    <label class="text-muted small">
                                        {{ $label }}
                                    </label>
                                    <div>{{ $order->getAttribute($field) }}</div>
                                </div>
                                @endif
                                @endforeach
                                @else
                                <p class="text-muted mb-0">
                                    No billing address available.
                                </p>
                                @endif
                            </div>

                        </div>
                    </div>
                </div>

                {{-- Order Items --}}
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Order Items</h5>
                            <span class="text-muted small">
                                {{ $order->items->count() }} items
                            </span>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table align-middle table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th>SKU</th>
                                        <th class="text-center">Quantity</th>
                                        <th class="text-end">Unit Price</th>
                                        <th class="text-end">Discount</th>
                                        <th class="text-end">Line Total</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse($order->items as $item)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">
                                                {{ $item->product_name ?: 'Product' }}
                                            </div>

                                            @if($item->variant_name)
                                            <div class="text-muted small">
                                                {{ $item->variant_name }}
                                            </div>
                                            @endif

                                            @if($item->variant_sku)
                                            <div class="text-muted small">
                                                Variant SKU: {{ $item->variant_sku }}
                                            </div>
                                            @endif
                                        </td>

                                        <td>{{ $item->product_sku ?: '—' }}</td>

                                        <td class="text-center">
                                            {{ number_format((int) $item->quantity) }}
                                        </td>

                                        <td class="text-end text-nowrap">
                                            {{ $order->currency }}
                                            {{ number_format((float) $item->unit_price, 2) }}
                                        </td>

                                        <td class="text-end text-nowrap">
                                            {{ $order->currency }}
                                            {{ number_format((float) $item->discount_total, 2) }}
                                        </td>

                                        <td class="text-end fw-semibold text-nowrap">
                                            {{ $order->currency }}
                                            {{ number_format((float) $item->line_total, 2) }}
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            No order items found.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="alert alert-light border mb-0 small">
                            Line Total already includes the applicable tax.
                            Tax is shown separately in the order summary and must not be added again.
                        </div>
                    </div>
                </div>

                {{-- Order Price Breakdown --}}
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Order Price Breakdown</h5>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-borderless align-middle mb-0">

                                <tr>
                                    <th>Subtotal</th>
                                    <td class="text-end">
                                        {{ $order->currency }}
                                        {{ number_format((float) $order->subtotal, 2) }}
                                    </td>
                                </tr>

                                <tr>
                                    <th>Product Discount</th>
                                    <td class="text-end text-success">
                                        - {{ $order->currency }}
                                        {{ number_format((float) $order->product_discount_total, 2) }}
                                    </td>
                                </tr>

                                <tr>
                                    <th>Automatic Discount</th>
                                    <td class="text-end text-success">
                                        - {{ $order->currency }}
                                        {{ number_format((float) $order->automatic_discount_total, 2) }}
                                    </td>
                                </tr>

                                <tr>
                                    <th>Coupon Discount</th>
                                    <td class="text-end text-success">
                                        - {{ $order->currency }}
                                        {{ number_format((float) $order->coupon_discount_total, 2) }}
                                    </td>
                                </tr>

                                <tr>
                                    <th>Shipping Discount</th>
                                    <td class="text-end text-success">
                                        - {{ $order->currency }}
                                        {{ number_format((float) $order->shipping_discount_total, 2) }}
                                    </td>
                                </tr>

                                <tr>
                                    <th>Total Discount</th>
                                    <td class="text-end fw-semibold text-success">
                                        - {{ $order->currency }}
                                        {{ number_format((float) $order->discount_total, 2) }}
                                    </td>
                                </tr>

                                <tr>
                                    <th>Shipping Charge</th>
                                    <td class="text-end">
                                        {{ $order->currency }}
                                        {{ number_format((float) $order->shipping_total, 2) }}
                                    </td>
                                </tr>

                                <tr>
                                    <th>Tax</th>
                                    <td class="text-end">
                                        {{ $order->currency }}
                                        {{ number_format((float) $order->tax_total, 2) }}
                                    </td>
                                </tr>

                                <tr>
                                    <th class="fs-5">Grand Total</th>
                                    <td class="text-end fw-bold fs-5">
                                        {{ $order->currency }}
                                        {{ number_format((float) $order->grand_total, 2) }}
                                    </td>
                                </tr>

                            </table>
                        </div>

                        @if($order->coupon_code)
                        <hr>
                        <div>
                            <label class="text-muted small">Applied Coupon</label>
                            <div class="fw-semibold">
                                <i class="bx bx-purchase-tag text-success me-1"></i>
                                {{ $order->coupon_code }}
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Payment Transactions --}}
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Payment Transactions</h5>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table align-middle table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Payment Number</th>
                                        <th>Provider / Method</th>
                                        <th>Transaction Reference</th>
                                        <th class="text-end">Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse($order->payments as $payment)
                                    @php
                                    $paymentClass = $paymentStatusClasses[$payment->status] ?? 'secondary';
                                    @endphp

                                    <tr>
                                        <td class="fw-semibold">
                                            {{ $payment->payment_number }}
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

                                            @if($payment->provider_transaction_id)
                                            <div class="text-muted small">
                                                Provider: {{ $payment->provider_transaction_id }}
                                            </div>
                                            @endif
                                        </td>

                                        <td class="text-end text-nowrap fw-semibold">
                                            {{ $payment->currency }}
                                            {{ number_format((float) $payment->amount, 2) }}
                                        </td>

                                        <td>
                                            <span class="badge bg-{{ $paymentClass }}">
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
                                                <i class="bx bx-show"></i>
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">
                                            No payment transactions found for this order.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Refund History --}}
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Refund History</h5>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Refund Number</th>
                                        <th>Payment</th>
                                        <th class="text-end">Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse($order->refunds as $refund)
                                    <tr>
                                        <td class="fw-semibold">
                                            {{ $refund->refund_number }}
                                        </td>

                                        <td>
                                            {{ $refund->payment?->payment_number ?? '—' }}
                                        </td>

                                        <td class="text-end text-nowrap">
                                            {{ $refund->currency }}
                                            {{ number_format((float) $refund->amount, 2) }}
                                        </td>

                                        <td>
                                            <span class="badge bg-secondary">
                                                {{ ucfirst(str_replace('_', ' ', $refund->status)) }}
                                            </span>
                                        </td>

                                        <td class="text-nowrap">
                                            {{ $refund->created_at?->format('d M Y, h:i A') ?? '—' }}
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">
                                            No refund records found for this order.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Customer / Admin Notes --}}
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Order Notes</h5>
                    </div>

                    <div class="card-body">
                        <div class="mb-3">
                            <label class="text-muted small">Customer Note</label>
                            <div>
                                {{ $order->customer_note ?: 'No customer note.' }}
                            </div>
                        </div>

                        <hr>

                        <div>
                            <label class="text-muted small">Admin Note</label>
                            <div>
                                {{ $order->admin_note ?: 'No admin note.' }}
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Right Column --}}
            <div class="col-lg-4">

                {{-- Order Management Actions --}}
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Order Management</h5>
                    </div>

                    <div class="card-body">

                        <div class="mb-3">
                            <label class="text-muted small">Current Order Status</label>
                            <div>
                                <span class="badge bg-{{ $orderStatusClass }}">
                                    {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                </span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="text-muted small">Payment Status</label>
                            <div>
                                <span class="badge bg-{{ $paymentStatusClass }}">
                                    {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
                                </span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="text-muted small">Fulfillment Status</label>
                            <div>
                                <span class="badge bg-{{ $fulfillmentStatusClass }}">
                                    {{ ucfirst(str_replace('_', ' ', $order->fulfillment_status)) }}
                                </span>
                            </div>
                        </div>

                        <hr>

                        @can('orders.manage')

                        @if(in_array('confirmed', $allowedNextStatuses, true))
                        <form
                            method="POST"
                            action="{{ route('admin.orders.confirm', $order) }}"
                            class="mb-2"
                            onsubmit="return confirm('Are you sure you want to confirm this order?');">
                            @csrf
                            <button type="submit" class="btn btn-info w-100 text-white">
                                <i class="bx bx-check-circle me-1"></i>
                                Confirm Order
                            </button>
                        </form>
                        @endif

                        @if(in_array('processing', $allowedNextStatuses, true))
                        <form
                            method="POST"
                            action="{{ route('admin.orders.process', $order) }}"
                            class="mb-2"
                            onsubmit="return confirm('Start processing this order?');">
                            @csrf
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bx bx-loader-circle me-1"></i>
                                Start Processing
                            </button>
                        </form>
                        @endif

                        @if($canComplete)
                        <form
                            method="POST"
                            action="{{ route('admin.orders.complete', $order) }}"
                            class="mb-2"
                            onsubmit="return confirm('Complete this order? Inventory will be deducted where reservations exist.');">
                            @csrf
                            <button type="submit" class="btn btn-success w-100">
                                <i class="bx bx-check-double me-1"></i>
                                Complete Order
                            </button>
                        </form>
                        @endif

                        @endcan

                        @can('orders.cancel')
                        @if($canCancel)
                        <hr>

                        <div class="alert alert-warning small">
                            Cancellation releases active inventory reservations and reserved coupon usage.
                            Orders with deducted stock or disallowed payment/refund states cannot be cancelled.
                        </div>

                        <form
                            method="POST"
                            action="{{ route('admin.orders.cancel', $order) }}"
                            onsubmit="return confirm('Are you sure you want to cancel this order? This action cannot be undone.');">
                            @csrf

                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="bx bx-x-circle me-1"></i>
                                Cancel Order
                            </button>
                        </form>
                        @endif
                        @endcan

                        @if(
                        !in_array('confirmed', $allowedNextStatuses, true)
                        && !in_array('processing', $allowedNextStatuses, true)
                        && !$canComplete
                        && !$canCancel
                        )
                        <div class="alert alert-light border mb-0">
                            <i class="bx bx-info-circle me-1"></i>
                            No further order actions are currently available.
                        </div>
                        @endif

                    </div>
                </div>

                {{-- Order Timeline --}}
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Order Timeline</h5>
                    </div>

                    <div class="card-body">

                        <div class="mb-3">
                            <label class="text-muted small">Order Created</label>
                            <div class="fw-semibold">
                                {{ $order->created_at?->format('d M Y, h:i A') ?? '—' }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="text-muted small">Order Placed</label>
                            <div class="fw-semibold">
                                {{ $order->placed_at?->format('d M Y, h:i A') ?? '—' }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="text-muted small">Payment Completed</label>
                            <div class="fw-semibold">
                                {{ $order->paid_at?->format('d M Y, h:i A') ?? '—' }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="text-muted small">Order Completed</label>
                            <div class="fw-semibold">
                                {{ $order->completed_at?->format('d M Y, h:i A') ?? '—' }}
                            </div>
                        </div>

                        <div class="mb-0">
                            <label class="text-muted small">Order Cancelled</label>
                            <div class="fw-semibold">
                                {{ $order->cancelled_at?->format('d M Y, h:i A') ?? '—' }}
                            </div>
                        </div>

                    </div>
                </div>

                {{-- Discount Details --}}
                @php
                $discountBreakdown = is_array($order->discount_breakdown)
                ? $order->discount_breakdown
                : [];

                $discountMethod = $discountBreakdown['method'] ?? 'none';

                $discountAmount = (float) (
                $discountBreakdown['discount_amount'] ?? 0
                );

                $couponUsage = $order->couponUsages->first();

                $couponName = $couponUsage?->coupon?->name;

                $couponCode = $couponUsage?->coupon?->code
                ?: $couponUsage?->coupon_code
                ?: $order->coupon_code;

                $automaticDiscountName =
                $discountBreakdown['automatic_discount_name'] ?? null;

                $membershipTierName =
                $discountBreakdown['membership_tier_name'] ?? null;

                $hasDiscountDetails = $discountMethod !== 'none'
                && $discountAmount > 0;
                @endphp

                @if($hasDiscountDetails)
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Discount Details</h5>
                    </div>

                    <div class="card-body">

                        @if($discountMethod === 'coupon')
                        <div class="mb-3">
                            <label class="text-muted small">Coupon Name</label>
                            <div class="fw-semibold">
                                {{ $couponName ?: '—' }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="text-muted small">Coupon Code</label>
                            <div class="fw-semibold">
                                {{ $couponCode ?: '—' }}
                            </div>
                        </div>

                        @elseif($discountMethod === 'automatic')
                        <div class="mb-3">
                            <label class="text-muted small">Discount Name</label>
                            <div class="fw-semibold">
                                {{ $automaticDiscountName ?: '—' }}
                            </div>
                        </div>

                        @elseif($discountMethod === 'membership')
                        <div class="mb-3">
                            <label class="text-muted small">Membership Tier</label>
                            <div class="fw-semibold">
                                {{ $membershipTierName ?: '—' }}
                            </div>
                        </div>
                        @endif

                        <hr>

                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold">Discount Amount</span>

                            <span class="fw-bold text-success">
                                - {{ $order->currency }}
                                {{ number_format($discountAmount, 2) }}
                            </span>
                        </div>

                    </div>
                </div>
                @endif

            </div>

        </div>

    </div>
</div>

@endsection