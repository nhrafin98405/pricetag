<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\CustomerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')
            ->with('status', 'profile-updated');
    }

    /**
     * Update customer promotional email consent.
     */
    public function updateMarketingEmailPreferences(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'marketing_email_opt_in' => [
                'required',
                'boolean',
            ],
        ]);

        $user = $request->user();

        abort_unless($user->hasRole('Customer'), 403);

        $optIn = (bool) $validated['marketing_email_opt_in'];

        DB::transaction(function () use ($user, $optIn) {
            $customerProfile = CustomerProfile::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $customerProfile && $customerProfile->status,
                404
            );

            $currentlyOptedIn = (bool) $customerProfile->marketing_email_opt_in;

            if ($optIn) {
                $customerProfile->update([
                    'marketing_email_opt_in' => true,

                    'marketing_email_opted_in_at' =>
                    $currentlyOptedIn
                        ? $customerProfile->marketing_email_opted_in_at
                        : now(),

                    'marketing_email_unsubscribed_at' => null,
                ]);

                return;
            }

            $customerProfile->update([
                'marketing_email_opt_in' => false,

                'marketing_email_unsubscribed_at' =>
                $currentlyOptedIn
                    ? now()
                    : $customerProfile->marketing_email_unsubscribed_at,
            ]);
        }, 3);

        return Redirect::route('profile.edit')
            ->with('status', 'marketing-email-preferences-updated');
    }

    /**
     * Update customer membership consent.
     *
     * Disabling membership opt-in does not cancel
     * or modify an existing membership.
     */
    public function updateMembershipPreferences(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'membership_opt_in' => [
                'required',
                'boolean',
            ],
        ]);

        $user = $request->user();

        abort_unless($user->hasRole('Customer'), 403);

        $optIn = (bool) $validated['membership_opt_in'];

        DB::transaction(function () use ($user, $optIn) {
            $customerProfile = CustomerProfile::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $customerProfile && $customerProfile->status,
                404
            );

            $currentlyOptedIn = (bool) $customerProfile->membership_opt_in;

            if ($optIn) {
                $customerProfile->update([
                    'membership_opt_in' => true,

                    'membership_opted_in_at' =>
                    $currentlyOptedIn
                        ? $customerProfile->membership_opted_in_at
                        : now(),
                ]);

                return;
            }

            $customerProfile->update([
                'membership_opt_in' => false,
            ]);
        }, 3);

        return Redirect::route('profile.edit')
            ->with('status', 'membership-preferences-updated');
    }

    /**
     * Customer initiated account deactivation.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        abort_unless($user->hasRole('Customer'), 403);

        $customerProfile = $user->customerProfile;

        abort_unless($customerProfile, 404);

        $originalEmail = $user->email;

        DB::transaction(function () use (
            $user,
            $customerProfile,
            $originalEmail
        ) {
            // Release the original email address.
            $user->email = 'deactivated-' . $user->id . '-' . Str::uuid()
                . '@inactive.pricetag.local';

            $user->email_verified_at = null;
            $user->remember_token = null;
            $user->save();

            // Preserve customer history and record deactivation.
            $customerProfile->status = false;
            $customerProfile->deactivated_at = now();
            $customerProfile->deactivation_source = 'customer';
            $customerProfile->save();

            // Delete outstanding password reset token.
            DB::table('password_reset_tokens')
                ->where('email', $originalEmail)
                ->delete();

            // Invalidate database sessions.
            if (DB::getSchemaBuilder()->hasTable('sessions')) {
                DB::table('sessions')
                    ->where('user_id', $user->id)
                    ->delete();
            }
        });

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/')
            ->with('status', 'account-deactivated');
    }
}
