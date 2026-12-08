<section>
    @php
    $customerProfile = $user->customerProfile;
    $marketingEmailOptIn = (bool) ($customerProfile?->marketing_email_opt_in ?? false);
    @endphp

    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Marketing Email Preferences') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            Choose whether you want to receive promotional emails,
            special offers and website updates from PriceTag.
        </p>
    </header>

    @if (!$customerProfile)
    <div class="mt-4 rounded-md bg-red-50 p-4 text-sm text-red-700">
        Your customer profile is currently unavailable.
        Please contact customer support.
    </div>
    @else

    <form
        method="POST"
        action="{{ route('profile.marketing-email-preferences.update') }}"
        class="mt-6 space-y-5">
        @csrf
        @method('PATCH')

        <div class="flex items-start gap-3">

            <input
                type="hidden"
                name="marketing_email_opt_in"
                value="0">

            <input
                id="marketing_email_opt_in"
                type="checkbox"
                name="marketing_email_opt_in"
                value="1"
                @checked(old('marketing_email_opt_in', $marketingEmailOptIn))
                class="mt-1 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">

            <div>
                <label
                    for="marketing_email_opt_in"
                    class="font-medium text-sm text-gray-900">
                    Receive promotional emails from PriceTag
                </label>

                <p class="mt-1 text-sm text-gray-600">
                    I agree to receive promotional offers, discounts,
                    special announcements and website updates by email.
                </p>
            </div>

        </div>

        @error('marketing_email_opt_in')
        <p class="text-sm text-red-600">
            {{ $message }}
        </p>
        @enderror

        <div class="rounded-md bg-gray-50 p-4">
            @if ($marketingEmailOptIn)
            <p class="text-sm font-medium text-green-700">
                Promotional emails are currently enabled.
            </p>

            @if ($customerProfile->marketing_email_opted_in_at)
            <p class="mt-1 text-xs text-gray-500">
                Consent recorded:
                {{ $customerProfile->marketing_email_opted_in_at->format('d M Y, h:i A') }}
            </p>
            @endif
            @else
            <p class="text-sm font-medium text-gray-700">
                Promotional emails are currently disabled.
            </p>

            @if ($customerProfile->marketing_email_unsubscribed_at)
            <p class="mt-1 text-xs text-gray-500">
                Unsubscribed:
                {{ $customerProfile->marketing_email_unsubscribed_at->format('d M Y, h:i A') }}
            </p>
            @endif
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>
                Save Email Preferences
            </x-primary-button>

            @if (session('status') === 'marketing-email-preferences-updated')
            <p class="text-sm text-green-600">
                Email preferences updated successfully.
            </p>
            @endif
        </div>

    </form>

    @endif
</section>