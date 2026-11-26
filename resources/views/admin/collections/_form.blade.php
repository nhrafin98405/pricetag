@csrf

@php
$selectedProductIds = old(
'product_ids',
isset($selectedProducts)
? $selectedProducts->pluck('id')->all()
: []
);

$selectedProductIds = array_map('intval', $selectedProductIds);
@endphp

{{-- Basic Information --}}
<div class="row">
    <div class="col-12 mb-3">
        <h6 class="fw-semibold">Basic Information</h6>
        <hr>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Collection Name <span class="text-danger">*</span></label>
        <input
            type="text"
            name="name"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $collection->name ?? '') }}"
            placeholder="e.g. Summer Collection"
            required>
        @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Slug</label>
        <input
            type="text"
            name="slug"
            class="form-control @error('slug') is-invalid @enderror"
            value="{{ old('slug', $collection->slug ?? '') }}"
            placeholder="Leave empty to generate automatically">
        @error('slug')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">Description</label>
        <textarea
            name="description"
            rows="4"
            class="form-control @error('description') is-invalid @enderror"
            placeholder="Describe this collection...">{{ old('description', $collection->description ?? '') }}</textarea>
        @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Images --}}
<div class="row mt-3">
    <div class="col-12 mb-3">
        <h6 class="fw-semibold">Collection Images</h6>
        <hr>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Collection Image</label>
        <input
            type="file"
            name="image"
            class="form-control @error('image') is-invalid @enderror"
            accept=".jpg,.jpeg,.png,.webp">
        <small class="text-muted">JPG, JPEG, PNG or WEBP. Maximum 5MB.</small>

        @error('image')
        <div class="text-danger small">{{ $message }}</div>
        @enderror

        @if (!empty($collection?->image))
        <div class="mt-3">
            <small class="text-muted d-block mb-2">Current Image</small>
            <img
                src="{{ asset('storage/' . ltrim($collection->image, '/')) }}"
                alt="Collection image"
                width="120"
                height="120"
                class="rounded border"
                style="object-fit: cover;">
        </div>
        @endif
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Collection Banner</label>
        <input
            type="file"
            name="banner"
            class="form-control @error('banner') is-invalid @enderror"
            accept=".jpg,.jpeg,.png,.webp">
        <small class="text-muted">JPG, JPEG, PNG or WEBP. Maximum 10MB.</small>

        @error('banner')
        <div class="text-danger small">{{ $message }}</div>
        @enderror

        @if (!empty($collection?->banner))
        <div class="mt-3">
            <small class="text-muted d-block mb-2">Current Banner</small>
            <img
                src="{{ asset('storage/' . ltrim($collection->banner, '/')) }}"
                alt="Collection banner"
                width="220"
                height="100"
                class="rounded border"
                style="object-fit: cover;">
        </div>
        @endif
    </div>
</div>

{{-- SEO --}}
<div class="row mt-3">
    <div class="col-12 mb-3">
        <h6 class="fw-semibold">SEO Information</h6>
        <hr>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Meta Title</label>
        <input
            type="text"
            name="meta_title"
            class="form-control @error('meta_title') is-invalid @enderror"
            value="{{ old('meta_title', $collection->meta_title ?? '') }}"
            placeholder="SEO title">
        @error('meta_title')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Meta Description</label>
        <textarea
            name="meta_description"
            rows="2"
            class="form-control @error('meta_description') is-invalid @enderror"
            placeholder="SEO description">{{ old('meta_description', $collection->meta_description ?? '') }}</textarea>
        @error('meta_description')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Schedule & Status --}}
<div class="row mt-3">
    <div class="col-12 mb-3">
        <h6 class="fw-semibold">Schedule & Settings</h6>
        <hr>
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Sort Order <span class="text-danger">*</span></label>
        <input
            type="number"
            name="sort_order"
            min="0"
            class="form-control @error('sort_order') is-invalid @enderror"
            value="{{ old('sort_order', $collection->sort_order ?? 0) }}"
            required>
        @error('sort_order')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Start Date & Time</label>
        <input
            type="datetime-local"
            name="starts_at"
            class="form-control @error('starts_at') is-invalid @enderror"
            value="{{ old('starts_at', isset($collection?->starts_at) ? $collection->starts_at->format('Y-m-d\TH:i') : '') }}">
        @error('starts_at')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">End Date & Time</label>
        <input
            type="datetime-local"
            name="ends_at"
            class="form-control @error('ends_at') is-invalid @enderror"
            value="{{ old('ends_at', isset($collection?->ends_at) ? $collection->ends_at->format('Y-m-d\TH:i') : '') }}">
        @error('ends_at')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label d-block">Status</label>

        <input type="hidden" name="status" value="0">

        <div class="form-check form-switch">
            <input
                type="checkbox"
                name="status"
                value="1"
                class="form-check-input"
                id="collectionStatus"
                @checked((bool) old('status', $collection->status ?? true))>

            <label class="form-check-label" for="collectionStatus">
                Active
            </label>
        </div>
    </div>
</div>

{{-- Product Assignment --}}
<div class="row mt-4">
    <div class="col-12 mb-3">
        <h6 class="fw-semibold">Assign Products</h6>
        <p class="text-muted small mb-2">
            Select the products that should appear in this collection.
            You can also define their display order.
        </p>
        <hr>
    </div>

    @if ($products->isNotEmpty())
    <div class="col-12">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 60px;" class="text-center">Select</th>
                        <th>Product</th>
                        <th>SKU</th>
                        <th style="width: 160px;">Display Order</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($products as $product)
                    @php
                    $selectedProduct = ($selectedProducts ?? collect())
                    ->firstWhere('id', $product->id);
                    @endphp

                    <tr>
                        <td class="text-center">
                            <input
                                type="checkbox"
                                name="product_ids[]"
                                value="{{ $product->id }}"
                                class="form-check-input"
                                @checked(in_array((int) $product->id, $selectedProductIds))>
                        </td>

                        <td>
                            <span class="fw-semibold">{{ $product->name }}</span>
                        </td>

                        <td>
                            <span class="text-muted">{{ $product->sku }}</span>
                        </td>

                        <td>
                            <input
                                type="number"
                                name="product_sort_orders[{{ $product->id }}]"
                                min="0"
                                class="form-control form-control-sm"
                                value="{{ old('product_sort_orders.' . $product->id, $selectedProduct?->pivot?->sort_order ?? 0) }}">
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @else
    <div class="col-12">
        <div class="alert alert-warning mb-0">
            No products available. Please create products first.
        </div>
    </div>
    @endif
</div>

{{-- Form Actions --}}
<div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-3 border-top">
    <a href="{{ route('admin.collections.index') }}" class="btn btn-light border">
        Cancel
    </a>

    <button type="submit" class="btn btn-primary">
        <i class="bx bx-save me-1"></i>
        {{ isset($collection) ? 'Update Collection' : 'Create Collection' }}
    </button>
</div>