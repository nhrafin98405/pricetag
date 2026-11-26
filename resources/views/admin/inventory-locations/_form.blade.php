@php
$location = $inventoryLocation ?? null;
@endphp

<div class="row">

    {{-- Warehouse --}}
    <div class="col-md-6 mb-3">
        <label for="warehouse_id" class="form-label">
            Warehouse <span class="text-danger">*</span>
        </label>

        <select name="warehouse_id"
            id="warehouse_id"
            class="form-select @error('warehouse_id') is-invalid @enderror"
            required>

            <option value="">Select Warehouse</option>

            @foreach($warehouses as $warehouse)
            <option value="{{ $warehouse->id }}"
                @selected(old('warehouse_id', $location?->warehouse_id) == $warehouse->id)>
                {{ $warehouse->name }}
                {{ $warehouse->is_default ? '(Default)' : '' }}
            </option>
            @endforeach

        </select>

        @error('warehouse_id')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Location Name --}}
    <div class="col-md-6 mb-3">
        <label for="name" class="form-label">
            Location Name <span class="text-danger">*</span>
        </label>

        <input type="text"
            name="name"
            id="name"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $location?->name) }}"
            placeholder="Example: Main Storage"
            required>

        @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Location Code --}}
    <div class="col-md-6 mb-3">
        <label for="code" class="form-label">
            Location Code <span class="text-danger">*</span>
        </label>

        <input type="text"
            name="code"
            id="code"
            class="form-control @error('code') is-invalid @enderror"
            value="{{ old('code', $location?->code) }}"
            placeholder="Example: MAIN-01"
            maxlength="50"
            required>

        @error('code')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Location Type --}}
    <div class="col-md-6 mb-3">
        <label for="type" class="form-label">
            Location Type <span class="text-danger">*</span>
        </label>

        <select name="type"
            id="type"
            class="form-select @error('type') is-invalid @enderror"
            required>

            @php
            $types = [
            'storage' => 'Storage',
            'receiving' => 'Receiving',
            'dispatch' => 'Dispatch',
            'returns' => 'Returns',
            'display' => 'Display',
            'other' => 'Other',
            ];
            @endphp

            @foreach($types as $value => $label)
            <option value="{{ $value }}"
                @selected(old('type', $location?->type ?? 'storage') === $value)>
                {{ $label }}
            </option>
            @endforeach

        </select>

        @error('type')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Description --}}
    <div class="col-12 mb-3">
        <label for="description" class="form-label">
            Description
        </label>

        <textarea name="description"
            id="description"
            rows="3"
            class="form-control @error('description') is-invalid @enderror"
            placeholder="Optional location details">{{ old('description', $location?->description) }}</textarea>

        @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

</div>

<hr>

<h6 class="mb-3">Physical Storage Details</h6>

<div class="row">

    @foreach(['aisle' => 'Aisle', 'rack' => 'Rack', 'shelf' => 'Shelf', 'bin' => 'Bin'] as $field => $label)
    <div class="col-md-3 mb-3">
        <label for="{{ $field }}" class="form-label">
            {{ $label }}
        </label>

        <input type="text"
            name="{{ $field }}"
            id="{{ $field }}"
            class="form-control @error($field) is-invalid @enderror"
            value="{{ old($field, $location?->$field) }}"
            placeholder="{{ $label }}">

        @error($field)
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    @endforeach

</div>

<hr>

<h6 class="mb-3">Location Settings</h6>

<div class="row">

    {{-- Sort Order --}}
    <div class="col-md-4 mb-3">
        <label for="sort_order" class="form-label">
            Sort Order <span class="text-danger">*</span>
        </label>

        <input type="number"
            name="sort_order"
            id="sort_order"
            class="form-control @error('sort_order') is-invalid @enderror"
            value="{{ old('sort_order', $location?->sort_order ?? 0) }}"
            min="0"
            required>

        @error('sort_order')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Status --}}
    <div class="col-md-4 mb-3">
        <label class="form-label d-block">Status</label>

        <input type="hidden" name="status" value="0">

        <div class="form-check form-switch">
            <input type="checkbox"
                name="status"
                id="status"
                value="1"
                class="form-check-input"
                @checked((bool) old('status', $location?->status ?? true))>

            <label class="form-check-label" for="status">
                Active
            </label>
        </div>

        @error('status')
        <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

    {{-- Default Location --}}
    <div class="col-md-4 mb-3">
        <label class="form-label d-block">Default Location</label>

        <input type="hidden" name="is_default" value="0">

        <div class="form-check form-switch">
            <input type="checkbox"
                name="is_default"
                id="is_default"
                value="1"
                class="form-check-input"
                @checked((bool) old('is_default', $location?->is_default ?? false))>

            <label class="form-check-label" for="is_default">
                Set as Default
            </label>
        </div>

        @error('is_default')
        <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

</div>

<div class="d-flex justify-content-end gap-2 mt-4">

    <a href="{{ route('admin.inventory-locations.index') }}"
        class="btn btn-outline-secondary">
        Cancel
    </a>

    <button type="submit" class="btn btn-primary">
        <i class="bx bx-save me-1"></i>
        {{ isset($inventoryLocation) ? 'Update Location' : 'Save Location' }}
    </button>

</div>