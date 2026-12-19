<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerMembership;
use App\Models\MembershipHistory;
use App\Models\MembershipTier;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Http\Request;

class CustomerMembershipController extends Controller
{
    public function __construct(
        private readonly MembershipService $membershipService
    ) {}

    /**
     * Display customer membership list.
     */
    public function index(Request $request)
    {
        $customersQuery = User::role('Customer')
            ->whereHas('customerProfile', function ($query) {
                $query->withTrashed();
            })
            ->with([
                'customerProfile' => function ($query) {
                    $query->withTrashed();
                },
                'membership.membershipTier',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $customersQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('customerProfile', function ($profileQuery) use ($search) {
                        $profileQuery->withTrashed()
                            ->where(function ($q) use ($search) {
                                $q->where('customer_code', 'like', "%{$search}%")
                                    ->orWhere('first_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%")
                                    ->orWhere('phone', 'like', "%{$search}%");
                            });
                    });
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Customer Account Status Filter
        |--------------------------------------------------------------------------
        */

        if ($request->input('customer_status') === 'active') {
            $customersQuery->whereHas('customerProfile', function ($query) {
                $query->where('status', true)
                    ->whereNull('deleted_at');
            });
        } elseif ($request->input('customer_status') === 'inactive') {
            $customersQuery->whereHas('customerProfile', function ($query) {
                $query->withTrashed()
                    ->where(function ($q) {
                        $q->where('status', false)
                            ->orWhereNotNull('deleted_at');
                    });
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Membership Status Filter
        |--------------------------------------------------------------------------
        */

        $membershipStatus = $request->input('membership_status');

        if ($membershipStatus === 'unassigned') {
            $customersQuery->whereDoesntHave('membership');
        } elseif ($membershipStatus === 'active') {
            $customersQuery->whereHas('membership', function ($query) {
                $query->where('status', CustomerMembership::STATUS_ACTIVE)
                    ->where(function ($expiryQuery) {
                        $expiryQuery->whereNull('expires_at')
                            ->orWhere('expires_at', '>', now());
                    });
            });
        } elseif ($membershipStatus === 'expired') {
            $customersQuery->whereHas('membership', function ($query) {
                $query->where(function ($statusQuery) {
                    $statusQuery->where(
                        'status',
                        CustomerMembership::STATUS_EXPIRED
                    )->orWhere(function ($activeQuery) {
                        $activeQuery->where(
                            'status',
                            CustomerMembership::STATUS_ACTIVE
                        )->whereNotNull('expires_at')
                            ->where('expires_at', '<=', now());
                    });
                });
            });
        } elseif ($membershipStatus === 'suspended') {
            $customersQuery->whereHas('membership', function ($query) {
                $query->where(
                    'status',
                    CustomerMembership::STATUS_SUSPENDED
                );
            });
        } elseif ($membershipStatus === 'cancelled') {
            $customersQuery->whereHas('membership', function ($query) {
                $query->where(
                    'status',
                    CustomerMembership::STATUS_CANCELLED
                );
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Membership Opt-in Filter
        |--------------------------------------------------------------------------
        */

        $membershipOptIn = $request->input('membership_opt_in');

        if ($membershipOptIn === 'yes') {
            $customersQuery->whereHas('customerProfile', function ($query) {
                $query->withTrashed()
                    ->where('membership_opt_in', true);
            });
        } elseif ($membershipOptIn === 'no') {
            $customersQuery->whereHas('customerProfile', function ($query) {
                $query->withTrashed()
                    ->where('membership_opt_in', false);
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Membership Tier Filter
        |--------------------------------------------------------------------------
        */

        if ($request->filled('tier_id')) {
            $tierId = $request->input('tier_id');

            $customersQuery->whereHas('membership', function ($query) use ($tierId) {
                $query->where('membership_tier_id', $tierId);
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Summary Counts
        |--------------------------------------------------------------------------
        */

        $baseQuery = User::role('Customer')
            ->whereHas('customerProfile', function ($query) {
                $query->withTrashed();
            });

        $totalCustomers = (clone $baseQuery)->count();

        $activeCustomers = (clone $baseQuery)
            ->whereHas('customerProfile', function ($query) {
                $query->where('status', true)
                    ->whereNull('deleted_at');
            })
            ->count();

        $inactiveCustomers = (clone $baseQuery)
            ->whereHas('customerProfile', function ($query) {
                $query->withTrashed()
                    ->where(function ($q) {
                        $q->where('status', false)
                            ->orWhereNotNull('deleted_at');
                    });
            })
            ->count();

        $assignedCustomers = (clone $baseQuery)
            ->whereHas('membership')
            ->count();

        $unassignedCustomers = max(
            0,
            $totalCustomers - $assignedCustomers
        );

        /*
        |--------------------------------------------------------------------------
        | Pagination
        |--------------------------------------------------------------------------
        */

        $customers = $customersQuery
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | Membership Tiers
        |--------------------------------------------------------------------------
        */

        $tiers = MembershipTier::active()
            ->ordered()
            ->get(['id', 'name', 'validity_months']);

        return view('admin.memberships.customers.index', compact(
            'customers',
            'tiers',
            'totalCustomers',
            'activeCustomers',
            'inactiveCustomers',
            'assignedCustomers',
            'unassignedCustomers'
        ));
    }

    /**
     * Assign a membership to a customer.
     */
    public function assign(Request $request, User $customer)
    {
        $this->ensureCustomerExists($customer);

        $validated = $request->validate([
            'tier_id' => ['required', 'integer', 'exists:membership_tiers,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $tier = MembershipTier::findOrFail($validated['tier_id']);

        $this->membershipService->assign(
            $customer,
            $tier,
            $request->user(),
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('admin.customer-memberships.index')
            ->with('success', 'Membership assigned successfully.');
    }

    /**
     * Change the customer's membership tier.
     */
    public function changeTier(Request $request, User $customer)
    {
        $this->ensureCustomerExists($customer);

        $validated = $request->validate([
            'tier_id' => ['required', 'integer', 'exists:membership_tiers,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $tier = MembershipTier::findOrFail($validated['tier_id']);

        $this->membershipService->changeTier(
            $customer,
            $tier,
            $request->user(),
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('admin.customer-memberships.index')
            ->with('success', 'Membership tier changed successfully.');
    }

    /**
     * Renew the customer's membership.
     */
    public function renew(Request $request, User $customer)
    {
        $this->ensureCustomerExists($customer);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->membershipService->renew(
            $customer,
            $request->user(),
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('admin.customer-memberships.index')
            ->with('success', 'Membership renewed successfully.');
    }

    /**
     * Suspend the customer's membership.
     */
    public function suspend(Request $request, User $customer)
    {
        $this->ensureCustomerExists($customer);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->membershipService->suspend(
            $customer,
            $request->user(),
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('admin.customer-memberships.index')
            ->with('success', 'Membership suspended successfully.');
    }

    /**
     * Reactivate the customer's membership.
     */
    public function reactivate(Request $request, User $customer)
    {
        $this->ensureCustomerExists($customer);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->membershipService->reactivate(
            $customer,
            $request->user(),
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('admin.customer-memberships.index')
            ->with('success', 'Membership reactivated successfully.');
    }

    /**
     * Cancel the customer's membership.
     */
    public function cancel(Request $request, User $customer)
    {
        $this->ensureCustomerExists($customer);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->membershipService->cancel(
            $customer,
            $request->user(),
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('admin.customer-memberships.index')
            ->with('success', 'Membership cancelled successfully.');
    }

    /**
     * Display membership history for a customer.
     */
    public function history(User $customer)
    {
        $this->ensureCustomerExists($customer);

        $customer->load([
            'customerProfile' => function ($query) {
                $query->withTrashed();
            },
            'membership.membershipTier',
        ]);

        $histories = MembershipHistory::query()
            ->where('user_id', $customer->id)
            ->with([
                'previousTier',
                'newTier',
                'changedBy',
            ])
            ->orderByDesc('changed_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('admin.memberships.customers.history', compact(
            'customer',
            'histories'
        ));
    }

    /**
     * Ensure the requested account is a registered customer.
     *
     * Soft-deleted customer profiles are allowed for viewing history,
     * but membership changes are separately validated by MembershipService.
     */
    private function ensureCustomerExists(User $customer): void
    {
        abort_unless($customer->hasRole('Customer'), 404);

        $profileExists = $customer->customerProfile()
            ->withTrashed()
            ->exists();

        abort_unless($profileExists, 404);
    }
}
