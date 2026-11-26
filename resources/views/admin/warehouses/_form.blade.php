{{-- Basic Information --}}
<div class="row">
    <div class="col-12 mb-3">
        <h6 class="text-primary border-bottom pb-2">
            <i class="bx bx-buildings me-1"></i>
            Basic Information
        </h6>
    </div>

    <div class="col-md-6 mb-3">
        <label for="name" class="form-label">
            Warehouse Name <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="name"
            id="name"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $warehouse->name ?? '') }}"
            placeholder="Enter warehouse name"
            maxlength="255"
            required>

        @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label for="code" class="form-label">
            Warehouse Code <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="code"
            id="code"
            class="form-control @error('code') is-invalid @enderror"
            value="{{ old('code', $warehouse->code ?? '') }}"
            placeholder="e.g. WH-DHK-001"
            maxlength="50"
            required>

        @error('code')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 mb-3">
        <label for="description" class="form-label">
            Description
        </label>

        <textarea
            name="description"
            id="description"
            rows="3"
            maxlength="5000"
            class="form-control @error('description') is-invalid @enderror"
            placeholder="Describe this warehouse">{{ old('description', $warehouse->description ?? '') }}</textarea>

        @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Address Information --}}
<div class="row mt-3">
    <div class="col-12 mb-3">
        <h6 class="text-primary border-bottom pb-2">
            <i class="bx bx-map me-1"></i>
            Address Information
        </h6>
    </div>

    <div class="col-12 mb-3">
        <label for="address" class="form-label">Street Address</label>

        <textarea
            name="address"
            id="address"
            rows="2"
            maxlength="1000"
            class="form-control @error('address') is-invalid @enderror"
            placeholder="Enter full address">{{ old('address', $warehouse->address ?? '') }}</textarea>

        @error('address')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label for="city" class="form-label">City</label>

        <input
            type="text"
            name="city"
            id="city"
            maxlength="100"
            class="form-control @error('city') is-invalid @enderror"
            value="{{ old('city', $warehouse->city ?? '') }}"
            placeholder="City">

        @error('city')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label for="state" class="form-label">State / Division</label>

        <input
            type="text"
            name="state"
            id="state"
            maxlength="100"
            class="form-control @error('state') is-invalid @enderror"
            value="{{ old('state', $warehouse->state ?? '') }}"
            placeholder="State or division">

        @error('state')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label for="postal_code" class="form-label">Postal Code</label>

        <input
            type="text"
            name="postal_code"
            id="postal_code"
            maxlength="30"
            class="form-control @error('postal_code') is-invalid @enderror"
            value="{{ old('postal_code', $warehouse->postal_code ?? '') }}"
            placeholder="Postal code">

        @error('postal_code')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label for="country" class="form-label">
            Country <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="country"
            id="country"
            maxlength="100"
            class="form-control @error('country') is-invalid @enderror"
            value="{{ old('country', $warehouse->country ?? 'Bangladesh') }}"
            required>

        @error('country')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Contact Information --}}
<div class="row mt-3">
    <div class="col-12 mb-3">
        <h6 class="text-primary border-bottom pb-2">
            <i class="bx bx-phone me-1"></i>
            Contact & Management
        </h6>
    </div>

    <div class="col-md-4 mb-3">
        <label for="manager_name" class="form-label">Manager Name</label>

        <input
            type="text"
            name="manager_name"
            id="manager_name"
            maxlength="255"
            class="form-control @error('manager_name') is-invalid @enderror"
            value="{{ old('manager_name', $warehouse->manager_name ?? '') }}"
            placeholder="Warehouse manager">

        @error('manager_name')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label for="phone" class="form-label">Phone Number</label>

        <input
            type="text"
            name="phone"
            id="phone"
            maxlength="30"
            class="form-control @error('phone') is-invalid @enderror"
            value="{{ old('phone', $warehouse->phone ?? '') }}"
            placeholder="+8801XXXXXXXXX">

        @error('phone')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label for="email" class="form-label">Email Address</label>

        <input
            type="email"
            name="email"
            id="email"
            maxlength="255"
            class="form-control @error('email') is-invalid @enderror"
            value="{{ old('email', $warehouse->email ?? '') }}"
            placeholder="warehouse@example.com">

        @error('email')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Settings --}}
<div class="row mt-3">
    <div class="col-12 mb-3">
        <h6 class="text-primary border-bottom pb-2">
            <i class="bx bx-cog me-1"></i>
            Warehouse Settings
        </h6>
    </div>

    <div class="col-md-4 mb-3">
        <label for="sort_order" class="form-label">Sort Order</label>

        <input
            type="number"
            name="sort_order"
            id="sort_order"
            min="0"
            max="4294967295"
            class="form-control @error('sort_order') is-invalid @enderror"
            value="{{ old('sort_order', $warehouse->sort_order ?? 0) }}"
            required>

        @error('sort_order')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label d-block">Status</label>

        <div class="form-check form-switch mt-2">
            <input type="hidden" name="status" value="0">

            <input
                class="form-check-input"
                type="checkbox"
                name="status"
                id="status"
                value="1"
                @checked((bool) old('status', $warehouse->status ?? true))>

            <label class="form-check-label" for="status">
                Active Warehouse
            </label>
        </div>

        @error('status')
        <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label d-block">Default Warehouse</label>

        <div class="form-check form-switch mt-2">
            <input type="hidden" name="is_default" value="0">

            <input
                class="form-check-input"
                type="checkbox"
                name="is_default"
                id="is_default"
                value="1"
                @checked((bool) old('is_default', $warehouse->is_default ?? false))>

            <label class="form-check-label" for="is_default">
                Set as Default Warehouse
            </label>
        </div>

        @error('is_default')
        <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror

        <small class="text-muted">
            Setting this warehouse as default will replace the previous default.
        </small>
    </div>
</div>

{{-- Form Actions --}}
<div class="d-flex flex-wrap gap-2 justify-content-end border-top pt-3 mt-4">

    <a href="{{ route('admin.warehouses.index') }}"
        class="btn btn-light border">
        Cancel
    </a>

    <button type="submit" class="btn btn-primary">
        <i class="bx bx-save me-1"></i>
        {{ isset($warehouse) ? 'Update Warehouse' : 'Save Warehouse' }}
    </button>

</div>