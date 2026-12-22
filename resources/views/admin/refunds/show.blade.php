@extends('layouts.admin.app')

@section('content')

<div class="page-wrapper">
    <div class="page-content">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h4 class="mb-1">Refund Details</h4>
                <p class="text-muted mb-0">
                    Review refund information and manage manual refund processing.
                </p>
            </div>

            <a href="{{ route('admin.refunds.index') }}" class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i> Back to Refunds
            </a>
        </div>

        {{-- Flash Messages --}}
        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please check the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        @php
        $status = strtolower($refund->status ?? 'pending');

        $statusClasses = [
        'pending' => 'bg-warning text-dark',
        'processing' => 'bg-info text-dark',
        'processed' => 'bg-success',
        'failed' => 'bg-danger',
        'cancelled' => 'bg-secondary',
        ];

        $statusClass = $statusClasses[$status] ?? 'bg-secondary';

        $payment = $refund->payment;
        $order = $refund->order;

        $canManageManualRefund = (
        ($isManualProvider ?? false) &&
        $status === 'pending'
        );
        @endphp

        {{-- Refund Summary --}}
        <div class="row g-3 mb-4">

            <div class="col-xl-3 col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Refund Number</p>
                        <h5 class="mb-0">{{ $refund->refund_number }}</h5>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Refund Amount</p>
                        <h4 class="mb-0">
                            {{ $refund->currency }}
                            {{ number_format((float) $refund->amount, 2) }}
                        </h4>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Refund Status</p>
                        <h5 class="mb-0">
                            <span class="badge {{ $statusClass }}">
                                {{ ucfirst(str_replace('_', ' ', $status)) }}
                            </span>
                        </h5>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Requested At</p>
                        <h6 class="mb-0">
                            {{ $refund->created_at?->format('d M Y, h:i A') ?? 'N/A' }}
                        </h6>
                    </div>
                </div>
            </div>

        </div>

        <div class="row g-4">

            {{-- Left Column --}}
            <div class="col-lg-8">

                {{-- Refund Information --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Refund Information</h5>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">

                            <div class="col-md-6">
                                <small class="text-muted d-block">Refund Number</small>
                                <strong>{{ $refund->refund_number }}</strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Provider</small>
                                <strong>{{ ucfirst(str_replace('_', ' ', $refund->provider ?? 'N/A')) }}</strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Payment Method</small>
                                <strong>{{ ucfirst(str_replace('_', ' ', $refund->method ?? 'N/A')) }}</strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Currency</small>
                                <strong>{{ $refund->currency }}</strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Refund Amount</small>
                                <strong>
                                    {{ $refund->currency }}
                                    {{ number_format((float) $refund->amount, 2) }}
                                </strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Refund Transaction ID</small>
                                <strong>{{ $refund->transaction_id ?: 'N/A' }}</strong>
                            </div>

                            <div class="col-12">
                                <small class="text-muted d-block">Reason</small>
                                <p class="mb-0">{{ $refund->reason ?: 'No reason provided.' }}</p>
                            </div>

                            <div class="col-12">
                                <small class="text-muted d-block">Notes</small>
                                <p class="mb-0">{{ $refund->notes ?: 'No additional notes.' }}</p>
                            </div>

                            @if($refund->failure_code || $refund->failure_message)
                            <div class="col-12">
                                <div class="alert alert-danger mb-0">
                                    <strong>Failure Information</strong>

                                    @if($refund->failure_code)
                                    <div>Code: {{ $refund->failure_code }}</div>
                                    @endif

                                    @if($refund->failure_message)
                                    <div>{{ $refund->failure_message }}</div>
                                    @endif
                                </div>
                            </div>
                            @endif

                        </div>
                    </div>
                </div>

                {{-- Original Payment --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Original Payment</h5>
                    </div>

                    <div class="card-body">
                        @if($payment)

                        <div class="row g-3">

                            <div class="col-md-6">
                                <small class="text-muted d-block">Payment Number</small>
                                <strong>{{ $payment->payment_number }}</strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Payment Status</small>
                                <strong>{{ ucfirst(str_replace('_', ' ', $payment->status)) }}</strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Payment Amount</small>
                                <strong>
                                    {{ $payment->currency }}
                                    {{ number_format((float) $payment->amount, 2) }}
                                </strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Transaction ID</small>
                                <strong>{{ $payment->transaction_id ?: 'N/A' }}</strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Provider Transaction ID</small>
                                <strong>{{ $payment->provider_transaction_id ?: 'N/A' }}</strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Paid At</small>
                                <strong>
                                    {{ $payment->paid_at?->format('d M Y, h:i A') ?? 'N/A' }}
                                </strong>
                            </div>

                        </div>

                        @else
                        <p class="text-muted mb-0">Original payment information is unavailable.</p>
                        @endif
                    </div>
                </div>

                {{-- Order Information --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Order Information</h5>
                    </div>

                    <div class="card-body">
                        @if($order)

                        <div class="row g-3">

                            <div class="col-md-6">
                                <small class="text-muted d-block">Order Number</small>
                                <strong>{{ $order->order_number }}</strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Order Status</small>
                                <strong>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Order Total</small>
                                <strong>
                                    {{ $order->currency }}
                                    {{ number_format((float) $order->total, 2) }}
                                </strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Payment Status</small>
                                <strong>
                                    {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
                                </strong>
                            </div>

                        </div>

                        <hr>

                        <h6 class="mb-3">Order Items</h6>

                        @forelse($order->items as $item)
                        <div class="d-flex justify-content-between align-items-start border-bottom py-2">
                            <div>
                                <strong>{{ $item->product_name ?? 'Product' }}</strong>

                                @if(isset($item->sku) && $item->sku)
                                <small class="text-muted d-block">SKU: {{ $item->sku }}</small>
                                @endif

                                <small class="text-muted">
                                    Quantity: {{ $item->quantity }}
                                </small>
                            </div>

                            <strong>
                                {{ $order->currency }}
                                {{ number_format((float) $item->line_total, 2) }}
                            </strong>
                        </div>
                        @empty
                        <p class="text-muted mb-0">No order items found.</p>
                        @endforelse

                        @else
                        <p class="text-muted mb-0">Order information is unavailable.</p>
                        @endif
                    </div>
                </div>

                {{-- Refund Processing History --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Refund Processing History</h5>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">

                            <div class="col-md-6">
                                <small class="text-muted d-block">Initiated At</small>
                                <strong>
                                    {{ $refund->initiated_at?->format('d M Y, h:i A') ?? 'N/A' }}
                                </strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Processed At</small>
                                <strong>
                                    {{ $refund->processed_at?->format('d M Y, h:i A') ?? 'N/A' }}
                                </strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Failed At</small>
                                <strong>
                                    {{ $refund->failed_at?->format('d M Y, h:i A') ?? 'N/A' }}
                                </strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Cancelled At</small>
                                <strong>
                                    {{ $refund->cancelled_at?->format('d M Y, h:i A') ?? 'N/A' }}
                                </strong>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted d-block">Provider Refund ID</small>
                                <strong>{{ $refund->provider_refund_id ?: 'N/A' }}</strong>
                            </div>

                        </div>
                    </div>
                </div>

            </div>

            {{-- Right Column --}}
            <div class="col-lg-4">

                {{-- Customer Information --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Customer Information</h5>
                    </div>

                    <div class="card-body">
                        @if($order && $order->user)

                        <h6 class="mb-1">{{ $order->user->name }}</h6>
                        <p class="text-muted mb-0">{{ $order->user->email }}</p>

                        @elseif($order)

                        <h6 class="mb-1">Guest Customer</h6>
                        <p class="text-muted mb-0">
                            {{ $order->shipping_phone ?? 'No phone available' }}
                        </p>

                        @else
                        <p class="text-muted mb-0">Customer information unavailable.</p>
                        @endif
                    </div>
                </div>

                {{-- Manual Refund Actions --}}
                @if($canManageManualRefund)
                <div class="card mb-4 border-warning">
                    <div class="card-header bg-warning-subtle">
                        <h5 class="mb-0">Manual Refund Actions</h5>
                    </div>

                    <div class="card-body">

                        <div class="alert alert-warning">
                            <strong>Important:</strong>
                            Confirm the refund only after the customer has actually received the money.
                        </div>

                        {{-- Confirm Refund --}}
                        <form method="POST"
                            action="{{ route('admin.refunds.confirm', $refund->id) }}"
                            onsubmit="return confirm('Have you actually returned the money to the customer? Confirm this refund?');">

                            @csrf

                            <div class="mb-3">
                                <label class="form-label">Refund Reference ID</label>
                                <input type="text"
                                    name="provider_refund_id"
                                    class="form-control"
                                    maxlength="150"
                                    value="{{ old('provider_refund_id') }}"
                                    placeholder="Optional transaction/reference ID">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Admin Notes</label>
                                <textarea name="notes"
                                    class="form-control"
                                    rows="3"
                                    maxlength="2000"
                                    placeholder="Refund processing details">{{ old('notes') }}</textarea>
                            </div>


                            <div class="form-check mb-3">
                                <input class="form-check-input"
                                    type="checkbox"
                                    name="confirmed"
                                    value="1"
                                    id="confirmRefund"
                                    required>

                                <label class="form-check-label" for="confirmRefund">
                                    I confirm that the refund money has actually been returned to the customer.
                                </label>
                            </div>


                            <button type="submit" class="btn btn-success w-100">
                                <i class="bx bx-check-circle me-1"></i>
                                Confirm Refund Processed
                            </button>
                        </form>

                        <hr>

                        {{-- Reject Refund --}}
                        <form method="POST"
                            action="{{ route('admin.refunds.reject', $refund->id) }}"
                            onsubmit="return confirm('Are you sure you want to reject this refund request?');">

                            @csrf

                            <div class="mb-3">
                                <label class="form-label">Rejection Reason</label>
                                <textarea name="reason"
                                    class="form-control"
                                    rows="3"
                                    required
                                    minlength="3"
                                    maxlength="2000"
                                    placeholder="Explain why this refund is being rejected">{{ old('reason') }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="bx bx-x-circle me-1"></i>
                                Reject Refund
                            </button>
                        </form>

                    </div>
                </div>
                @endif

                {{-- Provider Response --}}
                @if($refund->provider_response)
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Provider Response</h5>
                    </div>

                    <div class="card-body">
                        <pre class="small text-wrap mb-0">{{ json_encode($refund->provider_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                </div>
                @endif

                {{-- Metadata --}}
                @if($refund->metadata)
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Refund Metadata</h5>
                    </div>

                    <div class="card-body">
                        <pre class="small text-wrap mb-0">{{ json_encode($refund->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                </div>
                @endif

            </div>

        </div>

    </div>
</div>

@endsection