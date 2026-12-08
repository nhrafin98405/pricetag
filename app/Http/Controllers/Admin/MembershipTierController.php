<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MembershipTier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MembershipTierController extends Controller
{
    public function index(Request $request): View
    {
        $allTiersCount = MembershipTier::count();

        $activeTiersCount = MembershipTier::where('status', true)->count();

        $inactiveTiersCount = MembershipTier::where('status', false)->count();

        $tiers = MembershipTier::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->input('search'));

                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when(
                $request->filled('status'),
                fn($query) => $query->where(
                    'status',
                    $request->input('status')
                )
            )
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.memberships.tiers.index', compact(
            'tiers',
            'allTiersCount',
            'activeTiersCount',
            'inactiveTiersCount'
        ));
    }

    public function create(): View
    {
        return view('admin.memberships.tiers.create', [
            'tier' => new MembershipTier(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        MembershipTier::create($data);

        return redirect()
            ->route('admin.membership-tiers.index')
            ->with('success', 'Membership tier created successfully.');
    }

    public function edit(MembershipTier $membershipTier): View
    {
        return view('admin.memberships.tiers.edit', [
            'tier' => $membershipTier,
        ]);
    }

    public function update(
        Request $request,
        MembershipTier $membershipTier
    ): RedirectResponse {
        $data = $this->validatedData($request, $membershipTier);

        $membershipTier->update($data);

        return redirect()
            ->route('admin.membership-tiers.index')
            ->with('success', 'Membership tier updated successfully.');
    }

    public function destroy(
        MembershipTier $membershipTier
    ): RedirectResponse {
        $hasCustomerMemberships = $membershipTier
            ->customerMemberships()
            ->exists();

        $hasHistory = $membershipTier
            ->previousMembershipHistories()
            ->exists()
            || $membershipTier->newMembershipHistories()->exists();

        if ($hasCustomerMemberships || $hasHistory) {
            return redirect()
                ->route('admin.membership-tiers.index')
                ->with(
                    'error',
                    'This membership tier has customer assignments or history. Deactivate it instead of deleting it.'
                );
        }

        $membershipTier->delete();

        return redirect()
            ->route('admin.membership-tiers.index')
            ->with('success', 'Membership tier deleted successfully.');
    }

    private function validatedData(
        Request $request,
        ?MembershipTier $tier = null
    ): array {
        $name = trim((string) $request->input('name'));

        $slug = Str::slug(
            trim((string) $request->input('slug')) ?: $name
        );

        $request->merge([
            'slug' => $slug,
            'status' => $request->boolean('status'),
            'benefits' => collect($request->input('benefits', []))
                ->map(fn($benefit) => trim((string) $benefit))
                ->filter()
                ->values()
                ->all(),
        ]);

        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('membership_tiers', 'slug')
                    ->ignore($tier?->id),
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'benefits' => [
                'nullable',
                'array',
            ],

            'benefits.*' => [
                'nullable',
                'string',
                'max:255',
            ],

            'discount_type' => [
                'nullable',
                Rule::in([
                    MembershipTier::DISCOUNT_PERCENTAGE,
                    MembershipTier::DISCOUNT_FIXED,
                ]),
            ],

            'discount_value' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::when(
                    $request->input('discount_type') === MembershipTier::DISCOUNT_PERCENTAGE,
                    ['max:100']
                ),
            ],

            'maximum_discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'validity_months' => [
                'nullable',
                'integer',
                'min:1',
                'max:1200',
            ],

            'upgrade_method' => [
                'required',
                Rule::in([
                    MembershipTier::UPGRADE_MANUAL,
                    MembershipTier::UPGRADE_AUTOMATIC,
                    MembershipTier::UPGRADE_BOTH,
                ]),
            ],

            'minimum_purchase_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'minimum_completed_orders' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'criteria_match' => [
                'required',
                Rule::in([
                    MembershipTier::CRITERIA_ANY,
                    MembershipTier::CRITERIA_ALL,
                ]),
            ],

            'status' => [
                'boolean',
            ],

            'sort_order' => [
                'required',
                'integer',
                'min:0',
            ],
        ]);

        $validator->after(function ($validator) use ($request) {
            $upgradeMethod = $request->input('upgrade_method');

            $requiresAutomaticCriteria = in_array(
                $upgradeMethod,
                [
                    MembershipTier::UPGRADE_AUTOMATIC,
                    MembershipTier::UPGRADE_BOTH,
                ],
                true
            );

            $purchaseAmount = $request->input('minimum_purchase_amount');
            $completedOrders = $request->input('minimum_completed_orders');

            if (
                $requiresAutomaticCriteria
                && $purchaseAmount === null
                && $completedOrders === null
            ) {
                $validator->errors()->add(
                    'minimum_purchase_amount',
                    'At least one automatic upgrade criterion is required for Automatic or Both upgrade methods.'
                );
            }

            if (
                $request->filled('discount_type')
                && ! $request->filled('discount_value')
            ) {
                $validator->errors()->add(
                    'discount_value',
                    'Discount value is required when a discount type is selected.'
                );
            }

            if (
                ! $request->filled('discount_type')
                && $request->filled('discount_value')
                && (float) $request->input('discount_value') > 0
            ) {
                $validator->errors()->add(
                    'discount_type',
                    'Select a discount type or leave the discount value empty.'
                );
            }
        });

        return $validator->validate();
    }
}
