<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationThankYouMail;
use App\Models\CustomerProfile;
use App\Models\User;
use App\Services\CustomerCodeGenerator;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(
        Request $request,
        CustomerCodeGenerator $customerCodeGenerator
    ): RedirectResponse {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:' . User::class,
            ],
            'password' => [
                'required',
                'confirmed',
                Rules\Password::defaults(),
            ],
        ]);

        $user = DB::transaction(function () use (
            $request,
            $customerCodeGenerator
        ) {
            // Create customer user account.
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            // Assign Customer role.
            $user->assignRole('Customer');

            // Create profile with a temporary unique code.
            // Membership Opt-in remains OFF by default.
            $profile = CustomerProfile::create([
                'user_id' => $user->id,
                'customer_code' => 'TMP-' . Str::uuid(),
            ]);

            // Generate final customer code using profile ID.
            $profile->update([
                'customer_code' => $customerCodeGenerator->generate(
                    $profile->id
                ),
            ]);

            return $user;
        });

        // Preserve the existing Laravel registration event.
        event(new Registered($user));

        // Queue transactional welcome email.
        // This intentionally does not depend on marketing email consent.
        Mail::to($user->email)->queue(
            new RegistrationThankYouMail($user)
        );

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
