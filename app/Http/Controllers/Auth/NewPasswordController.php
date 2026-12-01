<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        $email = $request->query('email');
        $token = $request->route('token');

        abort_unless(
            is_string($email) &&
                filter_var($email, FILTER_VALIDATE_EMAIL) &&
                is_string($token) &&
                $token !== '',
            403,
            'Invalid or expired password reset link.'
        );

        $broker = Password::broker();

        $user = $broker->getUser([
            'email' => $email,
        ]);

        abort_unless(
            $user &&
                $broker->tokenExists($user, $token),
            403,
            'Invalid or expired password reset link.'
        );

        return view('auth.reset-password', [
            'request' => $request,
            'resetUser' => $user,
        ]);
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $request->only(
                'email',
                'password',
                'password_confirmation',
                'token'
            ),
            function (User $user) use ($request) {

                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Mark first-time Customer password setup as completed.
                $profile = $user->customerProfile;

                if (
                    $profile &&
                    in_array(
                        $profile->password_setup_status,
                        ['pending', 'sent'],
                        true
                    )
                ) {
                    $profile->forceFill([
                        'password_setup_status' => 'completed',
                        'password_setup_completed_at' => now(),
                    ])->save();
                }

                event(new PasswordReset($user));
            }
        );

        return $status == Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}
