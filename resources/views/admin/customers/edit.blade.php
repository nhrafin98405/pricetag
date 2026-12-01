@extends('layouts.admin.app')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
            <div class="breadcrumb-title pe-3">Customer Management</div>

            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.dashboard') }}">
                                <i class="bx bx-home-alt"></i>
                            </a>
                        </li>

                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.customers.index') }}">
                                Customers
                            </a>
                        </li>

                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.customers.show', $customer->id) }}">
                                {{ $customer->customerProfile->first_name }}
                                {{ $customer->customerProfile->last_name }}
                            </a>
                        </li>

                        <li class="breadcrumb-item active" aria-current="page">
                            Edit Customer
                        </li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row">
            <div class="col-12">

                <form method="POST"
                    action="{{ route('admin.customers.update', $customer->id) }}">

                    @csrf
                    @method('PUT')

                    @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    {{-- Account Information --}}
                    <div class="card radius-10 mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">Account Information</h5>
                        </div>

                        <div class="card-body">
                            <div class="row">

                                <div class="col-md-6 mb-3">
                                    <label for="first_name" class="form-label">
                                        First Name <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="first_name"
                                        name="first_name"
                                        class="form-control @error('first_name') is-invalid @enderror"
                                        value="{{ old('first_name', $customer->customerProfile->first_name) }}"
                                        maxlength="120"
                                        required>

                                    @error('first_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="last_name" class="form-label">
                                        Last Name
                                    </label>

                                    <input
                                        type="text"
                                        id="last_name"
                                        name="last_name"
                                        class="form-control @error('last_name') is-invalid @enderror"
                                        value="{{ old('last_name', $customer->customerProfile->last_name) }}"
                                        maxlength="120">

                                    @error('last_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">
                                        Email Address <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        class="form-control @error('email') is-invalid @enderror"
                                        value="{{ old('email', $customer->email) }}"
                                        maxlength="255"
                                        required>

                                    @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Customer Code</label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        value="{{ $customer->customerProfile->customer_code }}"
                                        disabled>

                                    <small class="text-muted">
                                        Customer Code cannot be changed.
                                    </small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Password Setup Status</label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        value="{{ ucfirst($customer->customerProfile->password_setup_status ?? 'pending') }}"
                                        disabled>

                                    <small class="text-muted">
                                        Password is managed by the customer through the secure setup process.
                                    </small>
                                </div>

                            </div>
                        </div>
                    </div>

                    {{-- Contact Information --}}
                    <div class="card radius-10 mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">Contact Information</h5>
                        </div>

                        <div class="card-body">
                            <div class="row">

                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">
                                        Phone Number
                                    </label>

                                    <input
                                        type="text"
                                        id="phone"
                                        name="phone"
                                        class="form-control @error('phone') is-invalid @enderror"
                                        value="{{ old('phone', $customer->customerProfile->phone) }}"
                                        maxlength="30">

                                    @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="alternate_phone" class="form-label">
                                        Alternate Phone
                                    </label>

                                    <input
                                        type="text"
                                        id="alternate_phone"
                                        name="alternate_phone"
                                        class="form-control @error('alternate_phone') is-invalid @enderror"
                                        value="{{ old('alternate_phone', $customer->customerProfile->alternate_phone) }}"
                                        maxlength="30">

                                    @error('alternate_phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="date_of_birth" class="form-label">
                                        Date of Birth
                                    </label>

                                    <input
                                        type="date"
                                        id="date_of_birth"
                                        name="date_of_birth"
                                        class="form-control @error('date_of_birth') is-invalid @enderror"
                                        value="{{ old('date_of_birth', $customer->customerProfile->date_of_birth?->format('Y-m-d')) }}">

                                    @error('date_of_birth')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="company_name" class="form-label">
                                        Company Name
                                    </label>

                                    <input
                                        type="text"
                                        id="company_name"
                                        name="company_name"
                                        class="form-control @error('company_name') is-invalid @enderror"
                                        value="{{ old('company_name', $customer->customerProfile->company_name) }}"
                                        maxlength="255">

                                    @error('company_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                            </div>
                        </div>
                    </div>

                    {{-- Personal Information --}}
                    <div class="card radius-10 mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">Personal Information</h5>
                        </div>

                        <div class="card-body">
                            <div class="row">

                                <div class="col-md-6 mb-3">
                                    <label for="gender" class="form-label">
                                        Gender <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        id="gender"
                                        name="gender"
                                        class="form-select @error('gender') is-invalid @enderror"
                                        required>

                                        <option value="">Select Gender</option>

                                        <option value="male"
                                            @selected(old('gender', $customer->customerProfile->gender) === 'male')>
                                            Male
                                        </option>

                                        <option value="female"
                                            @selected(old('gender', $customer->customerProfile->gender) === 'female')>
                                            Female
                                        </option>
                                    </select>

                                    @error('gender')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror

                                    <small class="text-muted">
                                        Avatar will be assigned automatically based on gender.
                                    </small>
                                </div>

                                {{-- Automatic Avatar Preview --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        Assigned Customer Avatar
                                    </label>

                                    <div
                                        id="avatarPreviewContainer"
                                        class="d-flex align-items-center gap-3">

                                        <img
                                            id="avatarPreview"
                                            src="{{ old('gender', $customer->customerProfile->gender) === 'male' ? asset('images/avatars/male.png') : (old('gender', $customer->customerProfile->gender) === 'female' ? asset('images/avatars/female.png') : '') }}"
                                            alt="Customer Avatar"
                                            width="100"
                                            height="100"
                                            class="rounded-circle border"
                                            style="object-fit: cover;">

                                        <div>
                                            <h6 id="avatarGenderLabel" class="mb-1">
                                                {{ old('gender', $customer->customerProfile->gender) ? ucfirst(old('gender', $customer->customerProfile->gender)) . ' Avatar' : '' }}
                                            </h6>

                                            <small class="text-muted">
                                                Automatically assigned by gender.
                                            </small>
                                        </div>
                                    </div>

                                    <div
                                        id="avatarPreviewPlaceholder"
                                        class="text-muted"
                                        style="{{ old('gender', $customer->customerProfile->gender) ? 'display: none;' : '' }}">
                                        <small>
                                            Select gender to preview the customer avatar.
                                        </small>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    {{-- Marketing Preferences --}}
                    <div class="card radius-10 mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">Marketing Preferences</h5>
                        </div>

                        <div class="card-body">

                            <div class="form-check mb-3">
                                <input
                                    type="checkbox"
                                    id="marketing_email_opt_in"
                                    name="marketing_email_opt_in"
                                    value="1"
                                    class="form-check-input"
                                    @checked(old('marketing_email_opt_in', $customer->customerProfile->marketing_email_opt_in))>

                                <label for="marketing_email_opt_in" class="form-check-label">
                                    Subscribe to Marketing Emails
                                </label>
                            </div>

                            <div class="form-check">
                                <input
                                    type="checkbox"
                                    id="marketing_sms_opt_in"
                                    name="marketing_sms_opt_in"
                                    value="1"
                                    class="form-check-input"
                                    @checked(old('marketing_sms_opt_in', $customer->customerProfile->marketing_sms_opt_in))>

                                <label for="marketing_sms_opt_in" class="form-check-label">
                                    Subscribe to Marketing SMS
                                </label>
                            </div>

                        </div>
                    </div>

                    {{-- Account Settings --}}
                    <div class="card radius-10 mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">Account Settings</h5>
                        </div>

                        <div class="card-body">

                            <div class="form-check form-switch mb-3">
                                <input
                                    type="checkbox"
                                    id="status"
                                    name="status"
                                    value="1"
                                    class="form-check-input"
                                    @checked(old('status', $customer->customerProfile->status))>

                                <label for="status" class="form-check-label">
                                    Active Customer Account
                                </label>
                            </div>

                            <div class="mb-3">
                                <label for="notes" class="form-label">
                                    Internal Notes
                                </label>

                                <textarea
                                    id="notes"
                                    name="notes"
                                    rows="4"
                                    class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $customer->customerProfile->notes) }}</textarea>

                                @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-4">

                        <button type="submit" class="btn btn-primary">
                            <i class="bx bx-save me-1"></i>
                            Update Customer
                        </button>

                        <a href="{{ route('admin.customers.show', $customer->id) }}"
                            class="btn btn-light">
                            Cancel
                        </a>

                    </div>

                </form>

            </div>
        </div>

    </div>
</div>

<div class="overlay toggle-icon"></div>

<a href="javascript:;" class="back-to-top">
    <i class="bx bxs-up-arrow-alt"></i>
</a>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const genderSelect = document.getElementById('gender');
        const avatarContainer = document.getElementById('avatarPreviewContainer');
        const avatarImage = document.getElementById('avatarPreview');
        const avatarGenderLabel = document.getElementById('avatarGenderLabel');
        const avatarPlaceholder = document.getElementById('avatarPreviewPlaceholder');

        if (!genderSelect || !avatarContainer || !avatarImage) {
            return;
        }

        const avatarPaths = {
            male: @json(asset('images/avatars/male.png')),
            female: @json(asset('images/avatars/female.png'))
        };

        function updateAvatarPreview() {
            const gender = genderSelect.value;

            if (avatarPaths[gender]) {
                avatarImage.src = avatarPaths[gender];
                avatarImage.alt = gender === 'male' ?
                    'Male Customer Avatar' :
                    'Female Customer Avatar';

                avatarGenderLabel.textContent =
                    gender.charAt(0).toUpperCase() + gender.slice(1) + ' Avatar';

                avatarContainer.style.display = 'flex';
                avatarPlaceholder.style.display = 'none';
            } else {
                avatarImage.removeAttribute('src');
                avatarContainer.style.display = 'none';
                avatarPlaceholder.style.display = 'block';
            }
        }

        genderSelect.addEventListener('change', updateAvatarPreview);

        updateAvatarPreview();
    });
</script>
@endsection