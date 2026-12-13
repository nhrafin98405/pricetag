@php
$benefits = old('benefits', $tier->benefits ?? []);

if (!is_array($benefits) || empty($benefits)) {
$benefits = [''];
}
@endphp

<form method="POST" action="{{ $formAction }}">
    @csrf

    @if($formMethod === 'PUT')
    @method('PUT')
    @endif

    {{-- Basic Information --}}
    <div class="card radius-10">
        <div class="card-body">
            <h5 class="mb-3">Basic Information</h5>

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">
                        Tier Name <span class="text-danger">*</span>
                    </label>

                    <input type="text"
                        name="name"
                        class="form-control @error('name') is-invalid @enderror"
                        value="{{ old('name', $tier->name) }}"
                        placeholder="Example: Gold Membership"
                        maxlength="255"
                        required>

                    @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Slug</label>

                    <input type="text"
                        name="slug"
                        class="form-control @error('slug') is-invalid @enderror"
                        value="{{ old('slug', $tier->slug) }}"
                        placeholder="Automatically generated if empty"
                        maxlength="255">

                    @error('slug')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <small class="text-secondary">
                        Leave empty to generate automatically from the tier name.
                    </small>
                </div>

                <div class="col-12">
                    <label class="form-label">Description</label>

                    <textarea name="description"
                        rows="3"
                        class="form-control @error('description') is-invalid @enderror"
                        placeholder="Describe this membership tier...">{{ old('description', $tier->description) }}</textarea>

                    @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

            </div>
        </div>
    </div>

    {{-- Membership Benefits --}}
    <div class="card radius-10">
        <div class="card-body">

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div>
                    <h5 class="mb-1">Membership Benefits</h5>
                    <p class="text-secondary mb-0">
                        Add the benefits customers will receive from this tier.
                    </p>
                </div>

                <button type="button"
                    class="btn btn-sm btn-outline-primary"
                    id="add-benefit">
                    <i class="bx bx-plus me-1"></i>
                    Add Benefit
                </button>
            </div>

            <div id="benefits-container">

                @foreach($benefits as $benefit)
                <div class="benefit-row d-flex align-items-start gap-2 mb-2">

                    <div class="flex-grow-1">
                        <input type="text"
                            name="benefits[]"
                            class="form-control"
                            value="{{ $benefit }}"
                            maxlength="255"
                            placeholder="Enter membership benefit...">
                    </div>

                    <button type="button"
                        class="btn btn-outline-danger remove-benefit"
                        title="Remove Benefit">
                        <i class="bx bx-trash"></i>
                    </button>

                </div>
                @endforeach

            </div>

            @error('benefits')
            <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror

            @error('benefits.*')
            <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror

        </div>
    </div>

    {{-- Membership Discount --}}
    <div class="card radius-10">
        <div class="card-body">

            <h5 class="mb-3">Membership Discount</h5>

            <div class="row g-3">

                <div class="col-md-4">
                    <label class="form-label">Discount Type</label>

                    <select name="discount_type"
                        id="discount_type"
                        class="form-select @error('discount_type') is-invalid @enderror">

                        <option value="">No Discount</option>

                        <option value="percentage"
                            {{ old('discount_type', $tier->discount_type) === 'percentage' ? 'selected' : '' }}>
                            Percentage (%)
                        </option>

                        <option value="fixed"
                            {{ old('discount_type', $tier->discount_type) === 'fixed' ? 'selected' : '' }}>
                            Fixed Amount
                        </option>

                    </select>

                    @error('discount_type')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Discount Value</label>

                    <input type="number"
                        name="discount_value"
                        id="discount_value"
                        step="0.01"
                        min="0"
                        class="form-control @error('discount_value') is-invalid @enderror"
                        value="{{ old('discount_value', $tier->discount_value) }}"
                        placeholder="Enter discount value">

                    @error('discount_value')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Maximum Discount Amount</label>

                    <input type="number"
                        name="maximum_discount_amount"
                        id="maximum_discount_amount"
                        step="0.01"
                        min="0"
                        class="form-control @error('maximum_discount_amount') is-invalid @enderror"
                        value="{{ old('maximum_discount_amount', $tier->maximum_discount_amount) }}"
                        placeholder="Optional">

                    @error('maximum_discount_amount')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Membership Validity (Months)</label>

                    <input type="number"
                        name="validity_months"
                        min="1"
                        max="1200"
                        class="form-control @error('validity_months') is-invalid @enderror"
                        value="{{ old('validity_months', $tier->validity_months) }}"
                        placeholder="Example: 6">

                    @error('validity_months')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <small class="text-secondary">
                        Enter duration in calendar months. Empty means unlimited validity.
                    </small>
                </div>

            </div>
        </div>
    </div>

    {{-- Membership Upgrade Configuration --}}
    <div class="card radius-10">
        <div class="card-body">

            <h5 class="mb-3">Membership Upgrade Configuration</h5>

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">
                        Upgrade Method <span class="text-danger">*</span>
                    </label>

                    <select name="upgrade_method"
                        id="upgrade_method"
                        class="form-select @error('upgrade_method') is-invalid @enderror"
                        required>

                        <option value="manual"
                            {{ old('upgrade_method', $tier->upgrade_method ?? 'both') === 'manual' ? 'selected' : '' }}>
                            Manual Only
                        </option>

                        <option value="automatic"
                            {{ old('upgrade_method', $tier->upgrade_method ?? 'both') === 'automatic' ? 'selected' : '' }}>
                            Automatic Only
                        </option>

                        <option value="both"
                            {{ old('upgrade_method', $tier->upgrade_method ?? 'both') === 'both' ? 'selected' : '' }}>
                            Manual + Automatic
                        </option>

                    </select>

                    @error('upgrade_method')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6" id="criteria-match-wrapper">
                    <label class="form-label">
                        Automatic Criteria Matching
                        <span class="text-danger">*</span>
                    </label>

                    <select name="criteria_match"
                        id="criteria_match"
                        class="form-select @error('criteria_match') is-invalid @enderror">

                        <option value="any"
                            {{ old('criteria_match', $tier->criteria_match ?? 'any') === 'any' ? 'selected' : '' }}>
                            ANY (OR) - Meet Either Condition
                        </option>

                        <option value="all"
                            {{ old('criteria_match', $tier->criteria_match ?? 'any') === 'all' ? 'selected' : '' }}>
                            ALL (AND) - Meet Every Condition
                        </option>

                    </select>

                    @error('criteria_match')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

            </div>

            <div id="automatic-criteria-section" class="mt-4">

                <div class="alert alert-info">
                    <i class="bx bx-info-circle me-1"></i>
                    Configure at least one automatic upgrade criterion when Automatic or Manual + Automatic is selected.
                </div>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Minimum Purchase Amount</label>

                        <input type="number"
                            name="minimum_purchase_amount"
                            id="minimum_purchase_amount"
                            step="0.01"
                            min="0"
                            class="form-control @error('minimum_purchase_amount') is-invalid @enderror"
                            value="{{ old('minimum_purchase_amount', $tier->minimum_purchase_amount) }}"
                            placeholder="Example: 50000">

                        @error('minimum_purchase_amount')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Minimum Completed Orders</label>

                        <input type="number"
                            name="minimum_completed_orders"
                            id="minimum_completed_orders"
                            min="1"
                            class="form-control @error('minimum_completed_orders') is-invalid @enderror"
                            value="{{ old('minimum_completed_orders', $tier->minimum_completed_orders) }}"
                            placeholder="Example: 10">

                        @error('minimum_completed_orders')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                </div>
            </div>

        </div>
    </div>

    {{-- Status & Display Order --}}
    <div class="card radius-10">
        <div class="card-body">

            <h5 class="mb-3">Status & Display Order</h5>

            <div class="row g-3 align-items-center">

                <div class="col-md-6">
                    <label class="form-label">Display Order</label>

                    <input type="number"
                        name="sort_order"
                        min="0"
                        class="form-control @error('sort_order') is-invalid @enderror"
                        value="{{ old('sort_order', $tier->sort_order ?? 0) }}"
                        required>

                    @error('sort_order')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <small class="text-secondary">
                        Lower numbers appear first.
                    </small>
                </div>

                <div class="col-md-6">
                    <div class="form-check form-switch mt-4">

                        <input type="checkbox"
                            name="status"
                            value="1"
                            class="form-check-input"
                            id="tier_status"
                            {{ old('status', $tier->exists ? $tier->status : true) ? 'checked' : '' }}>

                        <label class="form-check-label" for="tier_status">
                            Active Membership Tier
                        </label>

                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Form Actions --}}
    <div class="d-flex align-items-center justify-content-end gap-2 mb-4">

        <a href="{{ route('admin.membership-tiers.index') }}"
            class="btn btn-light border">
            <i class="bx bx-arrow-back me-1"></i>
            Cancel
        </a>

        <button type="submit" class="btn btn-primary">
            <i class="bx bx-save me-1"></i>
            {{ $submitLabel }}
        </button>

    </div>

</form>

{{-- Form JavaScript --}}
@push('scripts')
<script>
    (function() {

        function initializeMembershipTierForm() {

            // Prevent duplicate initialization.
            const benefitsContainer = document.getElementById('benefits-container');
            const addBenefitButton = document.getElementById('add-benefit');

            if (benefitsContainer && addBenefitButton &&
                !benefitsContainer.dataset.initialized) {

                benefitsContainer.dataset.initialized = 'true';

                // Add Benefit
                addBenefitButton.addEventListener('click', function() {

                    const row = document.createElement('div');

                    row.className = 'benefit-row d-flex align-items-start gap-2 mb-2';

                    const inputWrapper = document.createElement('div');
                    inputWrapper.className = 'flex-grow-1';

                    const input = document.createElement('input');
                    input.type = 'text';
                    input.name = 'benefits[]';
                    input.className = 'form-control';
                    input.maxLength = 255;
                    input.placeholder = 'Enter membership benefit...';

                    inputWrapper.appendChild(input);

                    const removeButton = document.createElement('button');
                    removeButton.type = 'button';
                    removeButton.className = 'btn btn-outline-danger remove-benefit';
                    removeButton.title = 'Remove Benefit';
                    removeButton.innerHTML = '<i class="bx bx-trash"></i>';

                    row.appendChild(inputWrapper);
                    row.appendChild(removeButton);

                    benefitsContainer.appendChild(row);

                    input.focus();
                });

                // Remove Benefit - Event Delegation
                benefitsContainer.addEventListener('click', function(event) {

                    const removeButton = event.target.closest('.remove-benefit');

                    if (!removeButton || !benefitsContainer.contains(removeButton)) {
                        return;
                    }

                    const row = removeButton.closest('.benefit-row');

                    if (row) {
                        row.remove();
                    }
                });
            }

            // ======================================
            // Automatic Upgrade Criteria
            // ======================================

            const upgradeMethod = document.getElementById('upgrade_method');
            const criteriaSection = document.getElementById('automatic-criteria-section');
            const criteriaMatchWrapper = document.getElementById('criteria-match-wrapper');

            const purchaseAmount = document.getElementById('minimum_purchase_amount');
            const completedOrders = document.getElementById('minimum_completed_orders');

            function toggleAutomaticCriteria() {

                if (!upgradeMethod || !criteriaSection || !criteriaMatchWrapper) {
                    return;
                }

                const isManual = upgradeMethod.value === 'manual';

                criteriaSection.style.display = isManual ? 'none' : 'block';
                criteriaMatchWrapper.style.display = isManual ? 'none' : 'block';

                if (purchaseAmount) {
                    purchaseAmount.disabled = isManual;
                }

                if (completedOrders) {
                    completedOrders.disabled = isManual;
                }

                // criteria_match remains enabled because Controller requires it.
            }

            if (upgradeMethod) {
                upgradeMethod.addEventListener('change', toggleAutomaticCriteria);
                toggleAutomaticCriteria();
            }

            // ======================================
            // Membership Discount
            // ======================================

            const discountType = document.getElementById('discount_type');
            const discountValue = document.getElementById('discount_value');
            const maximumDiscount = document.getElementById('maximum_discount_amount');

            function updateDiscountFields() {

                if (!discountType || !discountValue || !maximumDiscount) {
                    return;
                }

                const hasDiscount = discountType.value !== '';

                discountValue.disabled = !hasDiscount;
                maximumDiscount.disabled = !hasDiscount;

                if (!hasDiscount) {

                    discountValue.value = '';
                    maximumDiscount.value = '';

                    discountValue.placeholder = 'Leave empty when no discount';
                    discountValue.removeAttribute('max');

                } else if (discountType.value === 'percentage') {

                    discountValue.placeholder = 'Example: 10 (Maximum 100%)';
                    discountValue.max = '100';

                } else {

                    discountValue.placeholder = 'Enter fixed discount amount';
                    discountValue.removeAttribute('max');
                }
            }

            if (discountType) {
                discountType.addEventListener('change', updateDiscountFields);
                updateDiscountFields();
            }
        }

        // Works whether this script loads before or after DOMContentLoaded.
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initializeMembershipTierForm);
        } else {
            initializeMembershipTierForm();
        }

    })();
</script>
@endpush