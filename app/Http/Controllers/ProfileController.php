<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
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
