@php
$isEdit = $emailCampaign->exists;

$selectedType = old('type', $emailCampaign->type ?? 'website_update');
$selectedTarget = old('target_type', $emailCampaign->target_type ?? 'all_members');

$scheduledValue = old(
'scheduled_at',
$emailCampaign->scheduled_at?->format('Y-m-d\TH:i')
);
@endphp

<form
    method="POST"
    enctype="multipart/form-data"
    action="{{ $isEdit
        ? route('admin.email-campaigns.update', $emailCampaign)
        : route('admin.email-campaigns.store') }}">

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

        {{-- Campaign Information --}}
        <div class="col-12">
            <h6 class="mb-0">Campaign Information</h6>
            <hr>
        </div>

        <div class="col-md-6">
            <label class="form-label">
                Campaign Name <span class="text-danger">*</span>
            </label>

            <input type="text"
                name="name"
                class="form-control"
                value="{{ old('name', $emailCampaign->name) }}"
                maxlength="150"
                placeholder="e.g. Winter Collection Launch"
                required>
        </div>

        <div class="col-md-6">
            <label class="form-label">
                Campaign Type <span class="text-danger">*</span>
            </label>

            <select name="type" class="form-select" required>
                <option value="website_update" @selected($selectedType==='website_update' )>
                    Website Update
                </option>

                <option value="offer" @selected($selectedType==='offer' )>
                    Offer / Promotion
                </option>
            </select>
        </div>

        <div class="col-12">
            <label class="form-label">
                Email Subject <span class="text-danger">*</span>
            </label>

            <input type="text"
                name="subject"
                class="form-control"
                value="{{ old('subject', $emailCampaign->subject) }}"
                maxlength="255"
                placeholder="Enter the email subject"
                required>
        </div>

        <div class="col-12">
            <label class="form-label">
                Email Message <span class="text-danger">*</span>
            </label>

            <textarea name="body"
                class="form-control"
                rows="9"
                maxlength="50000"
                placeholder="Write your campaign message..."
                required>{{ old('body', $emailCampaign->body) }}</textarea>

            <small class="text-muted">
                The message will be displayed in the customer's email.
            </small>
        </div>

        {{-- Banner --}}
        <div class="col-12">
            <hr>
            <h6 class="mb-0">Campaign Banner</h6>
        </div>

        <div class="col-md-8">
            <label class="form-label">Banner Image</label>

            <input type="file"
                name="banner_image"
                class="form-control"
                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

            <small class="text-muted">
                JPG, JPEG, PNG or WEBP. Maximum 5 MB.
            </small>
        </div>

        @if($isEdit && $emailCampaign->banner_image)
        <div class="col-md-4">
            <label class="form-label d-block">Current Banner</label>

            <img
                src="{{ asset('storage/' . $emailCampaign->banner_image) }}"
                alt="Campaign banner"
                class="img-fluid rounded border"
                style="max-height:120px;">

            <div class="form-check mt-2">
                <input type="checkbox"
                    name="remove_banner_image"
                    value="1"
                    class="form-check-input"
                    id="remove_banner_image">

                <label class="form-check-label" for="remove_banner_image">
                    Remove current banner
                </label>
            </div>
        </div>
        @endif

        {{-- Call to Action --}}
        <div class="col-12">
            <hr>
            <h6 class="mb-0">Call To Action (Optional)</h6>
        </div>

        <div class="col-md-6">
            <label class="form-label">Button Label</label>

            <input type="text"
                name="cta_label"
                class="form-control"
                value="{{ old('cta_label', $emailCampaign->cta_label) }}"
                maxlength="100"
                placeholder="e.g. Shop Now">
        </div>

        <div class="col-md-6">
            <label class="form-label">Button URL</label>

            <input type="url"
                name="cta_url"
                class="form-control"
                value="{{ old('cta_url', $emailCampaign->cta_url) }}"
                maxlength="2000"
                placeholder="https://example.com">
        </div>

        {{-- Audience --}}
        <div class="col-12">
            <hr>
            <h6 class="mb-0">Target Audience</h6>
        </div>

        <div class="col-md-6">
            <label class="form-label">
                Audience Type <span class="text-danger">*</span>
            </label>

            <select name="target_type"
                id="target_type"
                class="form-select"
                required>

                <option value="all_members"
                    @selected($selectedTarget==='all_members' )>
                    All Eligible Customers
                </option>

                <option value="tier"
                    @selected($selectedTarget==='tier' )>
                    Specific Membership Tier
                </option>
            </select>

            <small class="text-muted">
                Only customers who have opted in to promotional emails will receive campaigns.
            </small>
        </div>

        <div class="col-md-6" id="membership-tier-field">
            <label class="form-label">
                Membership Tier <span class="text-danger">*</span>
            </label>

            <select name="membership_tier_id"
                id="membership_tier_id"
                class="form-select">

                <option value="">Select Membership Tier</option>

                @foreach($tiers as $tier)
                <option
                    value="{{ $tier->id }}"
                    @selected((string) old('membership_tier_id', $emailCampaign->membership_tier_id) === (string) $tier->id)>
                    {{ $tier->name }}
                </option>
                @endforeach
            </select>
        </div>

        {{-- Scheduling --}}
        <div class="col-12">
            <hr>
            <h6 class="mb-0">Scheduling</h6>
        </div>

        <div class="col-md-6">
            <label class="form-label">Schedule Date & Time</label>

            <input type="datetime-local"
                name="scheduled_at"
                class="form-control"
                value="{{ $scheduledValue }}">

            <small class="text-muted">
                Leave empty to save as Draft. A future date automatically sets the campaign to Scheduled.
            </small>
        </div>

        <div class="col-12">
            <div class="alert alert-info mb-0">
                <i class="bx bx-info-circle me-1"></i>
                Saving this form will not immediately send emails. Use the Send Now action from the campaign list when you are ready.
            </div>
        </div>

        {{-- Buttons --}}
        <div class="col-12 d-flex gap-2 justify-content-end mt-4">

            <a href="{{ route('admin.email-campaigns.index') }}"
                class="btn btn-light">
                Cancel
            </a>

            <button type="submit" class="btn btn-primary">
                <i class="bx bx-save me-1"></i>
                {{ $isEdit ? 'Update Campaign' : 'Save Campaign' }}
            </button>

        </div>

    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const targetType = document.getElementById('target_type');
        const tierField = document.getElementById('membership-tier-field');
        const tierSelect = document.getElementById('membership_tier_id');

        function updateAudienceFields() {
            const isTier = targetType.value === 'tier';

            tierField.style.display = isTier ? '' : 'none';
            tierSelect.required = isTier;

            if (!isTier) {
                tierSelect.value = '';
            }
        }

        targetType.addEventListener('change', updateAudienceFields);

        updateAudienceFields();
    });
</script>