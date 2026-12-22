@extends('layouts.admin.app')

@section('content')

@php
$statusClass = match($payment->status) {
'paid' => 'success',
'pending', 'processing' => 'warning',
'failed', 'cancelled' => 'danger',
'refunded' => 'info',
default => 'secondary',
};

$customerName = $order?->customer_name
?? $order?->user?->name
?? 'Guest Customer';

$customerEmail = $order?->customer_email
?? $order?->user?->email
?? '—';

$isPending = $payment->status === 'pending';
$hasTransactionReference = filled($payment->transaction_id);
@endphp

<div class="page-wrapper">
    <div class="page-content">

        {{-- Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h4 class="mb-1">Payment Details</h4>
                <p class="text-muted mb-0">
                    Review payment information and manage verification.
                </p>
            </div>

            <a href="{{ route('admin.payments.index') }}" class="btn btn-light">
                <i class="bx bx-arrow-back me-1"></i> Back to Payments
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

        {{-- Payment Summary --}}
        <div class="row g-3 mb-4">

            <div class="col-lg-3 col-md-6">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Payment Number</p>
                        <h5 class="mb-0">{{ $payment->payment_number }}</h5>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Payment Amount</p>
                        <h5 class="mb-0">
                            {{ $payment->currency }}
                            {{ number_format((float) $payment->amount, 2) }}
                        </h5>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Payment Status</p>
                        <h5 class="mb-0">
                            <span class="badge bg-{{ $statusClass }}">
                                {{ ucfirst(str_replace('_', ' ', $payment->status)) }}
                            </span>
                        </h5>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="card radius-10 h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Order Number</p>
                        <h5 class="mb-0">{{ $order?->order_number ?? 'N/A' }}</h5>
                    </div>
                </div>
            </div>

        </div>

        <div class="row g-4">

            {{-- Left Column --}}
            <div class="col-lg-8">

                {{-- Payment Information --}}
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Payment Information</h5>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-borderless align-middle mb-0">

                                <tr>
                                    <th width="35%">Payment Number</th>
                                    <td>{{ $payment->payment_number }}</td>
                                </tr>

                                <tr>
                                    <th>Provider</th>
                                    <td>
                                        {{ ucfirst(str_replace('_', ' ', $payment->provider)) }}
                                    </td>
                                </tr>

                                <tr>
                                    <th>Payment Method</th>
                                    <td>
                                        {{ ucfirst(str_replace('_', ' ', $payment->method)) }}
                                    </td>
                                </tr>

                                <tr>
                                    <th>Payment Type</th>
                                    <td>
                                        @if($isManualProvider)
                                        <span class="badge bg-info">Manual MFS</span>
                                        @elseif($isCodProvider)
                                        <span class="badge bg-secondary">Cash on Delivery</span>
                                        @else
                                        <span class="badge bg-primary">Gateway / Other</span>
                                        @endif
                                    </td>
                                </tr>

                                <tr>
                                    <th>Amount</th>
                                    <td class="fw-semibold">
                                        {{ $payment->currency }}
                                        {{ number_format((float) $payment->amount, 2) }}
                                    </td>
                                </tr>

                                <tr>
                                    <th>Transaction Reference</th>
                                    <td>{{ $payment->transaction_id ?: 'Not provided' }}</td>
                                </tr>

                                <tr>
                                    <th>Provider Transaction ID</th>
                                    <td>{{ $payment->provider_transaction_id ?: '—' }}</td>
                                </tr>

                                <tr>
                                    <th>Authorization Code</th>
                                    <td>{{ $payment->authorization_code ?: '—' }}</td>
                                </tr>

                                <tr>
                                    <th>Created At</th>
                                    <td>{{ $payment->created_at?->format('d M Y, h:i A') ?? '—' }}</td>
                                </tr>

                                <tr>
                                    <th>Initiated At</th>
                                    <td>{{ $payment->initiated_at?->format('d M Y, h:i A') ?? '—' }}</td>
                                </tr>

                                <tr>
                                    <th>Authorized At</th>
                                    <td>{{ $payment->authorized_at?->format('d M Y, h:i A') ?? '—' }}</td>
                                </tr>

                                <tr>
                                    <th>Paid At</th>
                                    <td>{{ $payment->paid_at?->format('d M Y, h:i A') ?? '—' }}</td>
                                </tr>

                                @if($payment->failure_code || $payment->failure_message)
                                <tr>
                                    <th>Failure Information</th>
                                    <td>
                                        <span class="text-danger fw-semibold">
                                            {{ $payment->failure_code }}
                                        </span>
                                        <div class="text-muted">
                                            {{ $payment->failure_message }}
                                        </div>
                                    </td>
                                </tr>
                                @endif

                            </table>
                        </div>
                    </div>
                </div>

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
                                <label class="text-muted small">Email</label>
                                <div>{{ $customerEmail }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="text-muted small">Phone</label>
                                <div>{{ $order?->customer_phone ?? '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="text-muted small">Customer Account</label>
                                <div>
                                    @if($order?->user)
                                    Registered Customer
                                    @else
                                    Guest Customer
                                    @endif
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                {{-- Order Information --}}
                @if($order)
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Related Order</h5>
                    </div>

                    <div class="card-body">

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="text-muted small">Order Number</label>
                                <div class="fw-semibold">{{ $order->order_number }}</div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">Order Status</label>
                                <div>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">Order Payment Status</label>
                                <div>{{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">Subtotal</label>
                                <div>
                                    {{ $order->currency }}
                                    {{ number_format((float) $order->subtotal, 2) }}
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">Discount</label>
                                <div>
                                    {{ $order->currency }}
                                    {{ number_format((float) $order->discount_total, 2) }}
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">Grand Total</label>
                                <div class="fw-bold">
                                    {{ $order->currency }}
                                    {{ number_format((float) $order->grand_total, 2) }}
                                </div>
                            </div>
                        </div>

                        <hr>

                        <h6 class="mb-3">Order Items</h6>

                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th>SKU</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Unit Price</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse($order->items as $item)
                                    <tr>
                                        <td>{{ $item->product_name ?: 'Product' }}</td>

                                        <td>{{ $item->product_sku ?: '—' }}</td>

                                        <td class="text-center">
                                            {{ $item->quantity }}
                                        </td>

                                        <td class="text-end">
                                            {{ number_format((float) $item->unit_price, 2) }}
                                        </td>

                                        <td class="text-end">
                                            {{ number_format((float) $item->line_total, 2) }}
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">
                                            No order items found.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
                @endif

                {{-- Refund History --}}
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Refund History</h5>
                    </div>

                    <div class="card-body">
                        @forelse($payment->refunds as $refund)
                        <div class="border rounded p-3 mb-2">
                            <div class="d-flex justify-content-between flex-wrap gap-2">
                                <div>
                                    <strong>{{ $refund->refund_number }}</strong>
                                    <div class="text-muted small">
                                        {{ $refund->created_at?->format('d M Y, h:i A') }}
                                    </div>
                                </div>

                                <div class="text-end">
                                    <strong>
                                        {{ $refund->currency }}
                                        {{ number_format((float) $refund->amount, 2) }}
                                    </strong>
                                    <div>
                                        <span class="badge bg-secondary">
                                            {{ ucfirst($refund->status) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @empty
                        <p class="text-muted mb-0">No refund records for this payment.</p>
                        @endforelse
                    </div>
                </div>

            </div>

            {{-- Right Column --}}
            <div class="col-lg-4">

                {{-- Manual MFS Verification --}}
                @if($isManualProvider && $isPending)

                <div class="card radius-10 border-warning mb-4">
                    <div class="card-header bg-warning bg-opacity-10">
                        <h5 class="mb-0 text-warning">
                            <i class="bx bx-shield-quarter me-1"></i>
                            Manual Payment Verification
                        </h5>
                    </div>

                    <div class="card-body">

                        @if(!$hasTransactionReference)
                        <div class="alert alert-warning">
                            Customer transaction reference has not been submitted.
                            Approval is not available.
                        </div>
                        @else
                        <div class="alert alert-info">
                            Verify the customer's transaction directly through the relevant MFS provider before approving.
                        </div>

                        <form
                            method="POST"
                            action="{{ route('admin.payments.approve', $payment) }}"
                            onsubmit="return confirm('Have you verified the transaction with the payment provider and confirmed the amount?');">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label">Admin Notes</label>
                                <textarea
                                    name="notes"
                                    class="form-control"
                                    rows="3"
                                    maxlength="2000"
                                    placeholder="Optional verification notes...">{{ old('notes') }}</textarea>
                            </div>

                            <div class="form-check mb-3">
                                <input
                                    type="checkbox"
                                    name="confirmed"
                                    value="1"
                                    class="form-check-input"
                                    id="manualPaymentConfirmed"
                                    required>
                                <label class="form-check-label" for="manualPaymentConfirmed">
                                    I have verified this payment and confirm the received amount.
                                </label>
                            </div>

                            <button type="submit" class="btn btn-success w-100">
                                <i class="bx bx-check-circle me-1"></i>
                                Approve Payment
                            </button>
                        </form>
                        @endif

                        <hr>

                        <form
                            method="POST"
                            action="{{ route('admin.payments.reject', $payment) }}"
                            onsubmit="return confirm('Are you sure you want to reject this payment?');">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label">
                                    Rejection Reason <span class="text-danger">*</span>
                                </label>

                                <textarea
                                    name="reason"
                                    class="form-control"
                                    rows="3"
                                    minlength="3"
                                    maxlength="2000"
                                    required
                                    placeholder="Explain why this payment is being rejected...">{{ old('reason') }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="bx bx-x-circle me-1"></i>
                                Reject Payment
                            </button>
                        </form>

                    </div>
                </div>

                @endif

                {{-- COD Collection --}}
                @if($isCodProvider && $isPending)

                <div class="card radius-10 border-warning mb-4">
                    <div class="card-header bg-warning bg-opacity-10">
                        <h5 class="mb-0 text-warning">
                            <i class="bx bx-money me-1"></i>
                            COD Collection Confirmation
                        </h5>
                    </div>

                    <div class="card-body">

                        <div class="alert alert-info">
                            Confirm payment only after the delivery cash has actually been collected.
                        </div>

                        <form
                            method="POST"
                            action="{{ route('admin.payments.confirm-cod', $payment) }}"
                            onsubmit="return confirm('Confirm that the cash for this order has actually been collected?');">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label">Collection Notes</label>
                                <textarea
                                    name="notes"
                                    class="form-control"
                                    rows="3"
                                    maxlength="2000"
                                    placeholder="Optional collection details...">{{ old('notes') }}</textarea>
                            </div>

                            <div class="form-check mb-3">
                                <input
                                    type="checkbox"
                                    name="confirmed"
                                    value="1"
                                    class="form-check-input"
                                    id="codCollectionConfirmed"
                                    required>
                                <label class="form-check-label" for="codCollectionConfirmed">
                                    I confirm that the COD cash has been received.
                                </label>
                            </div>

                            <button type="submit" class="btn btn-success w-100">
                                <i class="bx bx-check-circle me-1"></i>
                                Confirm Cash Collection
                            </button>
                        </form>

                    </div>
                </div>

                @endif

                {{-- Provider Information --}}
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Provider Information</h5>
                    </div>

                    <div class="card-body">

                        <div class="mb-3">
                            <label class="text-muted small">Provider Name</label>
                            <div class="fw-semibold">
                                {{ $provider?->name ?? ucfirst(str_replace('_', ' ', $payment->provider)) }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="text-muted small">Provider Code</label>
                            <div>{{ $payment->provider }}</div>
                        </div>

                        <div class="mb-3">
                            <label class="text-muted small">Driver</label>
                            <div>{{ $provider?->driver ?? 'Not registered' }}</div>
                        </div>

                        <div class="mb-0">
                            <label class="text-muted small">Provider Status</label>
                            <div>
                                @if($provider && $provider->status)
                                <span class="badge bg-success">Active</span>
                                @elseif($provider)
                                <span class="badge bg-secondary">Inactive</span>
                                @else
                                <span class="badge bg-warning">Not Found</span>
                                @endif
                            </div>
                        </div>

                    </div>
                </div>

                {{-- Provider Response --}}
                @if($payment->provider_response)
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Provider Response</h5>
                    </div>

                    <div class="card-body">
                        <pre class="bg-light rounded p-3 small mb-0 text-wrap">{{ json_encode($payment->provider_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                </div>
                @endif

                {{-- Internal Metadata --}}
                @if($payment->metadata)
                <div class="card radius-10 mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Internal Metadata</h5>
                    </div>

                    <div class="card-body">
                        <pre class="bg-light rounded p-3 small mb-0 text-wrap">{{ json_encode($payment->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                </div>
                @endif

            </div>

        </div>

    </div>
</div>

@endsection