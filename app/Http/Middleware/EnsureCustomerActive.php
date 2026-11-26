<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Only enforce customer account status for Customer role.
        if ($user->hasRole('Customer')) {
            $profile = $user->customerProfile;

            if (! $profile || ! $profile->status) {
                Auth::guard('web')->logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route('login')
                    ->withErrors([
                        'email' => 'Your account is inactive or unavailable. Please contact support.',
                    ]);
            }
        }

        return $next($request);
    }
}
