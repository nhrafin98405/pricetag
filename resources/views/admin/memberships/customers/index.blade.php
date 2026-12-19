@extends('layouts.admin.app')

@section('title', 'Customer Memberships')

@section('content')

@php
$canCreateMembership = auth()->user()?->can('memberships.create') ?? false;
$canEditMembership = auth()->user()?->can('memberships.edit') ?? false;
@endphp

<div class="page-wrapper">
    <div class="page-content">

        {{-- Breadcrumb --}}
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Membership</div>

            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.dashboard') }}">
                                <i class="bx bx-home-alt"></i>
                            </a>
                        </li>
                        <li class="breadcrumb-item active">
                            Customer Memberships
                        </li>
                    </ol>
                </nav>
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

        {{-- Page Header --}}
        <div class="mb-4">
            <h4 class="mb-1">Customer Memberships</h4>
            <p class="mb-0 text-secondary">
                Assign, manage, renew and monitor customer membership plans.
            </p>
        </div>

        {{-- Summary Cards --}}
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5">

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Total</p>
                                <h4 class="my-1">{{ number_format($totalCustomers) }}</h4>
                            </div>
                            <div class="widgets-icons bg-light-primary text-primary ms-auto">
                                <i class="bx bx-group"></i>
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
                                <p class="mb-1 text-secondary">Active</p>
                                <h4 class="my-1">{{ number_format($activeCustomers) }}</h4>
                            </div>
                            <div class="widgets-icons bg-light-success text-success ms-auto">
                                <i class="bx bx-user-check"></i>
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
                                <p class="mb-1 text-secondary">Inactive</p>
                                <h4 class="my-1">{{ number_format($inactiveCustomers) }}</h4>
                            </div>
                            <div class="widgets-icons bg-light-danger text-danger ms-auto">
                                <i class="bx bx-user-x"></i>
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
                                <p class="mb-1 text-secondary">Assigned</p>
                                <h4 class="my-1">{{ number_format($assignedCustomers) }}</h4>
                            </div>
                            <div class="widgets-icons bg-light-info text-info ms-auto">
                                <i class="bx bx-award"></i>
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
                                <p class="mb-1 text-secondary">Unassigned</p>
                                <h4 class="my-1">{{ number_format($unassignedCustomers) }}</h4>
                            </div>
                            <div class="widgets-icons bg-light-warning text-warning ms-auto">
                                <i class="bx bx-user-plus"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- Customer Membership List --}}
        <div class="card radius-10">

            <div class="card-header bg-transparent">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="mb-0">Customer Membership List</h5>

                    <span class="text-secondary">
                        {{ $customers->total() }} customer(s) found
                    </span>
                </div>
            </div>

            <div class="card-body">

                {{-- Search and Filters --}}
                <form action="{{ route('admin.customer-memberships.index') }}"
                    method="GET"
                    class="row g-3 mb-4 align-items-end">

                    <div class="col-lg-3">
                        <label class="form-label">Search Customers</label>
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            value="{{ request('search') }}"
                            placeholder="Name, email, code or phone">
                    </div>

                    <div class="col-lg-2">
                        <label class="form-label">Account Status</label>
                        <select name="customer_status" class="form-select">
                            <option value="">All Accounts</option>
                            <option value="active" @selected(request('customer_status')==='active' )>
                                Active
                            </option>
                            <option value="inactive" @selected(request('customer_status')==='inactive' )>
                                Inactive
                            </option>
                        </select>
                    </div>

                    <div class="col-lg-2">
                        <label class="form-label">Membership Status</label>
                        <select name="membership_status" class="form-select">
                            <option value="">All Memberships</option>
                            <option value="unassigned" @selected(request('membership_status')==='unassigned' )>
                                Unassigned
                            </option>
                            <option value="active" @selected(request('membership_status')==='active' )>
                                Active
                            </option>
                            <option value="expired" @selected(request('membership_status')==='expired' )>
                                Expired
                            </option>
                            <option value="suspended" @selected(request('membership_status')==='suspended' )>
                                Suspended
                            </option>
                            <option value="cancelled" @selected(request('membership_status')==='cancelled' )>
                                Cancelled
                            </option>
                        </select>
                    </div>

                    <div class="col-lg-2">
                        <label class="form-label">Membership Tier</label>
                        <select name="tier_id" class="form-select">
                            <option value="">All Tiers</option>
                            @foreach($tiers as $tier)
                            <option value="{{ $tier->id }}"
                                @selected((string) request('tier_id')===(string) $tier->id)>
                                {{ $tier->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-2">
                        <label class="form-label">Membership Opt-in</label>
                        <select name="membership_opt_in" class="form-select">
                            <option value="">All Customers</option>
                            <option value="yes" @selected(request('membership_opt_in')==='yes' )>
                                Opted In
                            </option>
                            <option value="no" @selected(request('membership_opt_in')==='no' )>
                                Opted Out
                            </option>
                        </select>
                    </div>

                    {{-- Search and Reset Buttons --}}
                    <div class="col-12 d-flex justify-content-end gap-2">

                        <button type="submit" class="btn btn-primary">
                            <i class="bx bx-search me-1"></i>
                            Search
                        </button>

                        <a href="{{ route('admin.customer-memberships.index') }}"
                            class="btn btn-light border"
                            title="Reset Filters">
                            <i class="bx bx-reset me-1"></i>
                            Reset
                        </a>

                    </div>

                </form>

                {{-- Customer Table --}}
                <div class="table-responsive">

                    <table class="table table-striped table-hover align-middle">

                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Customer</th>
                                <th>Customer Code</th>
                                <th>Account</th>
                                <th>Membership Tier</th>
                                <th>Membership Status</th>
                                <th>Expires At</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($customers as $customer)

                            @php
                            $profile = $customer->customerProfile;
                            $membership = $customer->membership;

                            $isCustomerActive = $profile
                            && $profile->status
                            && !$profile->trashed();

                            $isMembershipOptedIn = (bool) ($profile?->membership_opt_in ?? false);

                            $membershipStatus = 'unassigned';

                            if ($membership) {
                            $membershipStatus = $membership->status;

                            if (
                            $membership->status === \App\Models\CustomerMembership::STATUS_ACTIVE
                            && $membership->expires_at
                            && $membership->expires_at->isPast()
                            ) {
                            $membershipStatus = \App\Models\CustomerMembership::STATUS_EXPIRED;
                            }
                            }

                            $membershipBadge = match ($membershipStatus) {
                            \App\Models\CustomerMembership::STATUS_ACTIVE => 'success',
                            \App\Models\CustomerMembership::STATUS_EXPIRED => 'warning',
                            \App\Models\CustomerMembership::STATUS_SUSPENDED => 'info',
                            \App\Models\CustomerMembership::STATUS_CANCELLED => 'danger',
                            default => 'secondary',
                            };

                            $canAssign = (
                            !$membership
                            || $membershipStatus === \App\Models\CustomerMembership::STATUS_CANCELLED
                            )
                            && $isCustomerActive
                            && $isMembershipOptedIn
                            && $canCreateMembership;

                            $canChange = $membership
                            && $membershipStatus === \App\Models\CustomerMembership::STATUS_ACTIVE
                            && $isCustomerActive
                            && $isMembershipOptedIn
                            && $canEditMembership;

                            $canRenew = $membership
                            && in_array($membershipStatus, [
                            \App\Models\CustomerMembership::STATUS_ACTIVE,
                            \App\Models\CustomerMembership::STATUS_EXPIRED,
                            ], true)
                            && $isCustomerActive
                            && $isMembershipOptedIn
                            && $canEditMembership;

                            $canSuspend = $membership
                            && $membershipStatus === \App\Models\CustomerMembership::STATUS_ACTIVE
                            && $canEditMembership;

                            $canReactivate = $membership
                            && $membershipStatus === \App\Models\CustomerMembership::STATUS_SUSPENDED
                            && $isCustomerActive
                            && $isMembershipOptedIn
                            && $canEditMembership;

                            $canCancel = $membership
                            && $membershipStatus !== \App\Models\CustomerMembership::STATUS_CANCELLED
                            && $canEditMembership;

                            $hasMembershipActions = $canAssign
                            || $canChange
                            || $canRenew
                            || $canSuspend
                            || $canReactivate
                            || $canCancel;
                            @endphp

                            <tr>

                                <td>
                                    {{ $customers->firstItem() + $loop->index }}
                                </td>

                                {{-- Customer --}}
                                <td>
                                    <div class="d-flex align-items-center gap-2">

                                        <div class="flex-shrink-0 d-flex align-items-center justify-content-center"
                                            style="width: 45px; height: 45px;">

                                            @if($profile?->gender === 'male')
                                            <img
                                                src="{{ asset('images/avatars/male.png') }}"
                                                alt="Male Customer Avatar"
                                                width="45"
                                                height="45"
                                                class="rounded-circle border"
                                                style="object-fit: cover;">

                                            @elseif($profile?->gender === 'female')
                                            <img
                                                src="{{ asset('images/avatars/female.png') }}"
                                                alt="Female Customer Avatar"
                                                width="45"
                                                height="45"
                                                class="rounded-circle border"
                                                style="object-fit: cover;">

                                            @else
                                            <div class="widgets-icons bg-light-primary text-primary m-0"
                                                style="width: 45px; height: 45px; min-width: 45px;">
                                                <i class="bx bx-user"></i>
                                            </div>
                                            @endif

                                        </div>

                                        <div>
                                            <h6 class="mb-1">
                                                {{ $profile?->full_name ?: $customer->name }}
                                            </h6>

                                            <small class="text-secondary">
                                                {{ $customer->email }}
                                            </small>
                                        </div>

                                    </div>
                                </td>

                                {{-- Customer Code --}}
                                <td>
                                    <span class="fw-semibold">
                                        {{ $profile?->customer_code ?? 'N/A' }}
                                    </span>
                                </td>

                                {{-- Account Status and Membership Opt-in --}}
                                <td>
                                    @if($isCustomerActive)
                                    <span class="badge bg-light-success text-success">
                                        Active
                                    </span>
                                    @else
                                    <span class="badge bg-light-danger text-danger">
                                        Inactive
                                    </span>
                                    @endif

                                    <div class="mt-1">
                                        @if($isMembershipOptedIn)
                                        <span class="badge bg-light-success text-success">
                                            Opted In
                                        </span>
                                        @else
                                        <span class="badge bg-light-warning text-warning">
                                            Opted Out
                                        </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Membership Tier --}}
                                <td>
                                    @if($membership?->membershipTier)
                                    <span class="fw-semibold">
                                        {{ $membership->membershipTier->name }}
                                    </span>
                                    @elseif($membership)
                                    <span class="text-secondary">Tier unavailable</span>
                                    @else
                                    <span class="text-secondary">Not Assigned</span>
                                    @endif
                                </td>

                                {{-- Membership Status --}}
                                <td>
                                    <span class="badge bg-light-{{ $membershipBadge }} text-{{ $membershipBadge }}">
                                        {{ ucfirst($membershipStatus) }}
                                    </span>
                                </td>

                                {{-- Expiry --}}
                                <td>
                                    @if($membership?->expires_at)
                                    <span>
                                        {{ $membership->expires_at->format('d M Y, h:i A') }}
                                    </span>

                                    @if($membershipStatus === \App\Models\CustomerMembership::STATUS_EXPIRED)
                                    <div>
                                        <small class="text-danger">Expired</small>
                                    </div>
                                    @endif

                                    @elseif($membership)
                                    <span class="text-success">Unlimited</span>
                                    @else
                                    <span class="text-secondary">N/A</span>
                                    @endif
                                </td>

                                {{-- Actions --}}
                                <td class="text-center">

                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">

                                        @can('memberships.view')
                                        <a href="{{ route('admin.customer-memberships.history', $customer) }}"
                                            class="btn btn-sm btn-light"
                                            title="Membership History">
                                            <i class="bx bx-history"></i>
                                        </a>
                                        @endcan

                                        @if($hasMembershipActions)
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#membershipActionModal{{ $customer->id }}"
                                            title="Manage Membership">
                                            <i class="bx bx-cog"></i>
                                        </button>
                                        @endif

                                    </div>

                                </td>

                            </tr>

                            @empty

                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="bx bx-award fs-1 text-secondary"></i>
                                    <h6 class="mt-2">No Customers Found</h6>
                                    <p class="text-secondary mb-0">
                                        No customers match your current search or filters.
                                    </p>
                                </td>
                            </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                {{-- Pagination --}}
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">

                    <div class="text-secondary">
                        Showing
                        {{ $customers->firstItem() ?? 0 }}
                        to
                        {{ $customers->lastItem() ?? 0 }}
                        of
                        {{ $customers->total() }}
                        customers
                    </div>

                    {{ $customers->links() }}

                </div>

            </div>
        </div>

        {{-- Membership Action Modals --}}
        @foreach($customers as $customer)

        @php
        $profile = $customer->customerProfile;
        $membership = $customer->membership;

        $isCustomerActive = $profile
        && $profile->status
        && !$profile->trashed();

        $isMembershipOptedIn = (bool) ($profile?->membership_opt_in ?? false);

        $membershipStatus = $membership?->status ?? 'unassigned';

        if (
        $membership
        && $membership->status === \App\Models\CustomerMembership::STATUS_ACTIVE
        && $membership->expires_at
        && $membership->expires_at->isPast()
        ) {
        $membershipStatus = \App\Models\CustomerMembership::STATUS_EXPIRED;
        }

        $canAssign = (
        !$membership
        || $membershipStatus === \App\Models\CustomerMembership::STATUS_CANCELLED
        )
        && $isCustomerActive
        && $isMembershipOptedIn
        && $canCreateMembership;

        $canChange = $membership
        && $membershipStatus === \App\Models\CustomerMembership::STATUS_ACTIVE
        && $isCustomerActive
        && $isMembershipOptedIn
        && $canEditMembership;

        $canRenew = $membership
        && in_array($membershipStatus, [
        \App\Models\CustomerMembership::STATUS_ACTIVE,
        \App\Models\CustomerMembership::STATUS_EXPIRED,
        ], true)
        && $isCustomerActive
        && $isMembershipOptedIn
        && $canEditMembership;

        $canSuspend = $membership
        && $membershipStatus === \App\Models\CustomerMembership::STATUS_ACTIVE
        && $canEditMembership;

        $canReactivate = $membership
        && $membershipStatus === \App\Models\CustomerMembership::STATUS_SUSPENDED
        && $isCustomerActive
        && $isMembershipOptedIn
        && $canEditMembership;

        $canCancel = $membership
        && $membershipStatus !== \App\Models\CustomerMembership::STATUS_CANCELLED
        && $canEditMembership;

        $hasMembershipActions = $canAssign
        || $canChange
        || $canRenew
        || $canSuspend
        || $canReactivate
        || $canCancel;
        @endphp

        @if($hasMembershipActions)

        <div class="modal fade"
            id="membershipActionModal{{ $customer->id }}"
            tabindex="-1"
            aria-labelledby="membershipActionModalLabel{{ $customer->id }}"
            aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">

                    {{-- Modal Header --}}
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title"
                                id="membershipActionModalLabel{{ $customer->id }}">
                                Manage Membership
                            </h5>

                            <small class="text-secondary">
                                {{ $profile?->full_name ?: $customer->name }}
                                ({{ $profile?->customer_code ?? 'N/A' }})
                            </small>
                        </div>

                        <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>

                    {{-- Modal Body --}}
                    <div class="modal-body">

                        @if(!$isCustomerActive)
                        <div class="alert alert-warning">
                            <i class="bx bx-info-circle me-1"></i>
                            This customer account is inactive.
                            Assign, change tier, renew and reactivate
                            actions are unavailable.
                        </div>
                        @endif

                        @if(!$isMembershipOptedIn)
                        <div class="alert alert-warning">
                            <i class="bx bx-info-circle me-1"></i>

                            <strong>Membership Opt-in Disabled.</strong>

                            This customer has not enabled Membership Opt-in.
                            New assignments, tier changes, renewals and reactivations
                            are unavailable until the customer opts in again.

                            Existing membership will not be cancelled automatically.
                            Suspend and Cancel actions remain available.
                        </div>
                        @endif

                        {{-- Assign Membership --}}
                        @if($canAssign)
                        <div class="border rounded p-3 mb-3">
                            <h6 class="mb-3">Assign Membership</h6>

                            <form method="POST"
                                action="{{ route('admin.customer-memberships.assign', $customer) }}">
                                @csrf

                                <div class="mb-3">
                                    <label class="form-label">Membership Tier</label>

                                    <select name="tier_id" class="form-select" required>
                                        <option value="">Select Membership Tier</option>

                                        @foreach($tiers as $tier)
                                        <option value="{{ $tier->id }}">
                                            {{ $tier->name }}

                                            @if($tier->validity_months !== null)
                                            ({{ $tier->validity_months }}
                                            {{ $tier->validity_months === 1 ? 'Month' : 'Months' }})
                                            @else
                                            (Unlimited)
                                            @endif
                                        </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Notes (Optional)</label>
                                    <textarea name="notes"
                                        class="form-control"
                                        rows="2"
                                        maxlength="1000"
                                        placeholder="Enter reason or notes..."></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary">
                                    <i class="bx bx-save me-1"></i>
                                    Assign Membership
                                </button>
                            </form>
                        </div>
                        @endif

                        {{-- Change Membership Tier --}}
                        @if($canChange)
                        <div class="border rounded p-3 mb-3">
                            <h6 class="mb-3">Change Membership Tier</h6>

                            @php
                            $availableChangeTiers = $tiers->filter(
                            fn ($tier) => $tier->id != $membership?->membership_tier_id
                            );
                            @endphp

                            <form method="POST"
                                action="{{ route('admin.customer-memberships.change-tier', $customer) }}">
                                @csrf

                                @if($availableChangeTiers->isNotEmpty())
                                <div class="mb-3">
                                    <label class="form-label">Membership Tier</label>

                                    <select name="tier_id" class="form-select" required>
                                        <option value="">Select New Membership Tier</option>

                                        @foreach($availableChangeTiers as $tier)
                                        <option value="{{ $tier->id }}">
                                            {{ $tier->name }}

                                            @if($tier->validity_months !== null)
                                            ({{ $tier->validity_months }}
                                            {{ $tier->validity_months === 1 ? 'Month' : 'Months' }})
                                            @else
                                            (Unlimited)
                                            @endif
                                        </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Notes (Optional)</label>
                                    <textarea name="notes"
                                        class="form-control"
                                        rows="2"
                                        maxlength="1000"></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary">
                                    <i class="bx bx-save me-1"></i>
                                    Update Tier
                                </button>
                                @else
                                <div class="alert alert-info mb-0">
                                    <i class="bx bx-info-circle me-1"></i>
                                    No other active membership tier is available.
                                </div>
                                @endif
                            </form>
                        </div>
                        @endif

                        {{-- Renew Membership --}}
                        @if($canRenew)
                        <div class="border rounded p-3 mb-3">
                            <h6>Renew Membership</h6>

                            <p class="small text-secondary">
                                Renewal starts a fresh validity period from the renewal date.
                            </p>

                            <form method="POST"
                                action="{{ route('admin.customer-memberships.renew', $customer) }}">
                                @csrf

                                <div class="mb-3">
                                    <label class="form-label">Notes (Optional)</label>
                                    <textarea name="notes"
                                        class="form-control"
                                        rows="2"
                                        maxlength="1000"></textarea>
                                </div>

                                <button type="submit"
                                    class="btn btn-outline-success"
                                    onclick="return confirm('Are you sure you want to renew this membership?');">
                                    <i class="bx bx-refresh me-1"></i>
                                    Renew Membership
                                </button>
                            </form>
                        </div>
                        @endif

                        {{-- Suspend Membership --}}
                        @if($canSuspend)
                        <div class="border rounded p-3 mb-3">
                            <h6>Suspend Membership</h6>

                            <form method="POST"
                                action="{{ route('admin.customer-memberships.suspend', $customer) }}">
                                @csrf

                                <div class="mb-3">
                                    <label class="form-label">Reason / Notes</label>
                                    <textarea name="notes"
                                        class="form-control"
                                        rows="2"
                                        maxlength="1000"></textarea>
                                </div>

                                <button type="submit"
                                    class="btn btn-outline-warning"
                                    onclick="return confirm('Are you sure you want to suspend this membership?');">
                                    <i class="bx bx-pause me-1"></i>
                                    Suspend Membership
                                </button>
                            </form>
                        </div>
                        @endif

                        {{-- Reactivate Membership --}}
                        @if($canReactivate)
                        <div class="border rounded p-3 mb-3">
                            <h6>Reactivate Membership</h6>

                            <form method="POST"
                                action="{{ route('admin.customer-memberships.reactivate', $customer) }}">
                                @csrf

                                <div class="mb-3">
                                    <label class="form-label">Notes (Optional)</label>
                                    <textarea name="notes"
                                        class="form-control"
                                        rows="2"
                                        maxlength="1000"></textarea>
                                </div>

                                <button type="submit"
                                    class="btn btn-outline-success"
                                    onclick="return confirm('Are you sure you want to reactivate this membership?');">
                                    <i class="bx bx-play me-1"></i>
                                    Reactivate Membership
                                </button>
                            </form>
                        </div>
                        @endif

                        {{-- Cancel Membership --}}
                        @if($canCancel)
                        <div class="border border-danger rounded p-3">
                            <h6 class="text-danger">Cancel Membership</h6>

                            <form method="POST"
                                action="{{ route('admin.customer-memberships.cancel', $customer) }}">
                                @csrf

                                <div class="mb-3">
                                    <label class="form-label">
                                        Cancellation Reason / Notes
                                    </label>
                                    <textarea name="notes"
                                        class="form-control"
                                        rows="2"
                                        maxlength="1000"></textarea>
                                </div>

                                <button type="submit"
                                    class="btn btn-outline-danger"
                                    onclick="return confirm('This action will permanently cancel this membership. Continue?');">
                                    <i class="bx bx-x-circle me-1"></i>
                                    Cancel Membership
                                </button>
                            </form>
                        </div>
                        @endif

                    </div>

                    {{-- Modal Footer --}}
                    <div class="modal-footer">
                        <button type="button"
                            class="btn btn-light border"
                            data-bs-dismiss="modal">
                            Close
                        </button>
                    </div>

                </div>
            </div>
        </div>

        @endif

        @endforeach

    </div>
</div>

@endsection