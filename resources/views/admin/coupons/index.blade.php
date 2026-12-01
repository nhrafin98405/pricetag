@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        {{-- Breadcrumb --}}
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Marketing</div>

            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.dashboard') }}">
                                <i class="bx bx-home-alt"></i>
                            </a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            Coupons & Discounts
                        </li>
                    </ol>
                </nav>
            </div>
        </div>

        {{-- Page Header --}}
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
            <div>
                <h5 class="mb-1">Coupons & Discounts</h5>
                <p class="text-muted mb-0">
                    Manage coupon codes and automatic discount rules.
                </p>
            </div>

            <a href="{{ route('admin.coupons.create') }}" class="btn btn-primary">
                <i class="bx bx-plus me-1"></i>
                Add New Rule
            </a>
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

        {{-- Coupon List --}}
        <div class="card">
            <div class="card-header bg-transparent">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h6 class="mb-0">All Coupons & Discounts</h6>

                    <span class="badge bg-light text-dark border">
                        Total: {{ $coupons->total() }}
                    </span>
                </div>
            </div>

            <div class="card-body">

                {{-- Search & Filters --}}
                <form method="GET"
                    action="{{ route('admin.coupons.index') }}"
                    class="row g-3 mb-4">

                    <div class="col-xl-4 col-md-6">
                        <label class="form-label">Search</label>

                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bx bx-search"></i>
                            </span>

                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Search by name or code..."
                                value="{{ request('search') }}">
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <label class="form-label">Application Type</label>

                        <select name="application_type" class="form-select">
                            <option value="">All Types</option>

                            <option value="coupon"
                                @selected(request('application_type')==='coupon' )>
                                Coupon
                            </option>

                            <option value="automatic"
                                @selected(request('application_type')==='automatic' )>
                                Automatic Discount
                            </option>
                        </select>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <label class="form-label">Status</label>

                        <select name="status" class="form-select">
                            <option value="">All Status</option>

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

                    <div class="col-xl-2 col-md-6">
                        <label class="form-label d-none d-xl-block">&nbsp;</label>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <i class="bx bx-filter-alt me-1"></i>
                                Filter
                            </button>

                            <a href="{{ route('admin.coupons.index') }}"
                                class="btn btn-light border"
                                title="Reset Filters">
                                <i class="bx bx-refresh"></i>
                            </a>
                        </div>
                    </div>

                </form>

                {{-- Table --}}
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th width="55">#</th>
                                <th>Name</th>
                                <th>Code</th>
                                <th>Application</th>
                                <th>Discount</th>
                                <th>Scope</th>
                                <th>Usage</th>
                                <th>Status</th>
                                <th class="text-center" width="110">Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($coupons as $coupon)

                            <tr>
                                {{-- Serial --}}
                                <td>
                                    {{ $coupons->firstItem() + $loop->index }}
                                </td>

                                {{-- Name --}}
                                <td>
                                    <div class="fw-semibold">
                                        {{ $coupon->name }}
                                    </div>

                                    @if($coupon->description)
                                    <small class="text-muted">
                                        {{ \Illuminate\Support\Str::limit($coupon->description, 55) }}
                                    </small>
                                    @endif
                                </td>

                                {{-- Code --}}
                                <td>
                                    @if($coupon->code)
                                    <span class="badge bg-light text-dark border">
                                        {{ $coupon->code }}
                                    </span>
                                    @else
                                    <span class="text-muted">No code</span>
                                    @endif
                                </td>

                                {{-- Application Type --}}
                                <td>
                                    @if($coupon->application_type === 'automatic')
                                    <span class="badge bg-info text-dark">
                                        Automatic
                                    </span>
                                    @else
                                    <span class="badge bg-primary">
                                        Coupon
                                    </span>
                                    @endif
                                </td>

                                {{-- Discount --}}
                                <td>
                                    @if($coupon->is_free_shipping)
                                    <span class="badge bg-info text-dark">
                                        Free Shipping
                                    </span>
                                    @else
                                    <div class="fw-semibold">
                                        {{ number_format((float) $coupon->discount_value, 2) }}
                                        {{ $coupon->discount_type === 'percentage' ? '%' : 'BDT' }}
                                    </div>

                                    @if($coupon->maximum_discount_amount !== null)
                                    <small class="text-muted">
                                        Max:
                                        {{ number_format((float) $coupon->maximum_discount_amount, 2) }}
                                        BDT
                                    </small>
                                    @endif
                                    @endif
                                </td>

                                {{-- Scope --}}
                                <td>
                                    <span class="text-capitalize">
                                        {{ str_replace('_', ' ', $coupon->discount_scope) }}
                                    </span>
                                </td>

                                {{-- Usage --}}
                                <td>
                                    <span class="fw-semibold">
                                        {{ $coupon->usage_count }}
                                    </span>

                                    <span class="text-muted">
                                        /
                                        {{ $coupon->usage_limit ?: 'Unlimited' }}
                                    </span>
                                </td>

                                {{-- Status --}}
                                <td>
                                    @if($coupon->status)
                                    <span class="badge bg-success">
                                        Active
                                    </span>
                                    @else
                                    <span class="badge bg-secondary">
                                        Inactive
                                    </span>
                                    @endif
                                </td>

                                {{-- Actions --}}
                                <td>
                                    <div class="d-flex align-items-center justify-content-center gap-2">

                                        <a href="{{ route('admin.coupons.edit', $coupon) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Edit">
                                            <i class="bx bx-edit"></i>
                                        </a>

                                        <form
                                            action="{{ route('admin.coupons.destroy', $coupon) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this rule?');">

                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>

                            @empty

                            <tr>
                                <td colspan="9" class="text-center py-5">

                                    <i class="bx bx-purchase-tag-alt fs-1 text-muted"></i>

                                    <h6 class="mt-3 mb-1">
                                        No Coupons or Discounts Found
                                    </h6>

                                    <p class="text-muted mb-3">
                                        No coupon or discount rules are available.
                                    </p>

                                    <a href="{{ route('admin.coupons.create') }}"
                                        class="btn btn-primary btn-sm">
                                        <i class="bx bx-plus me-1"></i>
                                        Create First Rule
                                    </a>

                                </td>
                            </tr>

                            @endforelse

                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if($coupons->hasPages())
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">

                    <small class="text-muted">
                        Showing {{ $coupons->firstItem() }}
                        to {{ $coupons->lastItem() }}
                        of {{ $coupons->total() }} results
                    </small>

                    <div>
                        {{ $coupons->links() }}
                    </div>

                </div>
                @endif

            </div>
        </div>

    </div>
</div>
@endsection