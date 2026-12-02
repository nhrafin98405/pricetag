<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        // Dynamic tab counts (independent of search and status filters).
        $allRulesCount = Coupon::count();

        $couponCount = Coupon::where(
            'application_type',
            Coupon::APPLICATION_COUPON
        )->count();

        $automaticCount = Coupon::where(
            'application_type',
            Coupon::APPLICATION_AUTOMATIC
        )->count();

        $coupons = Coupon::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->input('search'));

                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when(
                $request->filled('application_type'),
                fn($query) => $query->where(
                    'application_type',
                    $request->input('application_type')
                )
            )
            ->when(
                $request->filled('status'),
                fn($query) => $query->where(
                    'status',
                    $request->input('status')
                )
            )
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.coupons.index', compact(
            'coupons',
            'allRulesCount',
            'couponCount',
            'automaticCount'
        ));
    }

    public function create(Request $request): View
    {
        $applicationType = $request->query('application_type', 'coupon');

        if (! in_array($applicationType, ['coupon', 'automatic'], true)) {
            $applicationType = 'coupon';
        }

        return view('admin.coupons.create', [
            'coupon' => new Coupon(),
            'applicationType' => $applicationType,
            'products' => Product::orderBy('name')->get(['id', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'collections' => Collection::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        $data['created_by'] = auth()->id();

        Coupon::create($data);

        $ruleType = $data['application_type'] === Coupon::APPLICATION_AUTOMATIC
            ? 'Automatic Discount'
            : 'Coupon';

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', "{$ruleType} created successfully.");
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.edit', [
            'coupon' => $coupon,
            'products' => Product::orderBy('name')->get(['id', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'collections' => Collection::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $data = $this->validatedData($request, $coupon);

        $coupon->update($data);

        $ruleType = $data['application_type'] === Coupon::APPLICATION_AUTOMATIC
            ? 'Automatic Discount'
            : 'Coupon';

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', "{$ruleType} updated successfully.");
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        if ($coupon->usages()->exists()) {
            return redirect()
                ->route('admin.coupons.index')
                ->with(
                    'error',
                    'This coupon has usage history. Disable it instead of deleting it.'
                );
        }

        $coupon->delete();

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'Coupon deleted successfully.');
    }

    private function validatedData(
        Request $request,
        ?Coupon $coupon = null
    ): array {
        $applicationType = $request->input('application_type');

        $request->merge([
            'code' => $applicationType === Coupon::APPLICATION_AUTOMATIC
                ? null
                : strtoupper(trim((string) $request->input('code'))),

            'target_ids' => $request->input('discount_scope') === Coupon::SCOPE_ORDER
                ? null
                : $request->input('target_ids'),

            'is_first_order_only' => $request->boolean('is_first_order_only'),
            'is_free_shipping' => $request->boolean('is_free_shipping'),
            'individual_use' => $request->boolean('individual_use'),
            'is_stackable' => $request->boolean('is_stackable'),
            'exclude_sale_items' => $request->boolean('exclude_sale_items'),
            'status' => $request->boolean('status'),
        ]);

        $scope = $request->input('discount_scope');

        $targetTable = match ($scope) {
            Coupon::SCOPE_PRODUCT => 'products',
            Coupon::SCOPE_CATEGORY => 'categories',
            Coupon::SCOPE_COLLECTION => 'collections',
            default => null,
        };

        $rules = [
            'name' => ['required', 'string', 'max:255'],

            'application_type' => [
                'required',
                Rule::in([
                    Coupon::APPLICATION_COUPON,
                    Coupon::APPLICATION_AUTOMATIC,
                ]),
            ],

            'code' => [
                Rule::requiredIf(
                    $applicationType === Coupon::APPLICATION_COUPON
                ),
                'nullable',
                'string',
                'max:100',
                Rule::unique('coupons', 'code')->ignore($coupon?->id),
            ],

            'description' => ['nullable', 'string'],

            'discount_scope' => [
                'required',
                Rule::in([
                    Coupon::SCOPE_ORDER,
                    Coupon::SCOPE_PRODUCT,
                    Coupon::SCOPE_CATEGORY,
                    Coupon::SCOPE_COLLECTION,
                ]),
            ],

            'target_ids' => [
                Rule::requiredIf(
                    in_array($scope, [
                        Coupon::SCOPE_PRODUCT,
                        Coupon::SCOPE_CATEGORY,
                        Coupon::SCOPE_COLLECTION,
                    ], true)
                ),
                'nullable',
                'array',
                'min:1',
            ],

            'target_ids.*' => [
                'integer',
                'distinct',
                $targetTable ? Rule::exists($targetTable, 'id') : 'nullable',
            ],

            'discount_type' => [
                Rule::requiredIf(
                    ! $request->boolean('is_free_shipping')
                ),
                'nullable',
                Rule::in(['percentage', 'fixed']),
            ],

            'discount_value' => [
                'required',
                'numeric',
                'min:0',
                Rule::when(
                    $request->input('discount_type') === 'percentage',
                    ['max:100']
                ),
            ],

            'maximum_discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'minimum_order_amount' => [
                'required',
                'numeric',
                'min:0',
            ],

            'minimum_quantity' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'usage_limit' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'usage_limit_per_customer' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'is_first_order_only' => ['boolean'],
            'is_free_shipping' => ['boolean'],
            'individual_use' => ['boolean'],
            'is_stackable' => ['boolean'],
            'exclude_sale_items' => ['boolean'],

            'priority' => [
                'required',
                'integer',
                'min:0',
            ],

            'starts_at' => [
                'nullable',
                'date',
            ],

            'expires_at' => [
                'nullable',
                'date',
                'after_or_equal:starts_at',
            ],

            'status' => ['boolean'],

            'sort_order' => [
                'required',
                'integer',
                'min:0',
            ],
        ];

        return $request->validate($rules);
    }
}
