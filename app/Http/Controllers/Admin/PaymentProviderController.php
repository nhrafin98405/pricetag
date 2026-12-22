<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentProvider;
use App\Services\Payment\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PaymentProviderController extends Controller
{
    public function index(Request $request): View
    {
        $totalCount = PaymentProvider::count();

        $gatewayCount = PaymentProvider::where('type', 'gateway')->count();

        $offlineCount = PaymentProvider::where('type', 'offline')->count();

        $activeCount = PaymentProvider::where('status', true)->count();

        $providers = PaymentProvider::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->input('search'));

                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('type'), function ($query) use ($request) {
                $query->where('type', $request->input('type'));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->boolean('status'));
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $configuredProviderIds = [];

        foreach ($providers as $provider) {
            $credentials = $provider->credentials ?? [];
            $settings = $provider->settings ?? [];

            $hasCredentials = !empty($credentials);

            $hasManualAccount = !empty($settings['account_number'] ?? null)
                && !empty($settings['account_name'] ?? null);

            if ($hasCredentials || $hasManualAccount) {
                $configuredProviderIds[] = $provider->id;
            }
        }

        return view('admin.payment-providers.index', compact(
            'providers',
            'totalCount',
            'gatewayCount',
            'offlineCount',
            'activeCount',
            'configuredProviderIds'
        ));
    }

    public function edit(PaymentProvider $paymentProvider): View
    {
        $credentials = $paymentProvider->credentials ?? [];

        $settings = $paymentProvider->settings ?? [];

        $methods = $paymentProvider->methods()
            ->orderBy('name')
            ->get();

        return view('admin.payment-providers.edit', [
            'provider' => $paymentProvider,
            'hasCredentials' => !empty($credentials),
            'settingsJson' => json_encode(
                $settings,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            ),
            'methods' => $methods,
        ]);
    }

    public function update(
        Request $request,
        PaymentProvider $paymentProvider
    ): RedirectResponse {
        $validated = $request->validate([
            'is_test_mode' => ['required', 'boolean'],
            'status' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'credentials_json' => ['nullable', 'string', 'max:10000'],
            'settings_json' => ['nullable', 'string', 'max:10000'],
        ]);

        $credentials = $paymentProvider->credentials ?? [];

        // Blank input preserves existing credentials.
        if (filled($validated['credentials_json'] ?? null)) {
            $credentials = $this->decodeJsonObject(
                $validated['credentials_json'],
                'credentials_json'
            );

            if (empty($credentials)) {
                throw ValidationException::withMessages([
                    'credentials_json' => 'Credentials cannot be an empty object.',
                ]);
            }
        }

        $settings = $paymentProvider->settings ?? [];

        // Blank input preserves existing settings.
        if (filled($validated['settings_json'] ?? null)) {
            $settings = $this->decodeJsonObject(
                $validated['settings_json'],
                'settings_json'
            );
        }

        DB::transaction(function () use (
            $paymentProvider,
            $validated,
            $credentials,
            $settings
        ) {
            $provider = PaymentProvider::query()
                ->lockForUpdate()
                ->findOrFail($paymentProvider->id);

            $provider->credentials = $credentials;
            $provider->settings = $settings;
            $provider->is_test_mode = (bool) $validated['is_test_mode'];
            $provider->sort_order = (int) $validated['sort_order'];

            $requestedStatus = (bool) $validated['status'];

            // Validate readiness before enabling.
            if ($requestedStatus) {
                $provider->status = true;

                $this->validateProviderReadiness($provider);
            } else {
                $provider->status = false;
            }

            $provider->save();
        });

        return redirect()
            ->route('admin.payment-providers.index')
            ->with(
                'success',
                'Payment provider configuration updated successfully.'
            );
    }

    public function toggleStatus(
        PaymentProvider $paymentProvider
    ): RedirectResponse {
        DB::transaction(function () use ($paymentProvider) {
            $provider = PaymentProvider::query()
                ->lockForUpdate()
                ->findOrFail($paymentProvider->id);

            $newStatus = !(bool) $provider->status;

            if ($newStatus) {
                $provider->status = true;

                $this->validateProviderReadiness($provider);
            } else {
                $provider->status = false;
            }

            $provider->save();
        });

        $paymentProvider->refresh();

        return redirect()
            ->route('admin.payment-providers.index')
            ->with(
                'success',
                $paymentProvider->status
                    ? 'Payment provider enabled successfully.'
                    : 'Payment provider disabled successfully.'
            );
    }

    /**
     * Validate provider configuration before activation.
     */
    private function validateProviderReadiness(
        PaymentProvider $provider
    ): void {
        if (empty($provider->driver)) {
            throw ValidationException::withMessages([
                'status' => 'This payment provider has no registered driver.',
            ]);
        }

        if (
            app()->environment('production')
            && strtolower($provider->driver) === 'fake'
        ) {
            throw ValidationException::withMessages([
                'status' => 'Fake payment driver cannot be enabled in production.',
            ]);
        }

        // A provider must have at least one active, enabled payment method.
        $hasActiveMethod = $provider->activeMethods()
            ->where('payment_methods.status', true)
            ->exists();

        if (!$hasActiveMethod) {
            throw ValidationException::withMessages([
                'status' => 'Enable at least one payment method for this provider first.',
            ]);
        }

        $settings = $provider->settings ?? [];
        $credentials = $provider->credentials ?? [];

        /*
        |--------------------------------------------------------------------------
        | Manual MFS readiness
        |--------------------------------------------------------------------------
        */

        if ($provider->driver === 'manual_mfs') {
            $accountNumber = trim(
                (string) ($settings['account_number'] ?? '')
            );

            $accountName = trim(
                (string) ($settings['account_name'] ?? '')
            );

            $accountType = strtolower(
                trim((string) ($settings['account_type'] ?? ''))
            );

            if ($accountNumber === '') {
                throw ValidationException::withMessages([
                    'settings_json' => 'Merchant account number is required.',
                ]);
            }

            if ($accountName === '') {
                throw ValidationException::withMessages([
                    'settings_json' => 'Merchant account name is required.',
                ]);
            }

            if ($accountType !== 'merchant') {
                throw ValidationException::withMessages([
                    'settings_json' => 'A Merchant Account is required for this payment provider.',
                ]);
            }

            $currency = strtoupper(
                trim((string) ($settings['currency'] ?? 'BDT'))
            );

            if ($currency !== 'BDT') {
                throw ValidationException::withMessages([
                    'settings_json' => 'Manual Bangladesh MFS providers must use BDT.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Driver registration validation
        |--------------------------------------------------------------------------
        |
        | Resolve the driver through the existing PaymentService.
        | A provider with an unregistered driver cannot be activated.
        |
        */

        try {
            $candidate = clone $provider;

            $candidate->status = true;

            app(PaymentService::class)->driver($candidate);
        } catch (Throwable $exception) {
            throw ValidationException::withMessages([
                'status' => 'Payment driver is not available or correctly configured. '
                    . 'Please verify the driver registration and configuration.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | COD readiness
        |--------------------------------------------------------------------------
        */

        if ($provider->code === 'cod' && $provider->driver !== 'cod') {
            throw ValidationException::withMessages([
                'status' => 'Cash on Delivery must use the registered COD driver.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | API gateway readiness
        |--------------------------------------------------------------------------
        |
        | API providers must have credentials before activation.
        | Manual MFS and COD do not require API credentials.
        |
        */

        if (
            in_array($provider->type, ['gateway', 'direct'], true)
            && $provider->driver !== 'manual_mfs'
            && $provider->driver !== 'cod'
            && empty($credentials)
        ) {
            throw ValidationException::withMessages([
                'credentials_json' => 'API payment credentials are required before activation.',
            ]);
        }
    }

    private function decodeJsonObject(
        string $json,
        string $field
    ): array {
        try {
            $decoded = json_decode(
                $json,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            throw ValidationException::withMessages([
                $field => 'Please enter valid JSON.',
            ]);
        }

        if (!is_array($decoded) || array_is_list($decoded)) {
            throw ValidationException::withMessages([
                $field => 'Please enter a JSON object using key-value pairs.',
            ]);
        }

        return $decoded;
    }
}
