<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Membership Preferences') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Enable Membership Opt-in if you want to receive PriceTag membership benefits and become eligible for future membership assignments and automatic upgrades.') }}
        </p>
    </header>

    @php
    $customerProfile = auth()->user()->customerProfile;
    $membershipOptIn = (bool) ($customerProfile?->membership_opt_in ?? false);
    @endphp

    <form method="POST"
        action="{{ route('profile.membership-preferences.update') }}"
        class="mt-6 space-y-6">

        @csrf
        @method('PATCH')

        <div>
            {{-- Unchecked checkbox must submit 0 --}}
            <input type="hidden" name="membership_opt_in" value="0">

            <label for="membership_opt_in" class="flex items-start gap-3">
                <input
                    id="membership_opt_in"
                    name="membership_opt_in"
                    type="checkbox"
                    value="1"
                    {{ $membershipOptIn ? 'checked' : '' }}
                    class="mt-1 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">

                <span class="text-sm text-gray-700">
                    <span class="font-medium text-gray-900">
                        {{ __('I want to opt in to PriceTag Membership.') }}
                    </span>

                    <span class="block mt-1 text-gray-600">
                        {{ __('I agree to become eligible for membership assignment, renewal, reactivation and automatic tier upgrades.') }}
                    </span>
                </span>
            </label>

            @error('membership_opt_in')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="rounded-md bg-blue-50 p-4 text-sm text-blue-800">
            <p>
                <strong>{{ __('Important:') }}</strong>
                {{ __('Turning off Membership Opt-in will not cancel your existing active membership. It will only prevent future membership assignments, tier changes, renewals and reactivations until you opt in again.') }}
            </p>
        </div>

        @if ($customerProfile?->membership_opted_in_at)
        <p class="text-xs text-gray-500">
            {{ __('Last opted-in date:') }}
            {{ $customerProfile->membership_opted_in_at->format('d M Y, h:i A') }}
        </p>
        @endif

        <div class="flex items-center gap-4">
            <x-primary-button>
                {{ __('Save Membership Preferences') }}
            </x-primary-button>

            @if (session('status') === 'membership-preferences-updated')
            <p class="text-sm text-green-600">
                {{ __('Membership preferences updated successfully.') }}
            </p>
            @endif
        </div>
    </form>
</section>