<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerMembership;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerMembershipController extends Controller
{
    /**
     * Display customer membership list.
     */
    public function index(Request $request)
    {
        $customersQuery = User::role('Customer')
            ->whereHas('customerProfile')
            ->with([
                'customerProfile',
                'membership.membershipTier',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        if ($request->filled('search')) {
            $search = trim($request->search);

            $customersQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('customerProfile', function ($profileQuery) use ($search) {
                        $profileQuery->where('customer_code', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Customer Account Status Filter
        |--------------------------------------------------------------------------
        */

        if ($request->filled('customer_status')) {
            $status = $request->customer_status;

            if ($status === 'active') {
                $customersQuery->whereHas('customerProfile', function ($query) {
                    $query->where('status', true);
                });
            } elseif ($status === 'inactive') {
                $customersQuery->whereHas('customerProfile', function ($query) {
                    $query->where('status', false);
                });
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Membership Status Filter
        |--------------------------------------------------------------------------
        */

        if ($request->filled('membership_status')) {
            $membershipStatus = $request->membership_status;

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
        }

        /*
        |--------------------------------------------------------------------------
        | Membership Tier Filter
        |--------------------------------------------------------------------------
        */

        if ($request->filled('tier_id')) {
            $tierId = $request->tier_id;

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
            ->whereHas('customerProfile');

        $totalCustomers = (clone $baseQuery)->count();

        $activeCustomers = (clone $baseQuery)
            ->whereHas('customerProfile', function ($query) {
                $query->where('status', true);
            })
            ->count();

        $inactiveCustomers = (clone $baseQuery)
            ->whereHas('customerProfile', function ($query) {
                $query->where('status', false);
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

        $tiers = \App\Models\MembershipTier::active()
            ->ordered()
            ->get(['id', 'name']);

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
}
