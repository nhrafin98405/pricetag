@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="mb-1">Homepage Banners</h4>
                <p class="text-secondary mb-0">Manage homepage hero banners and promotional content.</p>
            </div>

            <a href="{{ route('admin.homepage-banners.create') }}" class="btn btn-primary">
                <i class="bx bx-plus me-1"></i> Add Banner
            </a>
        </div>

        @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please check the form:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">All Banners ({{ $banners->total() }})</h5>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Banner</th>
                                <th>Placement</th>
                                <th>Order</th>
                                <th>Schedule</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($banners as $banner)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        @if ($banner->desktop_image)
                                        <img
                                            src="{{ asset('storage/' . $banner->desktop_image) }}"
                                            alt="{{ $banner->image_alt ?: $banner->name }}"
                                            width="88"
                                            height="58"
                                            loading="lazy"
                                            style="display:block; width:88px; height:58px; object-fit:cover; border-radius:6px;">
                                        @else
                                        <div class="bg-light text-secondary d-flex align-items-center justify-content-center"
                                            style="width: 88px; height: 58px; border-radius: 6px;">
                                            <i class="bx bx-image fs-3"></i>
                                        </div>
                                        @endif

                                        <div>
                                            <div class="fw-semibold">{{ $banner->name }}</div>
                                            <small class="text-secondary">{{ $banner->slug }}</small>

                                            @if ($banner->title)
                                            <div class="small mt-1">{{ $banner->title }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="badge bg-light text-dark">
                                        {{ $banner->placement }}
                                    </span>
                                </td>

                                <td>{{ $banner->sort_order }}</td>

                                <td>
                                    <small class="d-block">
                                        Start: {{ $banner->starts_at?->format('d M Y, h:i A') ?? 'Immediately' }}
                                    </small>
                                    <small class="d-block text-secondary">
                                        End: {{ $banner->ends_at?->format('d M Y, h:i A') ?? 'No end date' }}
                                    </small>
                                </td>

                                <td>
                                    @if ($banner->is_active)
                                    <span class="badge bg-success">Active</span>
                                    @else
                                    <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>

                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.homepage-banners.edit', $banner) }}"
                                        class="btn btn-sm btn-outline-primary"
                                        title="Edit banner">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>

                                    <form action="{{ route('admin.homepage-banners.destroy', $banner) }}"
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Delete this banner? It will be moved to the trash.');">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                            title="Delete banner">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="bx bx-image fs-1 text-secondary"></i>
                                    <p class="mt-2 mb-3">No homepage banners have been created yet.</p>
                                    <a href="{{ route('admin.homepage-banners.create') }}"
                                        class="btn btn-primary btn-sm">
                                        Create First Banner
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($banners->hasPages())
                <div class="mt-3">
                    {{ $banners->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection