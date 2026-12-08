@extends('layouts.admin.app')

@section('title', 'Membership Tiers')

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
                        <li class="breadcrumb-item active" aria-current="page">
                            Membership Tiers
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
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div>
                <h4 class="mb-1">Membership Tiers</h4>
                <p class="mb-0 text-secondary">
                    Create and manage customer membership levels and upgrade criteria.
                </p>
            </div>

            @can('memberships.create')
            <a href="{{ route('admin.membership-tiers.create') }}"
                class="btn btn-primary">
                <i class="bx bx-plus me-1"></i>
                Create Membership Tier
            </a>
            @endcan
        </div>

        {{-- Summary Cards --}}
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3">

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-0 text-secondary">Total Tiers</p>
                                <h4 class="my-1">{{ number_format($allTiersCount) }}</h4>
                                <p class="mb-0 font-13">All membership tiers</p>
                            </div>
                            <div class="widgets-icons bg-light-primary text-primary ms-auto">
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
                                <p class="mb-0 text-secondary">Active Tiers</p>
                                <h4 class="my-1">{{ number_format($activeTiersCount) }}</h4>
                                <p class="mb-0 font-13">Available for membership</p>
                            </div>
                            <div class="widgets-icons bg-light-success text-success ms-auto">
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
                                <p class="mb-0 text-secondary">Inactive Tiers</p>
                                <h4 class="my-1">{{ number_format($inactiveTiersCount) }}</h4>
                                <p class="mb-0 font-13">Currently disabled</p>
                            </div>
                            <div class="widgets-icons bg-light-danger text-danger ms-auto">
                                <i class="bx bx-block"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- Filter Card --}}
        <div class="card radius-10">
            <div class="card-body">

                <form method="GET"
                    action="{{ route('admin.membership-tiers.index') }}">

                    <div class="row g-3 align-items-end">

                        <div class="col-md-6 col-lg-5">
                            <label class="form-label">Search</label>
                            <input type="text"
                                name="search"
                                class="form-control"
                                placeholder="Search by tier name or slug..."
                                value="{{ request('search') }}">
                        </div>

                        <div class="col-md-4 col-lg-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>
                                <option value="1"
                                    @selected(request('status')==='1' )>
                                    Active
                                </option>
                                <option value="0"
                                    @selected(request('status')==='0' )>
                                    Inactive
                                </option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bx bx-search me-1"></i>
                                Search
                            </button>
                        </div>

                        <div class="col-md-2">
                            <a href="{{ route('admin.membership-tiers.index') }}"
                                class="btn btn-light border w-100">
                                <i class="bx bx-reset me-1"></i>
                                Reset
                            </a>
                        </div>

                    </div>
                </form>

            </div>
        </div>

        {{-- Membership Tier Table --}}
        <div class="card radius-10">
            <div class="card-body">

                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="mb-0">Membership Tier List</h5>
                    <span class="badge bg-primary">
                        {{ $tiers->total() }} Records
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Tier Information</th>
                                <th>Discount</th>
                                <th>Validity</th>
                                <th>Upgrade Method</th>
                                <th>Automatic Criteria</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($tiers as $tier)
                            <tr>
                                <td>
                                    {{ $tiers->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    <div class="fw-bold">
                                        {{ $tier->name }}
                                    </div>
                                    <small class="text-secondary">
                                        {{ $tier->slug }}
                                    </small>
                                </td>

                                <td>
                                    @if($tier->discount_type && $tier->discount_value !== null)

                                    @if($tier->discount_type === \App\Models\MembershipTier::DISCOUNT_PERCENTAGE)
                                    <span class="fw-semibold">
                                        {{ number_format((float) $tier->discount_value, 2) }}%
                                    </span>
                                    @else
                                    <span class="fw-semibold">
                                        {{ number_format((float) $tier->discount_value, 2) }}
                                    </span>
                                    @endif

                                    @if($tier->maximum_discount_amount !== null)
                                    <div class="small text-secondary">
                                        Max:
                                        {{ number_format((float) $tier->maximum_discount_amount, 2) }}
                                    </div>
                                    @endif

                                    @else
                                    <span class="text-secondary">No Discount</span>
                                    @endif
                                </td>

                                {{-- Correct calendar-month validity --}}
                                <td>
                                    @if($tier->validity_months !== null)
                                    <span class="fw-semibold">
                                        {{ $tier->validity_months }}
                                        {{ $tier->validity_months === 1 ? 'Month' : 'Months' }}
                                    </span>
                                    @else
                                    <span class="badge bg-light-success text-success">
                                        Unlimited
                                    </span>
                                    @endif
                                </td>

                                <td>
                                    @if($tier->upgrade_method === \App\Models\MembershipTier::UPGRADE_MANUAL)
                                    <span class="badge bg-info text-dark">Manual</span>

                                    @elseif($tier->upgrade_method === \App\Models\MembershipTier::UPGRADE_AUTOMATIC)
                                    <span class="badge bg-primary">Automatic</span>

                                    @else
                                    <span class="badge bg-secondary">Manual + Automatic</span>
                                    @endif
                                </td>

                                <td>
                                    @if(in_array($tier->upgrade_method, [
                                    \App\Models\MembershipTier::UPGRADE_AUTOMATIC,
                                    \App\Models\MembershipTier::UPGRADE_BOTH,
                                    ], true))

                                    @if($tier->minimum_purchase_amount !== null)
                                    <div class="small">
                                        Purchase:
                                        {{ number_format((float) $tier->minimum_purchase_amount, 2) }}
                                    </div>
                                    @endif

                                    @if($tier->minimum_completed_orders !== null)
                                    <div class="small">
                                        Completed Orders:
                                        {{ $tier->minimum_completed_orders }}
                                    </div>
                                    @endif

                                    @if($tier->minimum_purchase_amount !== null && $tier->minimum_completed_orders !== null)
                                    <span class="badge bg-light text-dark border mt-1">
                                        {{ $tier->criteria_match === \App\Models\MembershipTier::CRITERIA_ALL ? 'ALL (AND)' : 'ANY (OR)' }}
                                    </span>
                                    @endif

                                    @else
                                    <span class="text-secondary">Not Applicable</span>
                                    @endif
                                </td>

                                <td>
                                    @if($tier->status)
                                    <span class="badge bg-success">Active</span>
                                    @else
                                    <span class="badge bg-danger">Inactive</span>
                                    @endif
                                </td>

                                <td>
                                    <div class="d-flex align-items-center gap-2">

                                        @can('memberships.edit')
                                        <a href="{{ route('admin.membership-tiers.edit', $tier) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Edit">
                                            <i class="bx bx-edit"></i>
                                        </a>
                                        @endcan

                                        @can('memberships.delete')
                                        <form method="POST"
                                            action="{{ route('admin.membership-tiers.destroy', $tier) }}"
                                            onsubmit="return confirm('Are you sure you want to delete this membership tier?');">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                        @endcan

                                    </div>
                                </td>
                            </tr>

                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <div class="mb-2">
                                        <i class="bx bx-award fs-1 text-secondary"></i>
                                    </div>

                                    <h6 class="mb-1">No Membership Tiers Found</h6>

                                    <p class="text-secondary mb-3">
                                        No membership tiers match your search or filter.
                                    </p>

                                    @can('memberships.create')
                                    <a href="{{ route('admin.membership-tiers.create') }}"
                                        class="btn btn-primary btn-sm">
                                        <i class="bx bx-plus me-1"></i>
                                        Create First Tier
                                    </a>
                                    @endcan
                                </td>
                            </tr>
                            @endforelse

                        </tbody>

                    </table>
                </div>

                {{-- Pagination --}}
                @if($tiers->hasPages())
                <div class="mt-3">
                    {{ $tiers->links() }}
                </div>
                @endif

            </div>
        </div>

    </div>
</div>
@endsection