@extends('layouts.admin.app')

@section('content')

<div class="page-wrapper">
    <div class="page-content">


        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h4 class="mb-1">Payment Providers</h4>
                <p class="text-muted mb-0">Manage payment gateways and offline payment options.</p>
            </div>
        </div>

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

        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Total Providers</p>
                        <h3 class="mb-0">{{ $totalCount }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Online Gateways</p>
                        <h3 class="mb-0">{{ $gatewayCount }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Offline Providers</p>
                        <h3 class="mb-0">{{ $offlineCount }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-muted mb-1">Enabled Providers</p>
                        <h3 class="mb-0">{{ $activeCount }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body">

                <form method="GET" action="{{ route('admin.payment-providers.index') }}">
                    <div class="row g-3 align-items-end">

                        <div class="col-lg-5 col-md-6">
                            <label class="form-label">Search Provider</label>
                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Search by name or code..."
                                value="{{ request('search') }}">
                        </div>

                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">Provider Type</label>
                            <select name="type" class="form-select">
                                <option value="">All Types</option>
                                <option value="gateway" @selected(request('type')==='gateway' )>
                                    Online Gateway
                                </option>
                                <option value="offline" @selected(request('type')==='offline' )>
                                    Offline
                                </option>
                                <option value="direct" @selected(request('type')==='direct' )>
                                    Direct
                                </option>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Status</option>
                                <option value="1" @selected(request('status')==='1' )>
                                    Enabled
                                </option>
                                <option value="0" @selected(request('status')==='0' )>
                                    Disabled
                                </option>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-6 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">
                                Search
                            </button>
                            <a href="{{ route('admin.payment-providers.index') }}"
                                class="btn btn-light border">
                                Reset
                            </a>
                        </div>

                    </div>
                </form>

            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Provider List</h5>
                <span class="text-muted small">
                    {{ $providers->total() }} providers found
                </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">Provider</th>
                                <th>Code</th>
                                <th>Type</th>
                                <th>Mode</th>
                                <th>Credentials</th>
                                <th>Status</th>
                                <th class="text-end pe-3">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($providers as $provider)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold">{{ $provider->name }}</div>
                                    <small class="text-muted">
                                        {{ $provider->description ?: 'No description' }}
                                    </small>
                                </td>

                                <td>
                                    <code>{{ $provider->code }}</code>
                                </td>

                                <td>
                                    <span class="badge bg-light text-dark">
                                        {{ ucfirst($provider->type) }}
                                    </span>
                                </td>

                                <td>
                                    @if($provider->type === 'gateway')
                                    {{ $provider->is_test_mode ? 'Sandbox' : 'Live' }}
                                    @else
                                    <span class="text-muted">Offline</span>
                                    @endif
                                </td>

                                <td>
                                    @if(in_array($provider->id, $configuredProviderIds))
                                    <span class="badge bg-success-subtle text-success">
                                        Saved
                                    </span>
                                    @else
                                    <span class="badge bg-warning-subtle text-warning">
                                        Not configured
                                    </span>
                                    @endif
                                </td>

                                <td>
                                    @if($provider->status)
                                    <span class="badge bg-success">Enabled</span>
                                    @else
                                    <span class="badge bg-secondary">Disabled</span>
                                    @endif
                                </td>

                                <td class="text-end pe-3">
                                    <a
                                        href="{{ route('admin.payment-providers.edit', $provider) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        Configure
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    No payment providers found.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($providers->hasPages())
            <div class="card-footer">
                {{ $providers->links() }}
            </div>
            @endif
        </div>

    </div>
</div>
@endsection