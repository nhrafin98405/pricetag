<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationThankYouMail;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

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
            'password' => [
                'required',
                'confirmed',
                Rules\Password::defaults(),
            ],
        ]);

        // Only an Admin-invited Customer with a successfully
        // sent setup invitation is eligible for the welcome email.
        $welcomeEmailUserId = null;

        $status = Password::reset(
            $request->only(
                'email',
                'password',
                'password_confirmation',
                'token'
            ),
            function (User $user) use (
                $request,
                &$welcomeEmailUserId
            ) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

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

                    // A sent invitation identifies an Admin-created
                    // Customer completing their first password setup.
                    if (
                        $profile->password_setup_sent_at !== null
                    ) {
                        $welcomeEmailUserId = $user->id;
                    }
                }

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            // Queue the welcome email only after successful reset.
            if ($welcomeEmailUserId !== null) {
                try {
                    $welcomeUser = User::find($welcomeEmailUserId);

                    if ($welcomeUser) {
                        Mail::to($welcomeUser->email)->queue(
                            new RegistrationThankYouMail($welcomeUser)
                        );
                    }
                } catch (Throwable $exception) {
                    // Password setup must remain successful even if
                    // the welcome email queue operation encounters an error.
                    report($exception);
                }
            }

            return redirect()
                ->route('login')
                ->with('status', __($status));
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => __($status),
            ]);
    }
}
