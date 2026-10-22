@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Homepage CMS</div>
            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.dashboard') }}">
                                <i class="bx bx-home-alt"></i>
                            </a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            Homepage Sections
                        </li>
                    </ol>
                </nav>
            </div>
            <div class="ms-auto">
                <a href="{{ route('admin.homepage-sections.create') }}"
                    class="btn btn-primary">
                    <i class="bx bx-plus me-1"></i> Add Section
                </a>
            </div>
        </div>

        @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"
                aria-label="Close"></button>
        </div>
        @endif

        @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Homepage Sections</h5>
                <p class="mb-0 text-secondary">
                    Manage the sections displayed on the PriceTag storefront.
                </p>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Section</th>
                                <th>Type</th>
                                <th>Items</th>
                                <th>Schedule</th>
                                <th>Status</th>
                                <th>Order</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($sections as $section)
                            <tr>
                                <td>
                                    {{ $sections->firstItem() + $loop->index }}
                                </td>
                                <td>
                                    <div class="fw-semibold">
                                        {{ $section->name }}
                                    </div>
                                    <small class="text-secondary">
                                        {{ $section->slug }}
                                    </small>
                                    @if ($section->title)
                                    <div>{{ $section->title }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark">
                                        {{ ucfirst($section->type) }}
                                    </span>
                                </td>
                                <td>{{ $section->items_count }}</td>
                                <td>
                                    <small>
                                        {{ $section->starts_at?->format('d M Y H:i') ?? 'No start date' }}
                                        <br>
                                        {{ $section->ends_at?->format('d M Y H:i') ?? 'No end date' }}
                                    </small>
                                </td>
                                <td>
                                    @if ($section->is_active)
                                    <span class="badge bg-success">Active</span>
                                    @else
                                    <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td>{{ $section->sort_order }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.homepage-sections.edit', $section) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="bx bx-edit-alt"></i> Edit
                                    </a>

                                    <form action="{{ route('admin.homepage-sections.destroy', $section) }}"
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Delete this homepage section?');">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            class="btn btn-sm btn-outline-danger">
                                            <i class="bx bx-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="bx bx-layout fs-1 text-secondary"></i>
                                    <h6 class="mt-2">No homepage sections yet</h6>
                                    <p class="text-secondary mb-3">
                                        Create a section to start organizing homepage content.
                                    </p>
                                    <a href="{{ route('admin.homepage-sections.create') }}"
                                        class="btn btn-primary">
                                        Create First Section
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $sections->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection