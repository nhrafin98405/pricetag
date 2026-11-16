@csrf

@php
$product = $product ?? null;

$selectedCategoryIds = collect(
old('category_ids', $product ? $product->categories->pluck('id')->all() : [])
)->map(fn ($id) => (string) $id)->all();

$selectedCollectionIds = collect(
old('collection_ids', $product ? $product->collections->pluck('id')->all() : [])
)->map(fn ($id) => (string) $id)->all();

$existingMedia = $product
? $product->media->sortBy('sort_order')->values()
: collect();

$existingImages = $existingMedia->where('type', 'image');
$existingVideos = $existingMedia->where('type', 'video');

$primaryImage = $existingImages->first(
fn ($media) => $media->is_primary
);

$oldDeleteMediaIds = array_map(
'strval',
old('delete_media_ids', [])
);
@endphp

{{-- =========================================================
     1. BASIC INFORMATION
========================================================= --}}
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="bx bx-package me-1"></i>
            Basic Information
        </h6>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-md-8">
                <label for="name" class="form-label">
                    Product Name <span class="text-danger">*</span>
                </label>

                <input
                    type="text"
                    name="name"
                    id="name"
                    class="form-control @error('name') is-invalid @enderror"
                    value="{{ old('name', $product?->name ?? '') }}"
                    maxlength="255"
                    placeholder="e.g. Premium Leather Handbag"
                    required>

                @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="product_type" class="form-label">
                    Product Type <span class="text-danger">*</span>
                </label>

                <select
                    name="product_type"
                    id="product_type"
                    class="form-select @error('product_type') is-invalid @enderror"
                    required>

                    <option
                        value="simple"
                        @selected(old('product_type', $product?->product_type ?? 'simple') === 'simple')>
                        Simple Product
                    </option>

                    <option
                        value="variable"
                        @selected(old('product_type', $product?->product_type ?? 'simple') === 'variable')>
                        Variable Product
                    </option>
                </select>

                @error('product_type')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <small class="text-muted">
                    Variable products can have multiple variants.
                </small>
            </div>

            <div class="col-md-6">
                <label for="slug" class="form-label">Product Slug</label>

                <input
                    type="text"
                    name="slug"
                    id="slug"
                    class="form-control @error('slug') is-invalid @enderror"
                    value="{{ old('slug', $product?->slug ?? '') }}"
                    maxlength="255"
                    placeholder="premium-leather-handbag">

                @error('slug')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <small class="text-muted">
                    Leave blank to generate automatically.
                </small>
            </div>

            <div class="col-md-3">
                <label for="sku" class="form-label">SKU</label>

                <input
                    type="text"
                    name="sku"
                    id="sku"
                    class="form-control @error('sku') is-invalid @enderror"
                    value="{{ old('sku', $product?->sku ?? '') }}"
                    maxlength="255"
                    placeholder="BAG-001">

                @error('sku')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="barcode" class="form-label">Barcode</label>

                <input
                    type="text"
                    name="barcode"
                    id="barcode"
                    class="form-control @error('barcode') is-invalid @enderror"
                    value="{{ old('barcode', $product?->barcode ?? '') }}"
                    maxlength="255"
                    placeholder="Barcode number">

                @error('barcode')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="brand" class="form-label">Brand</label>

                <input
                    type="text"
                    name="brand"
                    id="brand"
                    class="form-control @error('brand') is-invalid @enderror"
                    value="{{ old('brand', $product?->brand ?? '') }}"
                    maxlength="255"
                    placeholder="e.g. PriceTag">

                @error('brand')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="published_at" class="form-label">Publish Date</label>

                <input
                    type="datetime-local"
                    name="published_at"
                    id="published_at"
                    class="form-control @error('published_at') is-invalid @enderror"
                    value="{{ old(
                        'published_at',
                        $product?->published_at
                            ? $product->published_at->format('Y-m-d\TH:i')
                            : ''
                    ) }}">

                @error('published_at')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="short_description" class="form-label">
                    Short Description
                </label>

                <textarea
                    name="short_description"
                    id="short_description"
                    rows="3"
                    maxlength="1000"
                    class="form-control @error('short_description') is-invalid @enderror"
                    placeholder="A short summary of the product...">{{ old('short_description', $product?->short_description ?? '') }}</textarea>

                @error('short_description')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="description" class="form-label">
                    Full Description
                </label>

                <textarea
                    name="description"
                    id="description"
                    rows="6"
                    class="form-control @error('description') is-invalid @enderror"
                    placeholder="Write the full product description...">{{ old('description', $product?->description ?? '') }}</textarea>

                @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

        </div>
    </div>
</div>

{{-- =========================================================
     2. PRICING AND TAX
========================================================= --}}
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="bx bx-money me-1"></i>
            Pricing & Tax
        </h6>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-md-4">
                <label for="price" class="form-label">
                    Regular Price <span class="text-danger">*</span>
                </label>

                <input
                    type="number"
                    name="price"
                    id="price"
                    step="0.01"
                    min="0"
                    max="9999999999.99"
                    class="form-control @error('price') is-invalid @enderror"
                    value="{{ old('price', $product?->price ?? '') }}"
                    placeholder="0.00"
                    required>

                @error('price')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="compare_at_price" class="form-label">
                    Compare-at Price
                </label>

                <input
                    type="number"
                    name="compare_at_price"
                    id="compare_at_price"
                    step="0.01"
                    min="0"
                    max="9999999999.99"
                    class="form-control @error('compare_at_price') is-invalid @enderror"
                    value="{{ old('compare_at_price', $product?->compare_at_price ?? '') }}"
                    placeholder="Original price">

                @error('compare_at_price')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <small class="text-muted">For displaying a discount.</small>
            </div>

            <div class="col-md-4">
                <label for="cost_price" class="form-label">Cost Price</label>

                <input
                    type="number"
                    name="cost_price"
                    id="cost_price"
                    step="0.01"
                    min="0"
                    max="9999999999.99"
                    class="form-control @error('cost_price') is-invalid @enderror"
                    value="{{ old('cost_price', $product?->cost_price ?? '') }}"
                    placeholder="Purchase cost">

                @error('cost_price')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="tax_class" class="form-label">Tax Class</label>

                <input
                    type="text"
                    name="tax_class"
                    id="tax_class"
                    class="form-control @error('tax_class') is-invalid @enderror"
                    value="{{ old('tax_class', $product?->tax_class ?? '') }}"
                    maxlength="255"
                    placeholder="e.g. standard">

                @error('tax_class')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="tax_rate" class="form-label">Tax Rate (%)</label>

                <input
                    type="number"
                    name="tax_rate"
                    id="tax_rate"
                    step="0.01"
                    min="0"
                    max="100"
                    class="form-control @error('tax_rate') is-invalid @enderror"
                    value="{{ old('tax_rate', $product?->tax_rate ?? '') }}"
                    placeholder="0">

                @error('tax_rate')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

        </div>
    </div>
</div>

{{-- =========================================================
     3. CATEGORIES AND COLLECTIONS
========================================================= --}}
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="bx bx-category me-1"></i>
            Categories & Collections
        </h6>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-md-6">
                <label for="category_ids" class="form-label">Categories</label>

                <select
                    name="category_ids[]"
                    id="category_ids"
                    class="form-select @error('category_ids') is-invalid @enderror"
                    multiple
                    size="6">

                    @foreach ($categories as $category)
                    <option
                        value="{{ $category->id }}"
                        @selected(in_array((string) $category->id, $selectedCategoryIds, true))>
                        {{ $category->name }}
                    </option>
                    @endforeach
                </select>

                @error('category_ids')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                @error('category_ids.*')
                <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror

                <small class="text-muted">
                    Hold Ctrl (Windows) to select multiple categories.
                </small>
            </div>

            <div class="col-md-6">
                <label for="collection_ids" class="form-label">Collections</label>

                <select
                    name="collection_ids[]"
                    id="collection_ids"
                    class="form-select @error('collection_ids') is-invalid @enderror"
                    multiple
                    size="6">

                    @foreach ($collections as $collection)
                    <option
                        value="{{ $collection->id }}"
                        @selected(in_array((string) $collection->id, $selectedCollectionIds, true))>
                        {{ $collection->name }}
                    </option>
                    @endforeach
                </select>

                @error('collection_ids')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                @error('collection_ids.*')
                <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror

                <small class="text-muted">
                    Hold Ctrl (Windows) to select multiple collections.
                </small>
            </div>

        </div>
    </div>
</div>

{{-- =========================================================
     4. INVENTORY AND ORDER SETTINGS
========================================================= --}}
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="bx bx-package me-1"></i>
            Inventory & Order Settings
        </h6>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-md-6">
                <label for="min_order_quantity" class="form-label">
                    Minimum Order Quantity <span class="text-danger">*</span>
                </label>

                <input
                    type="number"
                    name="min_order_quantity"
                    id="min_order_quantity"
                    min="1"
                    class="form-control @error('min_order_quantity') is-invalid @enderror"
                    value="{{ old('min_order_quantity', $product?->min_order_quantity ?? 1) }}"
                    required>

                @error('min_order_quantity')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="max_order_quantity" class="form-label">
                    Maximum Order Quantity
                </label>

                <input
                    type="number"
                    name="max_order_quantity"
                    id="max_order_quantity"
                    min="1"
                    class="form-control @error('max_order_quantity') is-invalid @enderror"
                    value="{{ old('max_order_quantity', $product?->max_order_quantity ?? '') }}"
                    placeholder="Leave blank for no limit">

                @error('max_order_quantity')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input type="hidden" name="track_inventory" value="0">

                    <input
                        type="checkbox"
                        name="track_inventory"
                        id="track_inventory"
                        value="1"
                        class="form-check-input"
                        @checked((bool) old('track_inventory', $product?->track_inventory ?? true))>

                    <label for="track_inventory" class="form-check-label">
                        Track Inventory
                    </label>
                </div>

                @error('track_inventory')
                <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input type="hidden" name="allow_backorder" value="0">

                    <input
                        type="checkbox"
                        name="allow_backorder"
                        id="allow_backorder"
                        value="1"
                        class="form-check-input"
                        @checked((bool) old('allow_backorder', $product?->allow_backorder ?? false))>

                    <label for="allow_backorder" class="form-check-label">
                        Allow Backorders
                    </label>
                </div>

                @error('allow_backorder')
                <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

        </div>
    </div>
</div>

{{-- =========================================================
     5. SHIPPING AND DIMENSIONS
========================================================= --}}
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="bx bx-package me-1"></i>
            Shipping & Dimensions
        </h6>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-12">
                <div class="form-check form-switch">
                    <input type="hidden" name="requires_shipping" value="0">

                    <input
                        type="checkbox"
                        name="requires_shipping"
                        id="requires_shipping"
                        value="1"
                        class="form-check-input"
                        @checked((bool) old('requires_shipping', $product?->requires_shipping ?? true))>

                    <label for="requires_shipping" class="form-check-label">
                        This product requires shipping
                    </label>
                </div>

                @error('requires_shipping')
                <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="weight" class="form-label">Weight</label>

                <input
                    type="number"
                    name="weight"
                    id="weight"
                    step="0.001"
                    min="0"
                    max="9999999.999"
                    class="form-control @error('weight') is-invalid @enderror"
                    value="{{ old('weight', $product?->weight ?? '') }}"
                    placeholder="0.000">

                @error('weight')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="length" class="form-label">Length</label>

                <input
                    type="number"
                    name="length"
                    id="length"
                    step="0.01"
                    min="0"
                    max="99999999.99"
                    class="form-control @error('length') is-invalid @enderror"
                    value="{{ old('length', $product?->length ?? '') }}"
                    placeholder="0.00">

                @error('length')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="width" class="form-label">Width</label>

                <input
                    type="number"
                    name="width"
                    id="width"
                    step="0.01"
                    min="0"
                    max="99999999.99"
                    class="form-control @error('width') is-invalid @enderror"
                    value="{{ old('width', $product?->width ?? '') }}"
                    placeholder="0.00">

                @error('width')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="height" class="form-label">Height</label>

                <input
                    type="number"
                    name="height"
                    id="height"
                    step="0.01"
                    min="0"
                    max="99999999.99"
                    class="form-control @error('height') is-invalid @enderror"
                    value="{{ old('height', $product?->height ?? '') }}"
                    placeholder="0.00">

                @error('height')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

        </div>
    </div>
</div>

{{-- =========================================================
     6. PRODUCT IMAGES AND VIDEO
========================================================= --}}
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="bx bx-images me-1"></i>
            Product Images & Video
        </h6>
    </div>

    <div class="card-body">

        {{-- EXISTING IMAGES --}}
        @if ($existingImages->isNotEmpty())
        <div class="mb-4">
            <label class="form-label">Existing Images</label>

            <div class="row g-3">
                @foreach ($existingImages as $media)
                <div class="col-6 col-md-3 col-lg-2">
                    <div class="border rounded p-2 h-100">

                        <img
                            src="{{ $media->external_url ?: asset('storage/' . ltrim($media->file_path ?? '', '/')) }}"
                            alt="{{ $media->alt_text ?: ($product?->name ?? 'Product image') }}"
                            class="img-fluid rounded w-100"
                            style="height: 140px; object-fit: cover;">

                        @if ($media->is_primary)
                        <span class="badge bg-primary mt-2">
                            Primary Image
                        </span>
                        @endif

                        <div class="form-check mt-2">
                            <input
                                type="checkbox"
                                name="delete_media_ids[]"
                                id="delete_media_{{ $media->id }}"
                                value="{{ $media->id }}"
                                class="form-check-input"
                                @checked(in_array((string) $media->id, $oldDeleteMediaIds, true))>

                            <label
                                for="delete_media_{{ $media->id }}"
                                class="form-check-label small text-danger">
                                Delete image
                            </label>
                        </div>

                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- EXISTING VIDEOS --}}
        @if ($existingVideos->isNotEmpty())
        <div class="mb-4">
            <label class="form-label">Existing Videos</label>

            <div class="row g-3">
                @foreach ($existingVideos as $media)
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="border rounded p-3 h-100">

                        @if ($media->source_type === 'upload' && $media->file_path)
                        <video
                            controls
                            preload="metadata"
                            class="w-100 rounded"
                            style="max-height: 240px; background: #000;">

                            <source
                                src="{{ asset('storage/' . ltrim($media->file_path, '/')) }}"
                                type="{{ $media->mime_type ?: 'video/mp4' }}">

                            Your browser does not support this video.
                        </video>

                        @elseif ($media->external_url)
                        <div class="py-3">
                            <i class="bx bx-video fs-1 text-primary"></i>

                            <p class="small text-muted mb-2">
                                External video
                            </p>

                            <a
                                href="{{ $media->external_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-outline-primary btn-sm">
                                <i class="bx bx-link-external me-1"></i>
                                Open External Video
                            </a>
                        </div>

                        @else
                        <div class="alert alert-warning mb-0">
                            Video source is unavailable.
                        </div>
                        @endif

                        <div class="small text-muted mt-2">
                            Source: {{ ucfirst($media->source_type ?? 'unknown') }}
                        </div>

                        @if ($media->title)
                        <div class="small mt-1">
                            {{ $media->title }}
                        </div>
                        @endif

                        <div class="form-check mt-3">
                            <input
                                type="checkbox"
                                name="delete_media_ids[]"
                                id="delete_media_{{ $media->id }}"
                                value="{{ $media->id }}"
                                class="form-check-input"
                                @checked(in_array((string) $media->id, $oldDeleteMediaIds, true))>

                            <label
                                for="delete_media_{{ $media->id }}"
                                class="form-check-label small text-danger">
                                Delete video
                            </label>
                        </div>

                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- NEW IMAGE UPLOAD --}}
        <div class="row g-3">

            <div class="col-12">
                <label for="media_images" class="form-label">
                    Upload Product Images
                </label>

                <input
                    type="file"
                    name="media_images[]"
                    id="media_images"
                    class="form-control @error('media_images') is-invalid @enderror"
                    accept=".jpg,.jpeg,.png,.webp"
                    multiple>

                @error('media_images')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                @error('media_images.*')
                <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror

                <small class="text-muted">
                    JPG, JPEG, PNG or WebP. Maximum 5 MB per image, up to 20 images.
                </small>

                <div id="product-image-preview" class="row g-3 mt-1"></div>
            </div>

            {{-- PRIMARY IMAGE SELECTION --}}
            <div class="col-12">
                <label class="form-label d-block">Primary Image</label>

                <div class="form-text mb-2">
                    Select one uploaded image as the primary image.
                    If no image is selected, the backend will choose a primary image automatically.
                </div>

                <div id="primary-image-selection" class="row g-2">
                    <div class="col-12 text-muted small">
                        Select images above to choose a primary image.
                    </div>
                </div>

                @error('primary_image')
                <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            {{-- NEW VIDEO UPLOAD --}}
            <div class="col-12">
                <label for="media_video" class="form-label">
                    Upload Product Video
                </label>

                <input
                    type="file"
                    name="media_video"
                    id="media_video"
                    class="form-control @error('media_video') is-invalid @enderror"
                    accept=".mp4,.webm,.mov,video/mp4,video/webm,video/quicktime">

                @error('media_video')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <small class="text-muted">
                    Supported formats: MP4, WebM and MOV. Maximum size: 50 MB.
                </small>

                <div id="product-video-preview" class="mt-3"></div>
            </div>

            {{-- EXTERNAL VIDEO URL --}}
            <div class="col-12">
                <label for="external_video_url" class="form-label">
                    External Product Video URL
                </label>

                <input
                    type="url"
                    name="external_video_url"
                    id="external_video_url"
                    maxlength="2048"
                    class="form-control @error('external_video_url') is-invalid @enderror"
                    value="{{ old('external_video_url', '') }}"
                    placeholder="https://www.youtube.com/watch?v=...">

                @error('external_video_url')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <small class="text-muted">
                    Optional. Provide a valid external video URL.
                </small>
            </div>

        </div>

        @error('delete_media_ids')
        <div class="text-danger small mt-3">{{ $message }}</div>
        @enderror

        @error('delete_media_ids.*')
        <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror

    </div>
</div>

{{-- =========================================================
     7. SEO
========================================================= --}}
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="bx bx-search-alt me-1"></i>
            Search Engine Optimization
        </h6>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-md-6">
                <label for="meta_title" class="form-label">SEO Meta Title</label>

                <input
                    type="text"
                    name="meta_title"
                    id="meta_title"
                    maxlength="255"
                    class="form-control @error('meta_title') is-invalid @enderror"
                    value="{{ old('meta_title', $product?->meta_title ?? '') }}"
                    placeholder="SEO title">

                @error('meta_title')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="meta_keywords" class="form-label">SEO Keywords</label>

                <textarea
                    name="meta_keywords"
                    id="meta_keywords"
                    rows="3"
                    maxlength="1000"
                    class="form-control @error('meta_keywords') is-invalid @enderror"
                    placeholder="premium bag, leather handbag, fashion">{{ old('meta_keywords', $product?->meta_keywords ?? '') }}</textarea>

                @error('meta_keywords')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="meta_description" class="form-label">
                    SEO Meta Description
                </label>

                <textarea
                    name="meta_description"
                    id="meta_description"
                    rows="3"
                    maxlength="1000"
                    class="form-control @error('meta_description') is-invalid @enderror"
                    placeholder="Short description for search engine results...">{{ old('meta_description', $product?->meta_description ?? '') }}</textarea>

                @error('meta_description')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

        </div>
    </div>
</div>

{{-- =========================================================
     8. PUBLISHING AND DISPLAY SETTINGS
========================================================= --}}
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="bx bx-cog me-1"></i>
            Publishing & Display Settings
        </h6>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-md-6">
                <label for="sort_order" class="form-label">
                    Sort Order <span class="text-danger">*</span>
                </label>

                <input
                    type="number"
                    name="sort_order"
                    id="sort_order"
                    min="0"
                    max="4294967295"
                    class="form-control @error('sort_order') is-invalid @enderror"
                    value="{{ old('sort_order', $product?->sort_order ?? 0) }}"
                    required>

                @error('sort_order')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input type="hidden" name="featured" value="0">

                    <input
                        type="checkbox"
                        name="featured"
                        id="featured"
                        value="1"
                        class="form-check-input"
                        @checked((bool) old('featured', $product?->featured ?? false))>

                    <label for="featured" class="form-check-label">
                        Featured Product
                    </label>
                </div>

                @error('featured')
                <div class="text-danger small ms-2">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input type="hidden" name="status" value="0">

                    <input
                        type="checkbox"
                        name="status"
                        id="status"
                        value="1"
                        class="form-check-input"
                        @checked((bool) old('status', $product?->status ?? true))>

                    <label for="status" class="form-check-label">
                        Active Product
                    </label>
                </div>

                @error('status')
                <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

        </div>
    </div>
</div>

{{-- =========================================================
     FORM ACTIONS
========================================================= --}}
<div class="d-flex flex-wrap gap-2 mb-4">
    <button type="submit" class="btn btn-primary">
        <i class="bx bx-save me-1"></i>
        {{ $product ? 'Update Product' : 'Create Product' }}
    </button>

    <a href="{{ route('admin.products.index') }}" class="btn btn-light border">
        Cancel
    </a>
</div>

{{-- =========================================================
     IMAGE PREVIEW AND PRIMARY IMAGE SELECTION
========================================================= --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const imageInput = document.getElementById('media_images');
        const previewContainer = document.getElementById('product-image-preview');
        const primaryContainer = document.getElementById('primary-image-selection');

        if (!imageInput || !previewContainer || !primaryContainer) {
            return;
        }

        const previouslySelectedPrimary = @json(old('primary_image', ''));

        function renderImagePreviews() {
            previewContainer.replaceChildren();
            primaryContainer.replaceChildren();

            const files = Array.from(imageInput.files || []);

            if (files.length === 0) {
                const emptyMessage = document.createElement('div');
                emptyMessage.className = 'col-12 text-muted small';
                emptyMessage.textContent =
                    'Select images above to choose a primary image.';

                primaryContainer.appendChild(emptyMessage);
                return;
            }

            files.forEach(function(file, index) {
                const previewColumn = document.createElement('div');
                previewColumn.className = 'col-6 col-md-3 col-lg-2';

                const previewCard = document.createElement('div');
                previewCard.className = 'border rounded p-2 h-100';

                const image = document.createElement('img');
                image.className = 'img-fluid rounded w-100';
                image.style.height = '120px';
                image.style.objectFit = 'cover';
                image.alt = file.name;

                const fileName = document.createElement('div');
                fileName.className = 'small text-truncate mt-2';
                fileName.textContent = file.name;

                const fileSize = document.createElement('div');
                fileSize.className = 'text-muted small';
                fileSize.textContent = (file.size / 1024).toFixed(1) + ' KB';

                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();

                    reader.onload = function(event) {
                        image.src = event.target.result;
                    };

                    reader.readAsDataURL(file);
                } else {
                    image.alt = 'Invalid image file';
                }

                previewCard.append(image, fileName, fileSize);
                previewColumn.appendChild(previewCard);
                previewContainer.appendChild(previewColumn);

                const radioColumn = document.createElement('div');
                radioColumn.className = 'col-12 col-md-6';

                const wrapper = document.createElement('div');
                wrapper.className = 'form-check border rounded p-3 ps-5';

                const radio = document.createElement('input');
                radio.type = 'radio';
                radio.name = 'primary_image';
                radio.id = 'primary_image_' + index;
                radio.value = String(index);
                radio.className = 'form-check-input';
                radio.checked =
                    String(previouslySelectedPrimary) === String(index);

                const label = document.createElement('label');
                label.className = 'form-check-label';
                label.htmlFor = radio.id;
                label.textContent =
                    'Use image ' + (index + 1) + ' as primary';

                wrapper.append(radio, label);
                radioColumn.appendChild(wrapper);
                primaryContainer.appendChild(radioColumn);
            });
        }

        imageInput.addEventListener('change', renderImagePreviews);
        renderImagePreviews();
    });
</script>

{{-- =========================================================
     VIDEO PREVIEW
========================================================= --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const videoInput = document.getElementById('media_video');
        const videoPreview = document.getElementById('product-video-preview');

        if (!videoInput || !videoPreview) {
            return;
        }

        let currentVideoUrl = null;

        videoInput.addEventListener('change', function() {
            videoPreview.replaceChildren();

            if (currentVideoUrl) {
                URL.revokeObjectURL(currentVideoUrl);
                currentVideoUrl = null;
            }

            const file = videoInput.files && videoInput.files[0];

            if (!file) {
                return;
            }

            const allowedTypes = [
                'video/mp4',
                'video/webm',
                'video/quicktime'
            ];

            const allowedExtensions = /\.(mp4|webm|mov)$/i;

            if (
                !allowedTypes.includes(file.type) &&
                !allowedExtensions.test(file.name)
            ) {
                videoInput.value = '';

                const error = document.createElement('div');
                error.className = 'alert alert-danger mt-2';
                error.textContent =
                    'Please select an MP4, WebM or MOV video.';

                videoPreview.appendChild(error);
                return;
            }

            const maxSize = 50 * 1024 * 1024;

            if (file.size > maxSize) {
                videoInput.value = '';

                const error = document.createElement('div');
                error.className = 'alert alert-danger mt-2';
                error.textContent =
                    'Video size must not exceed 50 MB.';

                videoPreview.appendChild(error);
                return;
            }

            currentVideoUrl = URL.createObjectURL(file);

            const video = document.createElement('video');
            video.controls = true;
            video.preload = 'metadata';
            video.className = 'w-100 rounded';
            video.style.maxHeight = '280px';
            video.style.background = '#000';
            video.src = currentVideoUrl;

            const details = document.createElement('div');
            details.className = 'small text-muted mt-2';
            details.textContent =
                file.name + ' · ' +
                (file.size / (1024 * 1024)).toFixed(2) + ' MB';

            videoPreview.append(video, details);
        });

        window.addEventListener('beforeunload', function() {
            if (currentVideoUrl) {
                URL.revokeObjectURL(currentVideoUrl);
            }
        });
    });
</script>