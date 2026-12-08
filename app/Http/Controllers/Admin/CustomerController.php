<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerProfile;
use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\User;
use App\Services\CustomerCodeGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Throwable;

class CustomerController extends Controller
{
    /**
     * Display customer list.
     */
    public function index(Request $request): View
    {
        abort_unless(
            auth()->user()?->can('customers.view'),
            403,
            'You do not have permission to view customers.'
        );

        $customers = User::query()
            ->role('Customer')
            ->with('customerProfile')
            ->withCount('orders')
            ->addSelect([
                'total_paid_amount' => Payment::query()
                    ->selectRaw('COALESCE(SUM(payments.amount), 0)')
                    ->join('orders', 'orders.id', '=', 'payments.order_id')
                    ->whereColumn('orders.user_id', 'users.id')
                    ->where('payments.status', 'paid'),
            ])
            ->addSelect([
                'total_refunded_amount' => PaymentRefund::query()
                    ->selectRaw('COALESCE(SUM(payment_refunds.amount), 0)')
                    ->join(
                        'orders',
                        'orders.id',
                        '=',
                        'payment_refunds.order_id'
                    )
                    ->whereColumn('orders.user_id', 'users.id')
                    ->where('payment_refunds.status', 'processed'),
            ])
            ->when($request->filled('search'), function (
                Builder $query
            ) use ($request) {
                $search = trim($request->input('search'));

                $query->where(function (Builder $query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas(
                            'customerProfile',
                            function (Builder $profileQuery) use ($search) {
                                $profileQuery
                                    ->where('customer_code', 'like', "%{$search}%")
                                    ->orWhere('phone', 'like', "%{$search}%")
                                    ->orWhere('first_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%");
                            }
                        );
                });
            })
            ->when(
                $request->input('status') === 'active',
                fn(Builder $query) => $query->whereHas(
                    'customerProfile',
                    fn(Builder $profileQuery) =>
                    $profileQuery->where('status', true)
                )
            )
            ->when(
                $request->input('status') === 'inactive',
                fn(Builder $query) => $query->whereHas(
                    'customerProfile',
                    fn(Builder $profileQuery) =>
                    $profileQuery->where('status', false)
                )
            )
            ->orderByDesc('users.created_at')
            ->orderByDesc('users.id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    /**
     * Display customer creation form.
     */
    public function create(): View
    {
        abort_unless(
            auth()->user()?->can('customers.create'),
            403,
            'You do not have permission to create customers.'
        );

        return view('admin.customers.create');
    }

    /**
     * Store a new customer and send password setup invitation.
     */
    public function store(
        Request $request,
        CustomerCodeGenerator $customerCodeGenerator
    ): RedirectResponse {
        abort_unless(
            auth()->user()?->can('customers.create'),
            403,
            'You do not have permission to create customers.'
        );

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],

            'phone' => ['nullable', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],

            'date_of_birth' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'company_name' => ['nullable', 'string', 'max:255'],

            'gender' => ['required', Rule::in(['male', 'female'])],

            'marketing_sms_opt_in' => ['sometimes', 'boolean'],

            'status' => ['sometimes', 'boolean'],

            'notes' => ['nullable', 'string', 'max:10000'],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Create Customer Account & Profile
        |--------------------------------------------------------------------------
        */

        $customer = DB::transaction(function () use (
            $validated,
            $request,
            $customerCodeGenerator
        ) {
            $fullName = trim(
                $validated['first_name'] . ' ' .
                    ($validated['last_name'] ?? '')
            );

            $user = User::create([
                'name' => $fullName,
                'email' => $validated['email'],
                'password' => Str::random(64),
            ]);

            $user->assignRole('Customer');

            $profile = CustomerProfile::create([
                'user_id' => $user->id,
                'customer_code' => 'TMP-' . Str::uuid(),

                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'] ?? null,

                'phone' => $validated['phone'] ?? null,
                'alternate_phone' => $validated['alternate_phone'] ?? null,

                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'gender' => $validated['gender'],
                'avatar' => $validated['gender'],

                'company_name' => $validated['company_name'] ?? null,
                'notes' => $validated['notes'] ?? null,

                // Promotional email requires customer consent.
                'marketing_email_opt_in' => false,
                'marketing_email_opted_in_at' => null,
                'marketing_email_unsubscribed_at' => null,

                'marketing_sms_opt_in' =>
                $request->boolean('marketing_sms_opt_in'),

                'status' => $request->boolean('status'),

                'password_setup_status' => 'pending',
            ]);

            $profile->update([
                'customer_code' => $customerCodeGenerator->generate(
                    $profile->id
                ),
            ]);

            return $user;
        });

        /*
        |--------------------------------------------------------------------------
        | Send Password Setup Invitation
        |--------------------------------------------------------------------------
        */

        $invitationSent = false;

        try {
            $status = Password::sendResetLink([
                'email' => $customer->email,
            ]);

            if ($status === Password::RESET_LINK_SENT) {
                $customer->customerProfile()->update([
                    'password_setup_status' => 'sent',
                    'password_setup_sent_at' => now(),
                ]);

                $invitationSent = true;
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        if ($invitationSent) {
            $message = 'Customer created and password setup invitation submitted successfully.';
        } else {
            $message = 'Customer created successfully, but the invitation is pending. You can resend it later.';
        }

        return redirect()
            ->route('admin.customers.show', $customer->id)
            ->with('success', $message);
    }

    /**
     * Display customer details.
     */
    public function show(int $customer): View
    {
        abort_unless(
            auth()->user()?->can('customers.view'),
            403,
            'You do not have permission to view customers.'
        );

        $customer = User::query()
            ->role('Customer')
            ->with([
                'customerProfile',
                'addresses' => function ($query) {
                    $query->orderByDesc('created_at');
                },
                'orders' => function ($query) {
                    $query->with(['payments', 'refunds'])
                        ->orderByDesc('created_at');
                },
            ])
            ->findOrFail($customer);

        $totalPaid = $customer->orders->sum(
            fn($order) => $order->payments
                ->where('status', 'paid')
                ->sum('amount')
        );

        $totalRefunded = $customer->orders->sum(
            fn($order) => $order->refunds
                ->where('status', 'processed')
                ->sum('amount')
        );

        $netSpent = (float) $totalPaid - (float) $totalRefunded;

        return view('admin.customers.show', compact(
            'customer',
            'totalPaid',
            'totalRefunded',
            'netSpent'
        ));
    }

    /**
     * Display customer edit form.
     */
    public function edit(int $customer): View
    {
        abort_unless(
            auth()->user()?->can('customers.edit'),
            403,
            'You do not have permission to edit customers.'
        );

        $customer = User::query()
            ->role('Customer')
            ->with('customerProfile')
            ->findOrFail($customer);

        abort_unless(
            $customer->customerProfile,
            404,
            'Customer profile not found.'
        );

        return view('admin.customers.edit', compact('customer'));
    }

    /**
     * Update customer account and profile.
     */
    public function update(Request $request, int $customer): RedirectResponse
    {
        abort_unless(
            auth()->user()?->can('customers.edit'),
            403,
            'You do not have permission to edit customers.'
        );

        $customer = User::query()
            ->role('Customer')
            ->with('customerProfile')
            ->findOrFail($customer);

        $profile = $customer->customerProfile;

        abort_unless(
            $profile,
            404,
            'Customer profile not found.'
        );

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($customer->id),
            ],

            'phone' => ['nullable', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],

            'date_of_birth' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'company_name' => ['nullable', 'string', 'max:255'],

            'gender' => ['required', Rule::in(['male', 'female'])],

            'marketing_sms_opt_in' => ['sometimes', 'boolean'],

            'status' => ['sometimes', 'boolean'],

            'notes' => ['nullable', 'string', 'max:10000'],
        ]);

        $emailChanged = $customer->email !== $validated['email'];
        $requestedStatus = $request->boolean('status');

        // Never activate an account while it still has a deactivation placeholder email.
        if (
            $requestedStatus &&
            Str::endsWith(
                $validated['email'],
                '@inactive.pricetag.local'
            )
        ) {
            return redirect()
                ->route('admin.customers.edit', $customer->id)
                ->withInput()
                ->with(
                    'warning',
                    'Assign a valid email address before activating this customer.'
                );
        }

        $wasActive = (bool) $profile->status;

        DB::transaction(function () use (
            $customer,
            $profile,
            $validated,
            $request,
            $emailChanged,
            $requestedStatus,
            $wasActive
        ) {
            // Invalidate previous password reset/setup token.
            if ($emailChanged) {
                Password::broker()->deleteToken($customer);
            }

            $customer->update([
                'name' => trim(
                    $validated['first_name'] . ' ' .
                        ($validated['last_name'] ?? '')
                ),
                'email' => $validated['email'],
            ]);

            $profile->update([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'] ?? null,

                'phone' => $validated['phone'] ?? null,
                'alternate_phone' => $validated['alternate_phone'] ?? null,

                'date_of_birth' => $validated['date_of_birth'] ?? null,

                'company_name' => $validated['company_name'] ?? null,

                'gender' => $validated['gender'],
                'avatar' => $validated['gender'],

                // Promotional email consent is customer-controlled.
                // Admin updates must never modify these fields.

                'marketing_sms_opt_in' =>
                $request->boolean('marketing_sms_opt_in'),

                'status' => $requestedStatus,

                'notes' => $validated['notes'] ?? null,
            ]);

            // Record an Admin-initiated deactivation.
            if ($wasActive && ! $requestedStatus) {
                $profile->update([
                    'deactivated_at' => now(),
                    'deactivation_source' => 'admin',
                ]);
            }

            // A changed email requires a fresh invitation
            // only if the customer has not completed setup.
            if (
                $emailChanged &&
                in_array(
                    $profile->password_setup_status,
                    ['pending', 'sent'],
                    true
                )
            ) {
                $profile->update([
                    'password_setup_status' => 'pending',
                    'password_setup_sent_at' => null,
                ]);
            }
        });

        /*
        |--------------------------------------------------------------------------
        | Send New Password Setup Invitation
        |--------------------------------------------------------------------------
        */

        if (
            $emailChanged &&
            in_array(
                $profile->fresh()->password_setup_status,
                ['pending', 'sent'],
                true
            )
        ) {
            try {
                $status = Password::sendResetLink([
                    'email' => $customer->email,
                ]);

                if ($status === Password::RESET_LINK_SENT) {
                    $profile->update([
                        'password_setup_status' => 'sent',
                        'password_setup_sent_at' => now(),
                    ]);

                    return redirect()
                        ->route('admin.customers.show', $customer->id)
                        ->with(
                            'success',
                            'Customer updated and new password setup invitation submitted successfully.'
                        );
                }
            } catch (Throwable $exception) {
                report($exception);
            }

            return redirect()
                ->route('admin.customers.show', $customer->id)
                ->with(
                    'warning',
                    'Customer updated, but the new password setup invitation is pending. Please resend it later.'
                );
        }

        return redirect()
            ->route('admin.customers.show', $customer->id)
            ->with('success', 'Customer updated successfully.');
    }

    /**
     * Resend customer password setup invitation.
     */
    public function resendInvitation(int $customer): RedirectResponse
    {
        abort_unless(
            auth()->user()?->can('customers.manage'),
            403,
            'You do not have permission to resend invitations.'
        );

        $customer = User::query()
            ->role('Customer')
            ->with('customerProfile')
            ->findOrFail($customer);

        $profile = $customer->customerProfile;

        abort_unless(
            $profile,
            404,
            'Customer profile not found.'
        );

        if (! $profile->status) {
            return redirect()
                ->route('admin.customers.show', $customer->id)
                ->with(
                    'error',
                    'Cannot send an invitation to an inactive customer.'
                );
        }

        if ($profile->password_setup_status === 'completed') {
            return redirect()
                ->route('admin.customers.show', $customer->id)
                ->with(
                    'info',
                    'This customer has already completed password setup.'
                );
        }

        try {
            Password::broker()->deleteToken($customer);

            $profile->update([
                'password_setup_status' => 'pending',
                'password_setup_sent_at' => null,
            ]);

            $status = Password::sendResetLink([
                'email' => $customer->email,
            ]);

            if ($status === Password::RESET_LINK_SENT) {
                $profile->update([
                    'password_setup_status' => 'sent',
                    'password_setup_sent_at' => now(),
                ]);

                return redirect()
                    ->route('admin.customers.show', $customer->id)
                    ->with(
                        'success',
                        'Password setup invitation submitted successfully.'
                    );
            }

            return redirect()
                ->route('admin.customers.show', $customer->id)
                ->with(
                    'warning',
                    'Invitation could not be sent: ' . __($status)
                );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.customers.show', $customer->id)
                ->with(
                    'error',
                    'Invitation sending failed. Please check the mail configuration and try again.'
                );
        }
    }

    /**
     * Admin deactivates a customer without deleting account or history.
     */
    public function destroy(int $customer): RedirectResponse
    {
        abort_unless(
            auth()->user()?->can('customers.manage'),
            403,
            'You do not have permission to manage customers.'
        );

        $customer = User::query()
            ->role('Customer')
            ->with('customerProfile')
            ->findOrFail($customer);

        $profile = $customer->customerProfile;

        abort_unless(
            $profile,
            404,
            'Customer profile not found.'
        );

        if (! $profile->status) {
            return redirect()
                ->route('admin.customers.show', $customer->id)
                ->with('info', 'Customer is already inactive.');
        }

        DB::transaction(function () use ($profile) {
            $profile->update([
                'status' => false,
                'deactivated_at' => now(),
                'deactivation_source' => 'admin',
            ]);
        });

        return redirect()
            ->route('admin.customers.show', $customer->id)
            ->with(
                'success',
                'Customer deactivated successfully by Admin.'
            );
    }

    /**
     * Reactivate a previously deactivated customer.
     */
    public function activate(int $customer): RedirectResponse
    {
        abort_unless(
            auth()->user()?->can('customers.manage'),
            403,
            'You do not have permission to manage customers.'
        );

        $customer = User::query()
            ->role('Customer')
            ->with('customerProfile')
            ->findOrFail($customer);

        $profile = $customer->customerProfile;

        abort_unless(
            $profile,
            404,
            'Customer profile not found.'
        );

        if ($profile->status) {
            return redirect()
                ->route('admin.customers.show', $customer->id)
                ->with('info', 'Customer is already active.');
        }

        // A customer-deactivated account has no original email stored.
        // Admin must assign a new email before reactivation.
        if (
            Str::endsWith(
                $customer->email,
                '@inactive.pricetag.local'
            )
        ) {
            return redirect()
                ->route('admin.customers.show', $customer->id)
                ->with(
                    'warning',
                    'This customer deactivated their own account. Assign a new email address before reactivating.'
                );
        }

        DB::transaction(function () use ($profile) {
            // Keep the last deactivation date and source for Admin history.
            $profile->update([
                'status' => true,
            ]);
        });

        return redirect()
            ->route('admin.customers.show', $customer->id)
            ->with('success', 'Customer reactivated successfully.');
    }
}
