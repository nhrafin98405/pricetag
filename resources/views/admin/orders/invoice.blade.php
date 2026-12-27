@extends('layouts.admin.app')

@section('content')

@php
$currency = $order->currency ?: 'BDT';

$money = fn ($amount) => $currency . ' ' . number_format((float) $amount, 2);

$discountBreakdown = is_array($order->discount_breakdown)
? $order->discount_breakdown
: [];

$discountMethod = $discountBreakdown['method'] ?? 'none';
$discountAmount = (float) $order->discount_total;

$couponUsage = $order->couponUsages
->first(fn ($usage) => $usage->status === 'applied');

$hasDiscountDetails = $discountMethod !== 'none' && $discountAmount > 0;

$customerName = $order->customer_name
?: trim(($order->user?->first_name ?? '') . ' ' . ($order->user?->last_name ?? ''));

$billingName = trim(($order->billing_first_name ?? '') . ' ' . ($order->billing_last_name ?? ''));

$billingAddress = collect([
$order->billing_address_line_1,
$order->billing_address_line_2,
$order->billing_area,
$order->billing_city,
$order->billing_state,
$order->billing_postal_code,
$order->billing_country,
])->filter()->implode(', ');

$shippingName = trim(($order->shipping_first_name ?? '') . ' ' . ($order->shipping_last_name ?? ''));

$shippingAddress = collect([
$order->shipping_address_line_1,
$order->shipping_address_line_2,
$order->shipping_area,
$order->shipping_city,
$order->shipping_state,
$order->shipping_postal_code,
$order->shipping_country,
])->filter()->implode(', ');

$businessName = $businessName ?? config('app.name', 'PriceTag');
$businessUrl = $businessUrl ?? config('app.url');
@endphp

<div class="page-wrapper">
    <div class="page-content">

        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Orders</div>

            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.orders.index') }}">
                                <i class="bx bx-home-alt"></i>
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.orders.show', $order) }}">Order Details</a>
                        </li>
                        <li class="breadcrumb-item active">Invoice</li>
                    </ol>
                </nav>
            </div>

            <div class="ms-auto hidden-print">
                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-light">
                    <i class="bx bx-arrow-back me-1"></i> Back to Order
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">

                <div id="invoice">

                    <div class="toolbar hidden-print">
                        <div class="text-end">
                            <button type="button" class="btn btn-dark" onclick="window.print()">
                                <i class="bx bx-printer"></i> Print / Save PDF
                            </button>
                        </div>
                        <hr>
                    </div>

                    <div class="invoice overflow-auto">

                        <div style="min-width: 600px">

                            {{-- Invoice Header --}}
                            <header>
                                <div class="row">
                                    <div class="col">
                                        <h2 class="name mb-0">
                                            {{ $businessName }}
                                        </h2>

                                        <div class="mt-2">
                                            {{ $businessUrl }}
                                        </div>
                                    </div>

                                    <div class="col company-details">
                                        <h2 class="name">
                                            {{ $businessName }}
                                        </h2>

                                        <div>Official Order Invoice</div>
                                    </div>
                                </div>
                            </header>

                            <main>

                                {{-- Customer and Invoice Information --}}
                                <div class="row contacts">

                                    <div class="col invoice-to">

                                        <div class="text-gray-light">INVOICE TO:</div>

                                        <h2 class="to">
                                            {{ $customerName ?: 'Customer' }}
                                        </h2>

                                        <div class="address">
                                            {{ $billingAddress ?: 'Billing address not available' }}
                                        </div>

                                        @if($order->customer_phone)
                                        <div>{{ $order->customer_phone }}</div>
                                        @endif

                                        <div class="email">
                                            {{ $order->customer_email ?: $order->user?->email }}
                                        </div>

                                        @if($shippingAddress)
                                        <div class="mt-3">
                                            <strong>Shipping Address:</strong>
                                            <br>
                                            {{ $shippingName ?: $customerName }}
                                            <br>
                                            {{ $shippingAddress }}
                                        </div>
                                        @endif

                                    </div>

                                    <div class="col invoice-details">

                                        <h1 class="invoice-id">
                                            INVOICE
                                        </h1>

                                        <div class="date">
                                            <strong>Invoice No:</strong>
                                            {{ $invoiceNumber }}
                                        </div>

                                        <div class="date">
                                            <strong>Order No:</strong>
                                            {{ $order->order_number }}
                                        </div>

                                        <div class="date">
                                            <strong>Date:</strong>
                                            {{ $order->placed_at?->format('d/m/Y') ?? $order->created_at?->format('d/m/Y') }}
                                        </div>

                                        <div class="date">
                                            <strong>Status:</strong>
                                            {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                        </div>

                                    </div>

                                </div>

                                {{-- Product Table --}}
                                <table>

                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th class="text-left">DESCRIPTION</th>
                                            <th class="text-right">UNIT PRICE</th>
                                            <th class="text-right">QTY</th>
                                            <th class="text-right">TOTAL</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        @forelse($order->items as $index => $item)
                                        <tr>
                                            <td class="no">
                                                {{ $index + 1 }}
                                            </td>

                                            <td class="text-left">
                                                <h3>{{ $item->product_name }}</h3>

                                                @if($item->variant_name)
                                                <div>Variant: {{ $item->variant_name }}</div>
                                                @endif

                                                @if($item->product_sku || $item->variant_sku)
                                                <div>SKU: {{ $item->product_sku ?: $item->variant_sku }}</div>
                                                @endif
                                            </td>

                                            <td class="unit">
                                                {{ $money($item->unit_price) }}
                                            </td>

                                            <td class="qty">
                                                {{ $item->quantity }}
                                            </td>

                                            <td class="total">
                                                {{ $money($item->line_total) }}
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="5" class="text-center">
                                                No order items found.
                                            </td>
                                        </tr>
                                        @endforelse

                                    </tbody>

                                    {{-- Totals --}}
                                    <tfoot>

                                        <tr>
                                            <td colspan="2"></td>
                                            <td colspan="2">SUBTOTAL</td>
                                            <td>{{ $money($order->subtotal) }}</td>
                                        </tr>

                                        @if($hasDiscountDetails)
                                        <tr>
                                            <td colspan="2"></td>
                                            <td colspan="2">
                                                {{ ucfirst($discountMethod) }} Discount
                                            </td>
                                            <td>-{{ $money($discountAmount) }}</td>
                                        </tr>
                                        @endif

                                        @if((float) $order->shipping_total > 0)
                                        <tr>
                                            <td colspan="2"></td>
                                            <td colspan="2">SHIPPING</td>
                                            <td>{{ $money($order->shipping_total) }}</td>
                                        </tr>
                                        @endif

                                        @if((float) $order->tax_total > 0)
                                        <tr>
                                            <td colspan="2"></td>
                                            <td colspan="2">INCLUDED TAX</td>
                                            <td>{{ $money($order->tax_total) }}</td>
                                        </tr>
                                        @endif

                                        <tr>
                                            <td colspan="2"></td>
                                            <td colspan="2">GRAND TOTAL</td>
                                            <td>{{ $money($order->grand_total) }}</td>
                                        </tr>

                                    </tfoot>

                                </table>

                                {{-- Discount Information --}}
                                @if($hasDiscountDetails)
                                <div class="notices">

                                    <div>DISCOUNT DETAILS:</div>

                                    <div class="notice">

                                        @if($discountMethod === 'coupon')
                                        Coupon:
                                        {{ $couponUsage?->coupon?->name ?? 'Coupon Discount' }}
                                        ({{ $couponUsage?->coupon_code ?? $order->coupon_code ?? 'N/A' }})

                                        @elseif($discountMethod === 'automatic')
                                        Automatic Discount:
                                        {{ $discountBreakdown['automatic_discount_name'] ?? $discountBreakdown['name'] ?? 'Automatic Discount' }}

                                        @elseif($discountMethod === 'membership')
                                        Membership:
                                        {{ $discountBreakdown['membership_tier_name'] ?? $discountBreakdown['tier_name'] ?? 'Membership Discount' }}
                                        @endif

                                        <br>
                                        Discount Amount: {{ $money($discountAmount) }}

                                    </div>
                                </div>
                                @endif

                                <div class="thanks">
                                    Thank you!
                                </div>

                                @if($order->customer_note)
                                <div class="notices">
                                    <div>CUSTOMER NOTE:</div>
                                    <div class="notice">
                                        {{ $order->customer_note }}
                                    </div>
                                </div>
                                @endif

                                {{-- Payment Information --}}
                                <div class="mt-4">
                                    <strong>PAYMENT STATUS:</strong>
                                    {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}

                                    @if($order->payments->isNotEmpty())
                                    @foreach($order->payments as $payment)
                                    <div class="mt-2">
                                        {{ ucfirst(str_replace('_', ' ', $payment->method ?: $payment->provider)) }}
                                        -
                                        {{ $money($payment->amount) }}
                                        -
                                        {{ ucfirst($payment->status) }}

                                        @if($payment->transaction_id ?: $payment->provider_transaction_id)
                                        (Ref:
                                        {{ $payment->transaction_id ?: $payment->provider_transaction_id }})
                                        @endif
                                    </div>
                                    @endforeach
                                    @else
                                    <div>No payment transaction recorded yet.</div>
                                    @endif
                                </div>

                            </main>

                            <footer>
                                Invoice was created on a computer and is valid without the signature and seal.
                            </footer>

                        </div>

                        {{-- Keep the original template's trailing div --}}
                        <div></div>

                    </div>

                </div>

            </div>
        </div>

    </div>
</div>

@endsection