@php
$selectedAttributeValueIds = collect(
old('attribute_value_ids', $selectedAttributeValues ?? [])
)->map(fn ($id) => (string) $id)->all();
@endphp

{{-- Basic Information --}}
<div class="card radius-10 mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="bx bx-layer me-1"></i>
            Variant Information
        </h6>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-md-6">
                <label for="name" class="form-label">
                    Variant Name <span class="text-danger">*</span>
                </label>

                <input
                    type="text"
                    name="name"
                    id="name"
                    class="form-control @error('name') is-invalid @enderror"
                    value="{{ old('name', $variant?->name ?? '') }}"
                    maxlength="255"
                    placeholder="e.g. Black / Medium"
                    required>

                @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="sku" class="form-label">
                    Variant SKU <span class="text-danger">*</span>
                </label>

                <input
                    type="text"
                    name="sku"
                    id="sku"
                    class="form-control @error('sku') is-invalid @enderror"
                    value="{{ old('sku', $variant?->sku ?? '') }}"
                    maxlength="255"
                    placeholder="e.g. BAG-001-BLK-M"
                    required>

                @error('sku')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="barcode" class="form-label">Barcode</label>

                <input
                    type="text"
                    name="barcode"
                    id="barcode"
                    class="form-control @error('barcode') is-invalid @enderror"
                    value="{{ old('barcode', $variant?->barcode ?? '') }}"
                    maxlength="255"
                    placeholder="Barcode number">

                @error('barcode')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="sort_order" class="form-label">Sort Order</label>

                <input
                    type="number"
                    name="sort_order"
                    id="sort_order"
                    min="0"
                    class="form-control @error('sort_order') is-invalid @enderror"
                    value="{{ old('sort_order', $variant?->sort_order ?? 0) }}">

                @error('sort_order')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

        </div>
    </div>
</div>

{{-- Pricing --}}
<div class="card radius-10 mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="bx bx-money me-1"></i>
            Variant Pricing
        </h6>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-md-4">
                <label for="price" class="form-label">Variant Price</label>

                <input
                    type="number"
                    name="price"
                    id="price"
                    step="0.01"
                    min="0"
                    max="9999999999.99"
                    class="form-control @error('price') is-invalid @enderror"
                    value="{{ old('price', $variant?->price ?? '') }}"
                    placeholder="Leave blank for product price">

                @error('price')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <small class="text-muted">
                    Blank means the parent product's regular price.
                </small>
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
                    value="{{ old('compare_at_price', $variant?->compare_at_price ?? '') }}"
                    placeholder="Original price">

                @error('compare_at_price')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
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
                    value="{{ old('cost_price', $variant?->cost_price ?? '') }}"
                    placeholder="Purchase cost">

                @error('cost_price')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="weight" class="form-label">Weight</label>

                <input
                    type="number"
                    name="weight"
                    id="weight"
                    step="0.001"
                    min="0"
                    max="9999999.999"
                    class="form-control @error('weight') is-invalid @enderror"
                    value="{{ old('weight', $variant?->weight ?? '') }}"
                    placeholder="0.000">

                @error('weight')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <small class="text-muted">Weight unit follows your store settings.</small>
            </div>

        </div>
    </div>
</div>

{{-- Attributes --}}
<div class="card radius-10 mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="bx bx-slider-alt me-1"></i>
            Variant Attributes
        </h6>
    </div>

    <div class="card-body">
        @if ($attributes->isNotEmpty())
        <div class="row g-3">

            @foreach ($attributes as $attribute)
            @php
            $selectedValueId = collect($attribute->values)
            ->first(fn ($value) => in_array(
            (string) $value->id,
            $selectedAttributeValueIds,
            true
            ))?->id;
            @endphp

            <div class="col-md-6">
                <label for="attribute_{{ $attribute->id }}" class="form-label">
                    {{ $attribute->name }}

                    @if ($attribute->type)
                    <small class="text-muted">
                        ({{ ucfirst($attribute->type) }})
                    </small>
                    @endif
                </label>

                <select
                    name="attribute_value_ids[]"
                    id="attribute_{{ $attribute->id }}"
                    class="form-select @error('attribute_value_ids') is-invalid @enderror"
                    @disabled($attribute->values->isEmpty())>

                    <option value="">Select {{ $attribute->name }}</option>

                    @foreach ($attribute->values as $value)
                    <option
                        value="{{ $value->id }}"
                        @selected((string) $value->id === (string) $selectedValueId)>

                        {{ $value->value }}

                        @if ($value->color_code)
                        — {{ $value->color_code }}
                        @endif
                    </option>
                    @endforeach
                </select>

                @if ($attribute->values->isEmpty())
                <small class="text-muted">
                    No active values available for this attribute.
                </small>
                @endif
            </div>
            @endforeach

        </div>

        @error('attribute_value_ids')
        <div class="text-danger small mt-2">{{ $message }}</div>
        @enderror

        @else
        <div class="alert alert-info mb-0">
            <i class="bx bx-info-circle me-1"></i>
            No active attributes are available.
            Create Attributes and Attribute Values before assigning them to variants.
        </div>
        @endif

        <small class="text-muted d-block mt-3">
            Select one value from each attribute. Leave an attribute blank if it does not apply.
        </small>
    </div>
</div>

{{-- Status --}}
<div class="card radius-10 mb-4">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="bx bx-cog me-1"></i>
            Variant Settings
        </h6>
    </div>

    <div class="card-body">
        <input type="hidden" name="status" value="0">

        <div class="form-check form-switch">
            <input
                type="checkbox"
                name="status"
                id="status"
                value="1"
                class="form-check-input"
                @checked(old('status', $variant?->status ?? true))>

            <label for="status" class="form-check-label">
                Active Variant
            </label>
        </div>

        <small class="text-muted">
            Inactive variants will not be available for normal storefront selection.
        </small>
    </div>
</div>

{{-- Form Actions --}}
<div class="d-flex flex-wrap justify-content-end gap-2 mb-4">
    <a href="{{ route('admin.products.variants.index', $product) }}"
        class="btn btn-light border">
        <i class="bx bx-x me-1"></i>
        Cancel
    </a>

    <button type="submit" class="btn btn-primary">
        <i class="bx bx-save me-1"></i>
        {{ $variant ? 'Update Variant' : 'Save Variant' }}
    </button>
</div>