@php
$isEdit = $coupon->exists;

$selectedScope = old('discount_scope', $coupon->discount_scope ?? 'order');
$selectedType = old('discount_type', $coupon->discount_type ?? 'percentage');
$selectedApplication = old(
    'application_type',
    $coupon->application_type ?? ($applicationType ?? 'coupon')
);

$selectedTargets = old('target_ids', $coupon->target_ids ?? []);
$selectedTargets = array_map('strval', (array) $selectedTargets);
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}">
    @csrf

    @if($isEdit)
    @method('PUT')
    @endif

    @if($errors->any())
    <div class="alert alert-danger">
        <strong>Please correct the following errors:</strong>
        <ul class="mb-0 mt-2">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="row g-3">

        <div class="col-md-6">
            <label class="form-label">Rule Name <span class="text-danger">*</span></label>
            <input
                type="text"
                name="name"
                class="form-control"
                value="{{ old('name', $coupon->name) }}"
                required
                maxlength="255"
                placeholder="e.g. Welcome Discount">
        </div>

        <div class="col-md-6">
            <label class="form-label">Application Type <span class="text-danger">*</span></label>
            <select name="application_type" id="application_type" class="form-select" required>
                <option value="coupon" @selected($selectedApplication==='coupon' )>
                    Coupon Code
                </option>
                <option value="automatic" @selected($selectedApplication==='automatic' )>
                    Automatic Discount
                </option>
            </select>
            <small class="text-muted">
                Coupon requires a code. Automatic discounts apply without a code.
            </small>
        </div>

        <div class="col-md-6" id="coupon-code-field">
            <label class="form-label">Coupon Code</label>
            <input
                type="text"
                name="code"
                id="coupon_code"
                class="form-control text-uppercase"
                value="{{ old('code', $coupon->code) }}"
                maxlength="100"
                placeholder="e.g. WELCOME10">
        </div>

        <div class="col-md-6">
            <label class="form-label">Description</label>
            <input
                type="text"
                name="description"
                class="form-control"
                value="{{ old('description', $coupon->description) }}"
                placeholder="Describe this promotion">
        </div>

        <div class="col-12">
            <hr>
            <h6 class="mb-0">Discount Configuration</h6>
        </div>

        <div class="col-md-4">
            <label class="form-label">Discount Scope <span class="text-danger">*</span></label>
            <select name="discount_scope" id="discount_scope" class="form-select" required>
                <option value="order" @selected($selectedScope==='order' )>Entire Order</option>
                <option value="product" @selected($selectedScope==='product' )>Selected Products</option>
                <option value="category" @selected($selectedScope==='category' )>Selected Categories</option>
                <option value="collection" @selected($selectedScope==='collection' )>Selected Collections</option>
            </select>
        </div>

        <div class="col-md-8" id="target-field">
            <label class="form-label">Target Items <span class="text-danger">*</span></label>

            <select
                name="target_ids[]"
                id="target_ids"
                class="form-select"
                multiple
                size="4">
                @foreach($products as $item)
                <option
                    value="{{ $item->id }}"
                    data-scope="product"
                    @selected($selectedScope==='product' && in_array((string) $item->id, $selectedTargets, true))
                    >
                    {{ $item->name }}
                </option>
                @endforeach

                @foreach($categories as $item)
                <option
                    value="{{ $item->id }}"
                    data-scope="category"
                    @selected($selectedScope==='category' && in_array((string) $item->id, $selectedTargets, true))
                    >
                    {{ $item->name }}
                </option>
                @endforeach

                @foreach($collections as $item)
                <option
                    value="{{ $item->id }}"
                    data-scope="collection"
                    @selected($selectedScope==='collection' && in_array((string) $item->id, $selectedTargets, true))
                    >
                    {{ $item->name }}
                </option>
                @endforeach
            </select>

            <small class="text-muted">
                Hold Ctrl (Windows) to select multiple items.
            </small>
        </div>

        <div class="col-md-4">
            <label class="form-label">Discount Type</label>
            <select name="discount_type" id="discount_type" class="form-select">
                <option value="percentage" @selected($selectedType==='percentage' )>Percentage (%)</option>
                <option value="fixed" @selected($selectedType==='fixed' )>Fixed Amount (BDT)</option>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label">Discount Value <span class="text-danger">*</span></label>
            <input
                type="number"
                name="discount_value"
                id="discount_value"
                class="form-control"
                value="{{ old('discount_value', $coupon->discount_value ?? 0) }}"
                min="0"
                step="0.01"
                required>
        </div>

        <div class="col-md-4">
            <label class="form-label">Maximum Discount (BDT)</label>
            <input
                type="number"
                name="maximum_discount_amount"
                class="form-control"
                value="{{ old('maximum_discount_amount', $coupon->maximum_discount_amount) }}"
                min="0"
                step="0.01">
        </div>

        <div class="col-md-4">
            <label class="form-label">Minimum Order Amount (BDT)</label>
            <input
                type="number"
                name="minimum_order_amount"
                class="form-control"
                value="{{ old('minimum_order_amount', $coupon->minimum_order_amount ?? 0) }}"
                min="0"
                step="0.01"
                required>
        </div>

        <div class="col-md-4">
            <label class="form-label">Minimum Quantity</label>
            <input
                type="number"
                name="minimum_quantity"
                class="form-control"
                value="{{ old('minimum_quantity', $coupon->minimum_quantity) }}"
                min="0"
                step="0.01">
        </div>

        <div class="col-12">
            <hr>
            <h6 class="mb-0">Usage Restrictions</h6>
        </div>

        <div class="col-md-4">
            <label class="form-label">Total Usage Limit</label>
            <input
                type="number"
                name="usage_limit"
                class="form-control"
                value="{{ old('usage_limit', $coupon->usage_limit) }}"
                min="1"
                placeholder="Unlimited if empty">
        </div>

        <div class="col-md-4">
            <label class="form-label">Usage Limit Per Customer</label>
            <input
                type="number"
                name="usage_limit_per_customer"
                class="form-control"
                value="{{ old('usage_limit_per_customer', $coupon->usage_limit_per_customer) }}"
                min="1"
                placeholder="Unlimited if empty">
        </div>

        <div class="col-md-4">
            <label class="form-label">Priority</label>
            <input
                type="number"
                name="priority"
                class="form-control"
                value="{{ old('priority', $coupon->priority ?? 0) }}"
                min="0"
                required>
        </div>

        <div class="col-12">
            <hr>
            <h6 class="mb-3">Discount Conditions</h6>

            <div class="row g-3">
                <div class="col-md-4">
                    <div class="form-check">
                        <input
                            type="checkbox"
                            name="is_first_order_only"
                            value="1"
                            class="form-check-input"
                            id="is_first_order_only"
                            @checked(old('is_first_order_only', $coupon->is_first_order_only ?? false))
                        >
                        <label class="form-check-label" for="is_first_order_only">
                            First Order Only
                        </label>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-check">
                        <input
                            type="checkbox"
                            name="is_free_shipping"
                            value="1"
                            class="form-check-input"
                            id="is_free_shipping"
                            @checked(old('is_free_shipping', $coupon->is_free_shipping ?? false))
                        >
                        <label class="form-check-label" for="is_free_shipping">
                            Free Shipping
                        </label>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-check">
                        <input
                            type="checkbox"
                            name="individual_use"
                            value="1"
                            class="form-check-input"
                            id="individual_use"
                            @checked(old('individual_use', $coupon->individual_use ?? false))
                        >
                        <label class="form-check-label" for="individual_use">
                            Individual Use Only
                        </label>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-check">
                        <input
                            type="checkbox"
                            name="is_stackable"
                            value="1"
                            class="form-check-input"
                            id="is_stackable"
                            @checked(old('is_stackable', $coupon->is_stackable ?? false))
                        >
                        <label class="form-check-label" for="is_stackable">
                            Allow Stacking
                        </label>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-check">
                        <input
                            type="checkbox"
                            name="exclude_sale_items"
                            value="1"
                            class="form-check-input"
                            id="exclude_sale_items"
                            @checked(old('exclude_sale_items', $coupon->exclude_sale_items ?? false))
                        >
                        <label class="form-check-label" for="exclude_sale_items">
                            Exclude Sale Items
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <hr>
            <h6 class="mb-0">Schedule & Status</h6>
        </div>

        <div class="col-md-4">
            <label class="form-label">Start Date</label>
            <input
                type="datetime-local"
                name="starts_at"
                class="form-control"
                value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d\TH:i')) }}">
        </div>

        <div class="col-md-4">
            <label class="form-label">Expiry Date</label>
            <input
                type="datetime-local"
                name="expires_at"
                class="form-control"
                value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\TH:i')) }}">
        </div>

        <div class="col-md-4">
            <label class="form-label">Sort Order</label>
            <input
                type="number"
                name="sort_order"
                class="form-control"
                value="{{ old('sort_order', $coupon->sort_order ?? 0) }}"
                min="0"
                required>
        </div>

        <div class="col-12">
            <div class="form-check form-switch">
                <input
                    type="checkbox"
                    name="status"
                    value="1"
                    class="form-check-input"
                    id="status"
                    @checked(old('status', $coupon->exists ? $coupon->status : true))
                >
                <label class="form-check-label" for="status">
                    Active
                </label>
            </div>
        </div>

        <div class="col-12 d-flex gap-2 justify-content-end mt-4">
            <a href="{{ route('admin.coupons.index') }}" class="btn btn-light">
                Cancel
            </a>

            <button type="submit" class="btn btn-primary">
                <i class="bx bx-save me-1"></i>
                {{ $isEdit ? 'Update Rule' : 'Create Rule' }}
            </button>
        </div>

    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const applicationType = document.getElementById('application_type');
        const codeField = document.getElementById('coupon-code-field');
        const codeInput = document.getElementById('coupon_code');

        const scopeSelect = document.getElementById('discount_scope');
        const targetField = document.getElementById('target-field');
        const targetSelect = document.getElementById('target_ids');

        const freeShipping = document.getElementById('is_free_shipping');
        const discountType = document.getElementById('discount_type');
        const discountValue = document.getElementById('discount_value');

        function updateApplicationType() {
            const isCoupon = applicationType.value === 'coupon';

            codeField.style.display = isCoupon ? '' : 'none';
            codeInput.required = isCoupon;

            if (!isCoupon) {
                codeInput.value = '';
            }
        }

        function updateScope() {
            const scope = scopeSelect.value;
            const needsTargets = scope !== 'order';

            targetField.style.display = needsTargets ? '' : 'none';
            targetSelect.required = needsTargets;

            Array.from(targetSelect.options).forEach(option => {
                const visible = option.dataset.scope === scope;

                option.hidden = !visible;

                if (!visible) {
                    option.selected = false;
                }
            });
        }

        function updateFreeShipping() {
            const isFreeShipping = freeShipping.checked;

            discountType.disabled = isFreeShipping;
            discountValue.readOnly = isFreeShipping;

            if (isFreeShipping) {
                discountValue.value = '0';
            }
        }

        applicationType.addEventListener('change', updateApplicationType);
        scopeSelect.addEventListener('change', updateScope);
        freeShipping.addEventListener('change', updateFreeShipping);

        updateApplicationType();
        updateScope();
        updateFreeShipping();
    });
</script>