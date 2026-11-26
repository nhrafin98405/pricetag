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
                @selected(old('warehouse_id')==$warehouse->id)>
                {{ $warehouse->name }}
                {{ $warehouse->is_default ? '(Default)' : '' }}
            </option>
            @endforeach

        </select>

        @error('warehouse_id')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Location --}}
    <div class="col-md-6 mb-3">
        <label for="location_id" class="form-label">
            Storage Location <span class="text-danger">*</span>
        </label>

        <select name="location_id"
            id="location_id"
            class="form-select @error('location_id') is-invalid @enderror"
            required>

            <option value="">Select Location</option>

            @foreach($locations as $location)
            <option value="{{ $location->id }}"
                data-warehouse="{{ $location->warehouse_id }}"
                @selected(old('location_id')==$location->id)>
                {{ $location->name }}
                ({{ $location->warehouse->name ?? 'N/A' }})
                {{ $location->is_default ? '- Default' : '' }}
            </option>
            @endforeach

        </select>

        @error('location_id')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Product --}}
    <div class="col-md-6 mb-3">
        <label for="product_id" class="form-label">
            Product <span class="text-danger">*</span>
        </label>

        <select name="product_id"
            id="product_id"
            class="form-select @error('product_id') is-invalid @enderror"
            required>

            <option value="">Select Product</option>

            @foreach($products as $product)
            <option value="{{ $product->id }}"
                data-type="{{ $product->product_type }}"
                @selected(old('product_id')==$product->id)>
                {{ $product->name }}
                ({{ ucfirst($product->product_type) }})
            </option>
            @endforeach

        </select>

        @error('product_id')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Product Variant --}}
    <div class="col-md-6 mb-3" id="variant_wrapper">
        <label for="product_variant_id" class="form-label">
            Product Variant
            <span class="text-danger" id="variant_required">*</span>
        </label>

        <select name="product_variant_id"
            id="product_variant_id"
            class="form-select @error('product_variant_id') is-invalid @enderror">

            <option value="">Select Variant</option>

            @foreach($variants as $variant)
            <option value="{{ $variant->id }}"
                data-product="{{ $variant->product_id }}"
                @selected(old('product_variant_id')==$variant->id)>
                {{ $variant->product->name ?? 'Product' }} -
                {{ $variant->name }}
            </option>
            @endforeach

        </select>

        @error('product_variant_id')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <small class="text-muted" id="variant_help">
            Select a variable product to choose its variant.
        </small>
    </div>

</div>

<hr>

<h6 class="mb-3">Opening Stock Quantity</h6>

<div class="row">

    {{-- Opening Quantity --}}
    <div class="col-md-4 mb-3">
        <label for="quantity" class="form-label">
            Opening Quantity <span class="text-danger">*</span>
        </label>

        <input type="number"
            name="quantity"
            id="quantity"
            class="form-control @error('quantity') is-invalid @enderror"
            value="{{ old('quantity', 0) }}"
            min="0"
            max="4294967295"
            required>

        @error('quantity')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <small class="text-muted">
            Initial physical stock quantity.
        </small>
    </div>

    {{-- Reorder Level --}}
    <div class="col-md-4 mb-3">
        <label for="reorder_level" class="form-label">
            Reorder Level <span class="text-danger">*</span>
        </label>

        <input type="number"
            name="reorder_level"
            id="reorder_level"
            class="form-control @error('reorder_level') is-invalid @enderror"
            value="{{ old('reorder_level', 0) }}"
            min="0"
            max="4294967295"
            required>

        @error('reorder_level')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <small class="text-muted">
            Alert when available stock reaches this level.
        </small>
    </div>

    {{-- Reorder Quantity --}}
    <div class="col-md-4 mb-3">
        <label for="reorder_quantity" class="form-label">
            Reorder Quantity <span class="text-danger">*</span>
        </label>

        <input type="number"
            name="reorder_quantity"
            id="reorder_quantity"
            class="form-control @error('reorder_quantity') is-invalid @enderror"
            value="{{ old('reorder_quantity', 0) }}"
            min="0"
            max="4294967295"
            required>

        @error('reorder_quantity')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <small class="text-muted">
            Suggested quantity for replenishment.
        </small>
    </div>

</div>

<hr>

<h6 class="mb-3">Stock Settings</h6>

<div class="row">

    <div class="col-md-6 mb-3">
        <label class="form-label d-block">Status</label>

        <input type="hidden" name="status" value="0">

        <div class="form-check form-switch">
            <input type="checkbox"
                name="status"
                id="status"
                value="1"
                class="form-check-input"
                @checked((bool) old('status', true))>

            <label class="form-check-label" for="status">
                Active
            </label>
        </div>

        @error('status')
        <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>

</div>

<div class="d-flex justify-content-end gap-2 mt-4">

    <a href="{{ route('admin.inventory-stocks.index') }}"
        class="btn btn-outline-secondary">
        Cancel
    </a>

    <button type="submit" class="btn btn-primary">
        <i class="bx bx-save me-1"></i>
        Save Opening Stock
    </button>

</div>

{{-- Dependent Dropdowns --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {

        const warehouseSelect = document.getElementById('warehouse_id');
        const locationSelect = document.getElementById('location_id');

        const productSelect = document.getElementById('product_id');
        const variantSelect = document.getElementById('product_variant_id');

        const variantWrapper = document.getElementById('variant_wrapper');
        const variantRequired = document.getElementById('variant_required');
        const variantHelp = document.getElementById('variant_help');

        const oldLocation = @json(old('location_id'));
        const oldVariant = @json(old('product_variant_id'));

        function filterLocations() {

            const warehouseId = warehouseSelect.value;

            Array.from(locationSelect.options).forEach(option => {

                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                option.hidden = option.dataset.warehouse !== warehouseId;

            });

            if (
                locationSelect.selectedOptions.length &&
                locationSelect.selectedOptions[0].hidden
            ) {
                locationSelect.value = '';
            }

            locationSelect.disabled = !warehouseId;
        }

        function filterVariants() {

            const productId = productSelect.value;
            const selectedProduct = productSelect.selectedOptions[0];

            const productType = selectedProduct ?
                selectedProduct.dataset.type :
                '';

            Array.from(variantSelect.options).forEach(option => {

                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                option.hidden = option.dataset.product !== productId;

            });

            if (
                variantSelect.selectedOptions.length &&
                variantSelect.selectedOptions[0].hidden
            ) {
                variantSelect.value = '';
            }

            if (productType === 'variable') {

                variantWrapper.style.display = '';
                variantSelect.disabled = false;
                variantSelect.required = true;
                variantRequired.style.display = '';
                variantHelp.textContent =
                    'Select a variant belonging to this product.';

            } else {

                variantWrapper.style.display = 'none';
                variantSelect.value = '';
                variantSelect.disabled = true;
                variantSelect.required = false;
                variantRequired.style.display = 'none';
                variantHelp.textContent =
                    'Variants are not required for simple products.';

            }
        }

        warehouseSelect.addEventListener('change', filterLocations);
        productSelect.addEventListener('change', filterVariants);

        filterLocations();
        filterVariants();

        if (oldLocation) {
            locationSelect.value = oldLocation;
        }

        if (oldVariant && !variantSelect.disabled) {
            variantSelect.value = oldVariant;
        }

    });
</script>