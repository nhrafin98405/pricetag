@extends('layouts.admin.app')

@section('content')

<div class="page-wrapper">
    <div class="page-content">


        <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
            <div>
                <h4 class="mb-1">Configure Payment Provider</h4>
                <p class="text-muted mb-0">{{ $provider->name }}</p>
            </div>

            <a href="{{ route('admin.payment-providers.index') }}"
                class="btn btn-light border">
                Back to Providers
            </a>
        </div>

        @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
        @endif

        @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please correct the following errors:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="row g-4">

            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-body">

                        <h5 class="mb-3">Provider Information</h5>

                        <div class="mb-3">
                            <label class="form-label text-muted">Provider Name</label>
                            <div class="fw-semibold">{{ $provider->name }}</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted">Provider Code</label>
                            <div><code>{{ $provider->code }}</code></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted">Driver</label>
                            <div>{{ $provider->driver ?: 'Not assigned' }}</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted">Type</label>
                            <div>{{ ucfirst($provider->type) }}</div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label text-muted">Description</label>
                            <div>{{ $provider->description ?: 'No description available.' }}</div>
                        </div>

                        <hr>

                        <div class="small text-muted">
                            Provider identity and driver information are read-only.
                            Configure credentials and settings below.
                        </div>

                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Provider Configuration</h5>
                    </div>

                    <div class="card-body">

                        <form
                            method="POST"
                            action="{{ route('admin.payment-providers.update', $provider) }}">
                            @csrf
                            @method('PUT')

                            @include('admin.payment-providers._form')

                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <a href="{{ route('admin.payment-providers.index') }}"
                                    class="btn btn-light border">
                                    Cancel
                                </a>

                                <button type="submit" class="btn btn-primary">
                                    Save Configuration
                                </button>
                            </div>

                        </form>

                    </div>
                </div>
            </div>

        </div>

    </div>
</div>
@endsection