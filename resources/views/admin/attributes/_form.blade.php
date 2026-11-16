@php
$attributeTypes = config('attributes.types', []);
@endphp

@csrf

<div class="row g-3">

    {{-- Attribute Name --}}
    <div class="col-md-6">
        <label for="name" class="form-label">
            Attribute Name <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="name"
            id="name"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $attribute->name ?? '') }}"
            maxlength="255"
            placeholder="e.g. Size, Color, Material"
            required>

        @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Slug --}}
    <div class="col-md-6">
        <label for="slug" class="form-label">Slug</label>

        <input
            type="text"
            name="slug"
            id="slug"
            class="form-control @error('slug') is-invalid @enderror"
            value="{{ old('slug', $attribute->slug ?? '') }}"
            maxlength="255"
            placeholder="e.g. product-size">

        @error('slug')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <small class="text-muted">
            Leave blank to generate automatically.
        </small>
    </div>

    {{-- Attribute Type --}}
    <div class="col-md-6">
        <label for="type" class="form-label">
            Attribute Type <span class="text-danger">*</span>
        </label>

        <select
            name="type"
            id="type"
            class="form-select @error('type') is-invalid @enderror"
            required>

            <option value="">Select Attribute Type</option>

            @foreach ($attributeTypes as $key => $type)
            <option
                value="{{ $key }}"
                @selected(old('type', $attribute->type ?? 'select') === $key)>

                {{ $type['label'] }}

                {{ ($type['variant_compatible'] ?? false)
                        ? ' - Variant'
                        : ' - Specification' }}

            </option>
            @endforeach

        </select>

        @error('type')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <small class="text-muted">
            Variant types can be assigned to product variants.
        </small>
    </div>

    {{-- Sort Order --}}
    <div class="col-md-6">
        <label for="sort_order" class="form-label">Sort Order</label>

        <input
            type="number"
            name="sort_order"
            id="sort_order"
            min="0"
            max="4294967295"
            class="form-control @error('sort_order') is-invalid @enderror"
            value="{{ old('sort_order', $attribute->sort_order ?? 0) }}">

        @error('sort_order')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Description --}}
    <div class="col-12">
        <label for="description" class="form-label">Description</label>

        <textarea
            name="description"
            id="description"
            rows="4"
            class="form-control @error('description') is-invalid @enderror"
            placeholder="Describe this attribute...">{{ old('description', $attribute->description ?? '') }}</textarea>

        @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Status --}}
    <div class="col-12">
        <div class="form-check form-switch">

            <input type="hidden" name="status" value="0">

            <input
                type="checkbox"
                name="status"
                id="status"
                value="1"
                class="form-check-input"
                @checked((bool) old('status', $attribute->status ?? true))>

            <label for="status" class="form-check-label">
                Active Attribute
            </label>

        </div>

        @error('status')
        <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

</div>

{{-- Form Actions --}}
<div class="d-flex flex-wrap gap-2 mt-4">

    <button type="submit" class="btn btn-primary">
        <i class="bx bx-save me-1"></i>

        {{ isset($attribute)
            ? 'Update Attribute'
            : 'Create Attribute' }}
    </button>

    <a href="{{ route('admin.attributes.index') }}"
        class="btn btn-light border">
        <i class="bx bx-x me-1"></i>
        Cancel
    </a>

</div>