@csrf

<div class="row g-3">

    <div class="col-md-6">
        <label class="form-label">
            Value <span class="text-danger">*</span>
        </label>

        <input type="text"
            name="value"
            class="form-control @error('value') is-invalid @enderror"
            value="{{ old('value', $value->value ?? '') }}"
            placeholder="e.g. Large, Black, Blue"
            required>

        @error('value')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Slug</label>

        <input type="text"
            name="slug"
            class="form-control @error('slug') is-invalid @enderror"
            value="{{ old('slug', $value->slug ?? '') }}"
            placeholder="Leave empty to generate automatically">

        @error('slug')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    @if($attribute->type === 'color')
    <div class="col-md-6">
        <label class="form-label">
            Color Code <span class="text-danger">*</span>
        </label>

        <input type="color"
            name="color_code"
            class="form-control form-control-color @error('color_code') is-invalid @enderror"
            value="{{ old('color_code', $value->color_code ?? '#000000') }}"
            title="Choose color">

        @error('color_code')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <small class="text-secondary">
            Select the color for this attribute value.
        </small>
    </div>
    @endif

    <div class="col-md-6">
        <label class="form-label">Sort Order</label>

        <input type="number"
            name="sort_order"
            class="form-control @error('sort_order') is-invalid @enderror"
            value="{{ old('sort_order', $value->sort_order ?? 0) }}"
            min="0">

        @error('sort_order')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <div class="form-check form-switch">
            <input type="hidden" name="status" value="0">

            <input class="form-check-input"
                type="checkbox"
                name="status"
                value="1"
                id="valueStatus"
                {{ old('status', $value->status ?? true) ? 'checked' : '' }}>

            <label class="form-check-label" for="valueStatus">
                Active
            </label>
        </div>
    </div>

    <div class="col-12">
        <hr>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bx bx-save"></i> {{ isset($value) ? 'Update Value' : 'Save Value' }}
            </button>

            <a href="{{ route('admin.attributes.values.index', $attribute) }}"
                class="btn btn-outline-secondary">
                Cancel
            </a>
        </div>
    </div>

</div>