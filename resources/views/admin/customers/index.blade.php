@extends('layouts.admin.app')

@section('title', 'Customer Management')

@section('content')

<div class="page-wrapper">
    <div class="page-content">

        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Customers</div>

            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.dashboard') }}">
                                <i class="bx bx-home-alt"></i>
                            </a>
                        </li>
                        <li class="breadcrumb-item active">
                            Customer Management
                        </li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
            <div>
                <h4 class="mb-1">Customer Management</h4>
                <p class="mb-0 text-secondary">
                    Manage registered customers and their account information.
                </p>
            </div>

            @can('customers.create')
            <a href="{{ route('admin.customers.create') }}" class="btn btn-primary">
                <i class="bx bx-plus me-1"></i>
                Add Customer
            </a>
            @endcan
        </div>

        {{-- Summary Cards --}}

        @php
        $totalCustomers = $customers->total();

        $activeCustomers = \App\Models\User::role('Customer')
        ->whereHas('customerProfile', function ($query) {
        $query->where('status', true);
        })
        ->count();

        $inactiveCustomers = \App\Models\User::role('Customer')
        ->whereHas('customerProfile', function ($query) {
        $query->where('status', false);
        })
        ->count();
        @endphp

        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3">

            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 text-secondary">Total Customers</p>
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
                                <p class="mb-1 text-secondary">Active Customers</p>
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
                                <p class="mb-1 text-secondary">Inactive Customers</p>
                                <h4 class="my-1">{{ number_format($inactiveCustomers) }}</h4>
                            </div>
                            <div class="widgets-icons bg-light-danger text-danger ms-auto">
                                <i class="bx bx-user-x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- Customer Table --}}

        <div class="card radius-10">

            <div class="card-header bg-transparent">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="mb-0">Customer List</h5>
                    <span class="text-secondary">
                        {{ $customers->total() }} customer(s) found
                    </span>
                </div>
            </div>

            <div class="card-body">

                {{-- Search & Filters --}}

                <form action="{{ route('admin.customers.index') }}"
                    method="GET"
                    class="row g-3 mb-4">

                    <div class="col-lg-6">
                        <label class="form-label">Search Customers</label>
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            value="{{ request('search') }}"
                            placeholder="Name, email, customer code or phone">
                    </div>

                    <div class="col-lg-3">
                        <label class="form-label">Account Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="active" @selected(request('status')==='active' )>
                                Active
                            </option>
                            <option value="inactive" @selected(request('status')==='inactive' )>
                                Inactive
                            </option>
                        </select>
                    </div>

                    <div class="col-lg-3 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bx bx-search me-1"></i>
                            Search
                        </button>

                        <a href="{{ route('admin.customers.index') }}" class="btn btn-light">
                            <i class="bx bx-reset me-1"></i>
                            Reset
                        </a>
                    </div>

                </form>

                {{-- Table --}}

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">

                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Customer Code</th>
                                <th>Phone</th>
                                <th>Registered</th>
                                <th>Orders</th>
                                <th>Net Spent</th>
                                <th>Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($customers as $customer)

                            @php
                            $profile = $customer->customerProfile;

                            $netSpent = (float) ($customer->total_paid_amount ?? 0)
                            - (float) ($customer->total_refunded_amount ?? 0);

                            $customerStatus = $profile
                            ? ($profile->status ? 'Active' : 'Inactive')
                            : 'Profile Missing';

                            $emailReleased = str_ends_with(
                            (string) $customer->email,
                            '@inactive.pricetag.local'
                            );

                            $deactivationSource = match ($profile?->deactivation_source) {
                            'customer' => 'Customer',
                            'admin' => 'Admin',
                            default => null,
                            };
                            @endphp

                            <tr>

                                <td>
                                    <div class="d-flex align-items-center gap-2">

                                        {{-- Customer Avatar --}}
                                        <div class="flex-shrink-0 d-flex align-items-center justify-content-center"
                                            style="width: 50px; height: 50px;">

                                            @if($profile?->gender === 'male')
                                            <img
                                                src="{{ asset('images/avatars/male.png') }}"
                                                alt="Male Customer Avatar"
                                                width="50"
                                                height="50"
                                                class="rounded-circle border d-block"
                                                style="width: 50px; height: 50px; object-fit: cover;">
                                            @elseif($profile?->gender === 'female')
                                            <img
                                                src="{{ asset('images/avatars/female.png') }}"
                                                alt="Female Customer Avatar"
                                                width="50"
                                                height="50"
                                                class="rounded-circle border d-block"
                                                style="width: 50px; height: 50px; object-fit: cover;">
                                            @else
                                            <div class="widgets-icons bg-light-primary text-primary m-0"
                                                style="width: 50px; height: 50px; min-width: 50px;">
                                                <i class="bx bx-user"></i>
                                            </div>
                                            @endif

                                        </div>

                                        {{-- Customer Information --}}
                                        <div class="d-flex flex-column justify-content-center"
                                            style="min-height: 50px;">

                                            <h6 class="mb-1">
                                                {{ $profile?->full_name ?: $customer->name }}
                                            </h6>

                                            <small class="text-secondary">
                                                @if($emailReleased)
                                                <span class="text-warning">
                                                    <i class="bx bx-envelope-open me-1"></i>
                                                    Email Released
                                                </span>
                                                @else
                                                {{ $customer->email }}
                                                @endif
                                            </small>

                                        </div>

                                    </div>
                                </td>

                                <td>
                                    <span class="fw-semibold">
                                        {{ $profile?->customer_code ?? 'N/A' }}
                                    </span>
                                </td>

                                <td>
                                    {{ $profile?->phone ?? 'N/A' }}
                                </td>

                                <td>
                                    {{ $customer->created_at?->format('d M Y') ?? 'N/A' }}
                                </td>

                                <td>
                                    {{ number_format($customer->orders_count ?? 0) }}
                                </td>

                                <td>
                                    <span class="fw-semibold">
                                        ৳{{ number_format(max(0, $netSpent), 2) }}
                                    </span>
                                </td>

                                <td>
                                    @if($customerStatus === 'Active')

                                    <span class="badge bg-light-success text-success">
                                        Active
                                    </span>

                                    @elseif($customerStatus === 'Inactive')

                                    <span class="badge bg-light-danger text-danger">
                                        Inactive
                                    </span>

                                    @if($deactivationSource)
                                    <div class="mt-1">
                                        <small class="text-secondary">
                                            By: {{ $deactivationSource }}
                                        </small>
                                    </div>
                                    @endif

                                    @if($profile?->deactivated_at)
                                    <div>
                                        <small class="text-secondary">
                                            <i class="bx bx-time-five me-1"></i>
                                            {{ $profile->deactivated_at->format('d M Y, h:i A') }}
                                        </small>
                                    </div>
                                    @endif

                                    @else

                                    <span class="badge bg-light-warning text-warning">
                                        Profile Missing
                                    </span>

                                    @endif
                                </td>

                                <td class="text-center">
                                    <a
                                        href="{{ route('admin.customers.show', $customer->id) }}"
                                        class="btn btn-sm btn-light"
                                        title="View Customer Details">
                                        <i class="bx bx-show"></i>
                                    </a>
                                </td>

                            </tr>

                            @empty

                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="bx bx-user-x fs-1 text-secondary"></i>
                                    <h6 class="mt-2">No Customers Found</h6>
                                    <p class="text-secondary mb-0">
                                        No customers match your current search or filter.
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

    </div>
</div>

@endsection