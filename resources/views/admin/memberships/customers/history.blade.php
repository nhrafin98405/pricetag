@extends('layouts.admin.app')

@section('title', 'Membership History')

@section('content')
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
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.customer-memberships.index') }}">
                                Customer Memberships
                            </a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            Membership History
                        </li>
                    </ol>
                </nav>
            </div>
        </div>

        {{-- Page Header --}}
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
            <div>
                <h4 class="mb-1">Membership History</h4>
                <p class="mb-0 text-secondary">
                    View the complete membership activity and tier changes for this customer.
                </p>
            </div>

            <a href="{{ route('admin.customer-memberships.index') }}"
                class="btn btn-light border">
                <i class="bx bx-arrow-back me-1"></i>
                Back to Customer Memberships
            </a>
        </div>

        {{-- Customer Information --}}
        @php
        $profile = $customer->customerProfile;
        $membership = $customer->membership;

        $isCustomerActive = $profile
        && $profile->status
        && !$profile->trashed();

        $currentMembershipStatus = 'Unassigned';
        $statusBadge = 'secondary';

        if ($membership) {
        $currentMembershipStatus = $membership->status;

        if (
        $membership->status === \App\Models\CustomerMembership::STATUS_ACTIVE
        && $membership->expires_at
        && $membership->expires_at->isPast()
        ) {
        $currentMembershipStatus = \App\Models\CustomerMembership::STATUS_EXPIRED;
        }

        $statusBadge = match ($currentMembershipStatus) {
        \App\Models\CustomerMembership::STATUS_ACTIVE => 'success',
        \App\Models\CustomerMembership::STATUS_EXPIRED => 'warning',
        \App\Models\CustomerMembership::STATUS_SUSPENDED => 'info',
        \App\Models\CustomerMembership::STATUS_CANCELLED => 'danger',
        default => 'secondary',
        };
        }
        @endphp

        {{-- Customer Information Card --}}
        <div class="card radius-10">
            <div class="card-header bg-transparent">
                <h5 class="mb-0">Customer Information</h5>
            </div>

            <div class="card-body">
                <div class="row g-4 align-items-center">

                    <div class="col-md-6">
                        <div class="d-flex align-items-center gap-3">

                            @if($profile?->gender === 'male')
                            <img
                                src="{{ asset('images/avatars/male.png') }}"
                                alt="Male Customer Avatar"
                                width="65"
                                height="65"
                                class="rounded-circle border"
                                style="object-fit: cover;">

                            @elseif($profile?->gender === 'female')
                            <img
                                src="{{ asset('images/avatars/female.png') }}"
                                alt="Female Customer Avatar"
                                width="65"
                                height="65"
                                class="rounded-circle border"
                                style="object-fit: cover;">

                            @else
                            <div class="widgets-icons bg-light-primary text-primary m-0"
                                style="width: 65px; height: 65px; min-width: 65px;">
                                <i class="bx bx-user fs-3"></i>
                            </div>
                            @endif

                            <div>
                                <h5 class="mb-1">
                                    {{ $profile?->full_name ?: $customer->name }}
                                </h5>

                                <div class="text-secondary">
                                    {{ $customer->email }}
                                </div>

                                <small class="text-secondary">
                                    Customer Code:
                                    {{ $profile?->customer_code ?? 'N/A' }}
                                </small>
                            </div>

                        </div>
                    </div>

                    <div class="col-md-3">
                        <p class="text-secondary mb-1">Account Status</p>

                        @if($isCustomerActive)
                        <span class="badge bg-light-success text-success">
                            Active
                        </span>
                        @else
                        <span class="badge bg-light-danger text-danger">
                            Inactive
                        </span>
                        @endif
                    </div>

                    <div class="col-md-3">
                        <p class="text-secondary mb-1">Registered</p>
                        <h6 class="mb-0">
                            {{ $customer->created_at?->format('d M Y') ?? 'N/A' }}
                        </h6>
                    </div>

                </div>
            </div>
        </div>

        {{-- Current Membership --}}
        <div class="card radius-10">
            <div class="card-header bg-transparent">
                <h5 class="mb-0">Current Membership</h5>
            </div>

            <div class="card-body">

                @if($membership)

                <div class="row g-4">

                    <div class="col-md-3">
                        <p class="text-secondary mb-1">Membership Tier</p>
                        <h5 class="mb-0">
                            {{ $membership->membershipTier?->name ?? 'Tier unavailable' }}
                        </h5>
                    </div>

                    <div class="col-md-3">
                        <p class="text-secondary mb-1">Membership Status</p>
                        <span class="badge bg-light-{{ $statusBadge }} text-{{ $statusBadge }}">
                            {{ ucfirst($currentMembershipStatus) }}
                        </span>
                    </div>

                    <div class="col-md-3">
                        <p class="text-secondary mb-1">Assigned At</p>
                        <h6 class="mb-0">
                            {{ $membership->assigned_at?->format('d M Y, h:i A') ?? 'N/A' }}
                        </h6>
                    </div>

                    <div class="col-md-3">
                        <p class="text-secondary mb-1">Expires At</p>

                        <h6 class="mb-0">
                            @if($membership->expires_at)
                            {{ $membership->expires_at->format('d M Y, h:i A') }}
                            @else
                            <span class="text-success">Unlimited</span>
                            @endif
                        </h6>
                    </div>

                    <div class="col-md-3">
                        <p class="text-secondary mb-1">Assignment Source</p>
                        <h6 class="mb-0">
                            {{ ucfirst($membership->assignment_source ?? 'N/A') }}
                        </h6>
                    </div>

                    <div class="col-md-3">
                        <p class="text-secondary mb-1">Last Updated</p>
                        <h6 class="mb-0">
                            {{ $membership->updated_at?->format('d M Y, h:i A') ?? 'N/A' }}
                        </h6>
                    </div>

                    @if($membership->notes)
                    <div class="col-12">
                        <p class="text-secondary mb-1">Current Notes</p>
                        <p class="mb-0">{{ $membership->notes }}</p>
                    </div>
                    @endif

                </div>

                @else

                <div class="text-center py-4">
                    <i class="bx bx-award fs-1 text-secondary"></i>
                    <h6 class="mt-2">No Membership Assigned</h6>
                    <p class="text-secondary mb-0">
                        This customer does not currently have a membership record.
                    </p>
                </div>

                @endif

            </div>
        </div>

        {{-- Membership Activity History --}}
        <div class="card radius-10">

            <div class="card-header bg-transparent">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="mb-0">Membership Activity History</h5>

                    <span class="text-secondary">
                        {{ $histories->total() }} record(s)
                    </span>
                </div>
            </div>

            <div class="card-body">

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">

                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date & Time</th>
                                <th>Activity</th>
                                <th>Previous Tier</th>
                                <th>New Tier</th>
                                <th>Source</th>
                                <th>Changed By</th>
                                <th>Reason / Notes</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($histories as $history)

                            @php
                            $activityBadge = match ($history->change_type) {
                            \App\Models\MembershipHistory::CHANGE_ASSIGNED => 'primary',
                            \App\Models\MembershipHistory::CHANGE_UPGRADED => 'success',
                            \App\Models\MembershipHistory::CHANGE_DOWNGRADED => 'warning',
                            \App\Models\MembershipHistory::CHANGE_RENEWED => 'info',
                            \App\Models\MembershipHistory::CHANGE_EXPIRED => 'secondary',
                            \App\Models\MembershipHistory::CHANGE_SUSPENDED => 'warning',
                            \App\Models\MembershipHistory::CHANGE_REACTIVATED => 'success',
                            \App\Models\MembershipHistory::CHANGE_CANCELLED => 'danger',
                            default => 'secondary',
                            };
                            @endphp

                            <tr>
                                <td>
                                    {{ $histories->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    <span class="fw-semibold">
                                        {{ $history->changed_at?->format('d M Y') ?? 'N/A' }}
                                    </span>

                                    <div>
                                        <small class="text-secondary">
                                            {{ $history->changed_at?->format('h:i A') ?? '' }}
                                        </small>
                                    </div>
                                </td>

                                <td>
                                    <span class="badge bg-light-{{ $activityBadge }} text-{{ $activityBadge }}">
                                        {{ ucfirst(str_replace('_', ' ', $history->change_type)) }}
                                    </span>
                                </td>

                                <td>
                                    {{ $history->previousTier?->name ?? 'N/A' }}
                                </td>

                                <td>
                                    {{ $history->newTier?->name ?? 'N/A' }}
                                </td>

                                <td>
                                    {{ ucfirst($history->change_source ?? 'N/A') }}
                                </td>

                                <td>
                                    @if($history->changedBy)
                                    {{ $history->changedBy->name }}
                                    @else
                                    <span class="text-secondary">
                                        System / Deleted User
                                    </span>
                                    @endif
                                </td>

                                <td style="min-width: 180px;">
                                    {{ $history->reason ?: 'N/A' }}
                                </td>
                            </tr>

                            @empty

                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="bx bx-history fs-1 text-secondary"></i>
                                    <h6 class="mt-2">No Membership History</h6>
                                    <p class="text-secondary mb-0">
                                        No membership activity has been recorded for this customer yet.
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
                        {{ $histories->firstItem() ?? 0 }}
                        to
                        {{ $histories->lastItem() ?? 0 }}
                        of
                        {{ $histories->total() }}
                        records
                    </div>

                    {{ $histories->links() }}

                </div>

            </div>
        </div>

    </div>
</div>
@endsection