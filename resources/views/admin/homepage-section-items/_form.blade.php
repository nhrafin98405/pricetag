@php
$currentType = old('item_type', $item->item_type ?? 'product');
$currentTargetId = old('item_id', $item->item_id ?? '');
$currentSectionId = old(
'homepage_section_id',
$item->homepage_section_id ?? ''
);

$settingsValue = old(
'settings_json',
$item->settings
? json_encode(
$item->settings,
JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
)
: ''
);
@endphp

<div class="row g-3">

    {{-- Homepage Section --}}
    <div class="col-12">
        <label for="homepage_section_id" class="form-label">
            Homepage Section <span class="text-danger">*</span>
        </label>

        <select
            name="homepage_section_id"
            id="homepage_section_id"
            class="form-select @error('homepage_section_id') is-invalid @enderror"
            required>
            <option value="">Select a homepage section</option>

            @foreach ($sections as $section)
            <option
                value="{{ $section->id }}"
                @selected((string) $currentSectionId===(string) $section->id)
                >
                {{ $section->name }}
                {{ $section->is_active ? '' : '(Inactive)' }}
            </option>
            @endforeach
        </select>

        @error('homepage_section_id')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <small class="text-secondary">
            Choose the homepage section where this item will appear.
        </small>
    </div>

    {{-- Target Type --}}
    <div class="col-md-6">
        <label for="item_type" class="form-label">
            Item Type <span class="text-danger">*</span>
        </label>

        <select
            name="item_type"
            id="item_type"
            class="form-select @error('item_type') is-invalid @enderror"
            required>
            <option value="product" @selected($currentType==='product' )>
                Product
            </option>

            <option value="category" @selected($currentType==='category' )>
                Category
            </option>

            <option value="collection" @selected($currentType==='collection' )>
                Collection
            </option>
        </select>

        @error('item_type')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <small class="text-secondary">
            Select the type of content to display.
        </small>
    </div>

    {{-- Target Item --}}
    <div class="col-md-6">
        <label for="item_id" class="form-label">
            Select Item <span class="text-danger">*</span>
        </label>

        <select
            name="item_id"
            id="item_id"
            class="form-select @error('item_id') is-invalid @enderror"
            required>
            <option value="">Select an item</option>

            @foreach ($targets['product'] as $target)
            <option
                value="{{ $target->id }}"
                data-type="product"
                @selected(
                $currentType==='product'
                && (string) $currentTargetId===(string) $target->id
                )
                >
                {{ $target->name }}
                (ID: {{ $target->id }})
            </option>
            @endforeach

            @foreach ($targets['category'] as $target)
            <option
                value="{{ $target->id }}"
                data-type="category"
                @selected(
                $currentType==='category'
                && (string) $currentTargetId===(string) $target->id
                )
                >
                {{ $target->name }}
                (ID: {{ $target->id }})
            </option>
            @endforeach

            @foreach ($targets['collection'] as $target)
            <option
                value="{{ $target->id }}"
                data-type="collection"
                @selected(
                $currentType==='collection'
                && (string) $currentTargetId===(string) $target->id
                )
                >
                {{ $target->name }}
                (ID: {{ $target->id }})
            </option>
            @endforeach
        </select>

        @error('item_id')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <small class="text-secondary">
            Only items matching the selected type will be available.
        </small>
    </div>

    {{-- Sort Order --}}
    <div class="col-md-6">
        <label for="sort_order" class="form-label">
            Sort Order
        </label>

        <input
            type="number"
            name="sort_order"
            id="sort_order"
            min="0"
            max="4294967295"
            step="1"
            class="form-control @error('sort_order') is-invalid @enderror"
            value="{{ old('sort_order', $item->sort_order ?? 0) }}"
            placeholder="0">

        @error('sort_order')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <small class="text-secondary">
            Lower numbers appear first.
        </small>
    </div>

    {{-- Active Status --}}
    <div class="col-md-6">
        <label class="form-label d-block">Status</label>

        <div class="form-check form-switch mt-2">
            <input
                type="checkbox"
                name="is_active"
                id="is_active"
                class="form-check-input"
                value="1"
                @checked((bool) old( 'is_active' ,
                $item->exists ? $item->is_active : true
            ))
            >

            <label class="form-check-label" for="is_active">
                Active
            </label>
        </div>

        <small class="text-secondary">
            Only activate items that should be displayed on the storefront.
        </small>
    </div>

    {{-- Optional JSON Settings --}}
    <div class="col-12">
        <label for="settings_json" class="form-label">
            Additional Settings (JSON)
        </label>

        <textarea
            name="settings_json"
            id="settings_json"
            rows="6"
            class="form-control font-monospace @error('settings_json') is-invalid @enderror"
            placeholder='{"badge": "Featured"}'>{{ $settingsValue }}</textarea>

        @error('settings_json')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <small class="text-secondary">
            Optional. Enter valid JSON only. Leave blank if no additional
            settings are required.
        </small>
    </div>

</div>

{{-- Form Actions --}}
<div class="d-flex flex-wrap gap-2 mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="bx bx-save me-1"></i>
        {{ $submitLabel ?? 'Save Item' }}
    </button>

    <a
        href="{{ route('admin.homepage-section-items.index') }}"
        class="btn btn-outline-secondary">
        <i class="bx bx-arrow-back me-1"></i>
        Cancel
    </a>
</div>

{{-- Target dropdown filtering --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const typeSelect = document.getElementById('item_type');
        const targetSelect = document.getElementById('item_id');

        if (!typeSelect || !targetSelect) {
            return;
        }

        function filterTargets(resetSelection = false) {
            const selectedType = typeSelect.value;

            if (resetSelection) {
                targetSelect.value = '';
            }

            let hasAvailableTarget = false;

            Array.from(targetSelect.options).forEach(function(option) {
                if (!option.dataset.type) {
                    option.hidden = false;
                    return;
                }

                const matchesType = option.dataset.type === selectedType;

                option.hidden = !matchesType;

                if (matchesType) {
                    hasAvailableTarget = true;
                }
            });

            if (!targetSelect.value || resetSelection) {
                targetSelect.value = '';
            }

            targetSelect.disabled = !hasAvailableTarget;
        }

        typeSelect.addEventListener('change', function() {
            filterTargets(true);
        });

        filterTargets(false);
    });
</script>