@extends('layouts.admin.app')

@section('title', 'Customer Details')

@section('content')

<div class="page-wrapper">
    <div class="page-content">

        @php
        $profile = $customer->customerProfile;
        @endphp

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
            <div>
                <h4 class="mb-1">Customer Details</h4>
                <p class="text-secondary mb-0">
                    View customer profile, addresses and order history.
                </p>
            </div>

            <div class="d-flex align-items-center flex-wrap gap-2">

                @can('customers.edit')
                <a href="{{ route('admin.customers.edit', $customer->id) }}"
                    class="btn btn-primary">
                    <i class="bx bx-edit me-1"></i>
                    Edit Customer
                </a>
                @endcan

                @can('customers.manage')
                @if($profile)

                @if(
                $profile->status &&
                in_array($profile->password_setup_status, ['pending', 'sent'], true)
                )
                <form action="{{ route('admin.customers.resend-invitation', $customer->id) }}"
                    method="POST"
                    onsubmit="return confirm('Send a password setup invitation to {{ $customer->email }}?');">
                    @csrf

                    <button type="submit" class="btn btn-info">
                        <i class="bx bx-envelope me-1"></i>

                        {{ $profile->password_setup_status === 'sent'
                                ? 'Resend Setup Email'
                                : 'Send Setup Email' }}
                    </button>
                </form>
                @endif

                @if($profile->status)
                <form action="{{ route('admin.customers.destroy', $customer->id) }}"
                    method="POST"
                    onsubmit="return confirm('Are you sure you want to deactivate this customer?');">
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn btn-danger">
                        <i class="bx bx-user-x me-1"></i>
                        Deactivate
                    </button>
                </form>
                @else
                <form action="{{ route('admin.customers.activate', $customer->id) }}"
                    method="POST"
                    onsubmit="return confirm('Are you sure you want to reactivate this customer?');">
                    @csrf

                    <button type="submit" class="btn btn-success">
                        <i class="bx bx-user-check me-1"></i>
                        Reactivate
                    </button>
                </form>
                @endif

                @endif
                @endcan

                <a href="{{ route('admin.customers.index') }}"
                    class="btn btn-light">
                    <i class="bx bx-arrow-back me-1"></i>
                    Back to Customers
                </a>

            </div>
        </div>

        {{-- Customer Profile --}}

        <div class="card radius-10">
            <div class="card-body">
                <div class="d-flex align-items-center flex-wrap gap-3">

                    <div class="flex-shrink-0">
                        @if($profile?->gender === 'male')
                        <img
                            src="{{ asset('images/avatars/male.png') }}"
                            alt="Male Customer Avatar"
                            width="90"
                            height="90"
                            class="rounded-circle border"
                            style="object-fit: cover;">
                        @elseif($profile?->gender === 'female')
                        <img
                            src="{{ asset('images/avatars/female.png') }}"
                            alt="Female Customer Avatar"
                            width="90"
                            height="90"
                            class="rounded-circle border"
                            style="object-fit: cover;">
                        @else
                        <div class="widgets-icons bg-light-primary text-primary">
                            <i class="bx bx-user fs-3"></i>
                        </div>
                        @endif
                    </div>

                    <div class="flex-grow-1">
                        <h4 class="mb-1">
                            {{ $profile?->full_name ?: $customer->name }}
                        </h4>

                        <p class="text-secondary mb-1">
                            {{ $customer->email }}
                        </p>

                        <small class="text-secondary">
                            Customer Code:
                            {{ $profile?->customer_code ?? 'N/A' }}
                        </small>
                    </div>

                    <div>
                        @if($profile?->status)
                        <span class="badge bg-light-success text-success">
                            Active
                        </span>
                        @elseif($profile)
                        <span class="badge bg-light-danger text-danger">
                            Inactive
                        </span>
                        @else
                        <span class="badge bg-light-warning text-warning">
                            Profile Missing
                        </span>
                        @endif
                    </div>

                </div>
            </div>
        </div>

        {{-- Deactivation Information --}}

        @if($profile && ($profile->deactivated_at || $profile->deactivation_source))
        <div class="card radius-10">
            <div class="card-header bg-transparent">
                <h5 class="mb-0">
                    <i class="bx bx-history me-1"></i>
                    Deactivation Information
                </h5>
            </div>

            <div class="card-body">
                <div class="row">

                    <div class="col-md-4 mb-3">
                        <small class="text-secondary">Deactivated By</small>
                        <div class="fw-semibold">
                            @if($profile->deactivation_source === 'customer')
                            <span class="badge bg-light-info text-info">
                                Customer
                            </span>
                            @elseif($profile->deactivation_source === 'admin')
                            <span class="badge bg-light-primary text-primary">
                                Admin
                            </span>
                            @else
                            N/A
                            @endif
                        </div>
                    </div>

                    <div class="col-md-4 mb-3">
                        <small class="text-secondary">Deactivation Date</small>
                        <div class="fw-semibold">
                            {{ $profile->deactivated_at?->format('d M Y, h:i A') ?? 'N/A' }}
                        </div>
                    </div>

                    <div class="col-md-4 mb-3">
                        <small class="text-secondary">Current Account Status</small>
                        <div class="fw-semibold">
                            @if($profile->status)
                            <span class="badge bg-light-success text-success">
                                Active
                            </span>
                            @else
                            <span class="badge bg-light-danger text-danger">
                                Inactive
                            </span>
                            @endif
                        </div>
                    </div>

                </div>

                @if($profile->status)
                <div class="alert alert-light border mb-0">
                    <i class="bx bx-info-circle me-1"></i>
                    This account has been reactivated. The information above represents its last recorded deactivation.
                </div>
                @else
                <div class="alert alert-light border mb-0">
                    <i class="bx bx-info-circle me-1"></i>
                    This customer account is currently inactive. Customer history and related records are retained.
                </div>
                @endif
            </div>
        </div>
        @endif

        {{-- Customer Statistics --}}

        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4">

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <p class="text-secondary mb-1">Total Orders</p>
                        <h4 class="mb-0">
                            {{ number_format($customer->orders->count()) }}
                        </h4>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <p class="text-secondary mb-1">Total Paid</p>
                        <h4 class="mb-0">
                            ৳{{ number_format($totalPaid, 2) }}
                        </h4>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <p class="text-secondary mb-1">Total Refunded</p>
                        <h4 class="mb-0">
                            ৳{{ number_format($totalRefunded, 2) }}
                        </h4>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <p class="text-secondary mb-1">Net Spent</p>
                        <h4 class="mb-0">
                            ৳{{ number_format($netSpent, 2) }}
                        </h4>
                    </div>
                </div>
            </div>

        </div>

        <div class="row">

            {{-- Personal Information --}}

            <div class="col-xl-6">
                <div class="card radius-10 h-100">

                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">
                            <i class="bx bx-user me-1"></i>
                            Personal Information
                        </h5>
                    </div>

                    <div class="card-body">

                        <div class="mb-3">
                            <small class="text-secondary">Full Name</small>
                            <div class="fw-semibold">
                                {{ $profile?->full_name ?: $customer->name }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-secondary">Email Address</small>
                            <div class="fw-semibold">
                                {{ $customer->email }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-secondary">Phone</small>
                            <div class="fw-semibold">
                                {{ $profile?->phone ?? 'N/A' }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-secondary">Alternate Phone</small>
                            <div class="fw-semibold">
                                {{ $profile?->alternate_phone ?? 'N/A' }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-secondary">Date of Birth</small>
                            <div class="fw-semibold">
                                {{ $profile?->date_of_birth?->format('d M Y') ?? 'N/A' }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-secondary">Gender</small>
                            <div class="fw-semibold">
                                {{ $profile?->gender ? ucfirst($profile->gender) : 'N/A' }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-secondary">Company</small>
                            <div class="fw-semibold">
                                {{ $profile?->company_name ?? 'N/A' }}
                            </div>
                        </div>

                        <div>
                            <small class="text-secondary">Registered On</small>
                            <div class="fw-semibold">
                                {{ $customer->created_at?->format('d M Y, h:i A') ?? 'N/A' }}
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            {{-- Customer Addresses --}}

            <div class="col-xl-6">
                <div class="card radius-10 h-100">

                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">
                            <i class="bx bx-map me-1"></i>
                            Customer Addresses
                        </h5>
                    </div>

                    <div class="card-body">

                        @forelse($customer->addresses->where('status', true) as $address)

                        <div class="border rounded p-3 mb-3">

                            <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                                <h6 class="mb-0">
                                    {{ $address->label ?: 'Address' }}
                                </h6>

                                <div class="d-flex flex-wrap gap-1">
                                    @if($address->is_default_shipping)
                                    <span class="badge bg-light-primary text-primary">
                                        Default Shipping
                                    </span>
                                    @endif

                                    @if($address->is_default_billing)
                                    <span class="badge bg-light-success text-success">
                                        Default Billing
                                    </span>
                                    @endif
                                </div>
                            </div>

                            <div class="fw-semibold">
                                {{ $address->full_name }}
                            </div>

                            <div class="text-secondary small mb-2">
                                {{ $address->full_address }}
                            </div>

                            <div class="small">
                                <i class="bx bx-phone me-1"></i>
                                {{ $address->phone }}
                            </div>

                        </div>

                        @empty

                        <div class="text-center py-5">
                            <i class="bx bx-map-pin fs-1 text-secondary"></i>
                            <h6 class="mt-2">No Saved Addresses</h6>
                            <p class="text-secondary mb-0">
                                This customer has no active saved addresses.
                            </p>
                        </div>

                        @endforelse

                    </div>
                </div>
            </div>

        </div>

        {{-- Marketing Preferences --}}

        <div class="card radius-10">

            <div class="card-header bg-transparent">
                <h5 class="mb-0">
                    <i class="bx bx-envelope me-1"></i>
                    Marketing Preferences & Notes
                </h5>
            </div>

            <div class="card-body">

                <div class="row">

                    <div class="col-md-4 mb-3">
                        <small class="text-secondary">Email Marketing</small>
                        <div>
                            @if($profile?->marketing_email_opt_in)
                            <span class="badge bg-light-success text-success">Subscribed</span>
                            @else
                            <span class="badge bg-light-secondary text-secondary">Not Subscribed</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-4 mb-3">
                        <small class="text-secondary">SMS Marketing</small>
                        <div>
                            @if($profile?->marketing_sms_opt_in)
                            <span class="badge bg-light-success text-success">Subscribed</span>
                            @else
                            <span class="badge bg-light-secondary text-secondary">Not Subscribed</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-4 mb-3">
                        <small class="text-secondary">Last Order</small>
                        <div class="fw-semibold">
                            {{ $profile?->last_order_at?->format('d M Y, h:i A') ?? 'No Orders Yet' }}
                        </div>
                    </div>

                </div>

                <hr>

                <small class="text-secondary">Admin Notes</small>

                <p class="mb-0">
                    {{ $profile?->notes ?: 'No notes available.' }}
                </p>

            </div>
        </div>

        {{-- Order History --}}

        <div class="card radius-10">

            <div class="card-header bg-transparent">
                <h5 class="mb-0">
                    <i class="bx bx-package me-1"></i>
                    Order History
                </h5>
            </div>

            <div class="card-body">

                <div class="table-responsive">

                    <table class="table table-striped table-hover align-middle">

                        <thead>
                            <tr>
                                <th>Order Number</th>
                                <th>Date</th>
                                <th>Order Status</th>
                                <th>Payment Status</th>
                                <th>Order Total</th>
                                <th>Paid</th>
                                <th>Refunded</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($customer->orders as $order)

                            @php
                            $paid = $order->payments
                            ->where('status', 'paid')
                            ->sum('amount');

                            $refunded = $order->refunds
                            ->where('status', 'processed')
                            ->sum('amount');
                            @endphp

                            <tr>

                                <td class="fw-semibold">
                                    {{ $order->order_number }}
                                </td>

                                <td>
                                    {{ $order->created_at?->format('d M Y') }}
                                </td>

                                <td>
                                    {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                </td>

                                <td>
                                    {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
                                </td>

                                <td>
                                    ৳{{ number_format((float) $order->grand_total, 2) }}
                                </td>

                                <td>
                                    ৳{{ number_format((float) $paid, 2) }}
                                </td>

                                <td>
                                    ৳{{ number_format((float) $refunded, 2) }}
                                </td>

                            </tr>

                            @empty

                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="bx bx-package fs-1 text-secondary"></i>
                                    <h6 class="mt-2">No Orders Found</h6>
                                    <p class="text-secondary mb-0">
                                        This customer has not placed any orders yet.
                                    </p>
                                </td>
                            </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>
        </div>

    </div>
</div>

@endsection