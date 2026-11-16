<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductVariantController extends Controller
{
    /**
     * Display variants for a product.
     */
    public function index(Product $product): View
    {
        $variants = $product->variants()
            ->with('attributeValues.attribute')
            ->paginate(15);

        return view('admin.products.variants.index', compact(
            'product',
            'variants'
        ));
    }

    /**
     * Show the create form.
     */
    public function create(Product $product): View
    {
        $attributes = $this->getActiveAttributes();

        return view('admin.products.variants.create', compact(
            'product',
            'attributes'
        ));
    }

    /**
     * Store a new product variant.
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate($this->validationRules());

        $attributeValueIds = $validated['attribute_value_ids'] ?? [];

        $this->validateAttributeValues($attributeValueIds);

        DB::transaction(function () use (
            $validated,
            $product,
            $attributeValueIds,
            $request,
        ) {
            unset($validated['attribute_value_ids']);

            $validated['status'] = $request->boolean('status');

            $variant = $product->variants()->create($validated);

            $variant->attributeValues()->sync($attributeValueIds);
        });

        return redirect()
            ->route('admin.products.variants.index', $product)
            ->with('success', 'Product variant created successfully.');
    }

    /**
     * Show the edit form.
     */
    public function edit(
        Product $product,
        ProductVariant $variant
    ): View {
        $this->ensureVariantBelongsToProduct($product, $variant);

        $attributes = $this->getActiveAttributes();

        $selectedAttributeValues = $variant->attributeValues()
            ->pluck('attribute_values.id')
            ->toArray();

        return view('admin.products.variants.edit', compact(
            'product',
            'variant',
            'attributes',
            'selectedAttributeValues'
        ));
    }

    /**
     * Update an existing variant.
     */
    public function update(
        Request $request,
        Product $product,
        ProductVariant $variant
    ): RedirectResponse {
        $this->ensureVariantBelongsToProduct($product, $variant);

        $validated = $request->validate(
            $this->validationRules($variant)
        );

        $attributeValueIds = $validated['attribute_value_ids'] ?? [];

        $this->validateAttributeValues($attributeValueIds);

        DB::transaction(function () use (
            $validated,
            $request,
            $variant,
            $attributeValueIds
        ) {
            unset($validated['attribute_value_ids']);

            $validated['status'] = $request->boolean('status');

            $variant->update($validated);

            $variant->attributeValues()->sync($attributeValueIds);
        });

        return redirect()
            ->route('admin.products.variants.index', $product)
            ->with('success', 'Product variant updated successfully.');
    }

    /**
     * Delete a product variant.
     */
    public function destroy(
        Product $product,
        ProductVariant $variant
    ): RedirectResponse {
        $this->ensureVariantBelongsToProduct($product, $variant);

        $variant->delete();

        return redirect()
            ->route('admin.products.variants.index', $product)
            ->with('success', 'Product variant deleted successfully.');
    }

    /**
     * Common validation rules.
     */
    private function validationRules(
        ?ProductVariant $variant = null
    ): array {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'sku' => [
                'required',
                'string',
                'max:255',
                Rule::unique('product_variants', 'sku')
                    ->ignore($variant?->id),
            ],

            'barcode' => [
                'nullable',
                'string',
                'max:255',
            ],

            'price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'compare_at_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'cost_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'weight' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'status' => [
                'nullable',
                'boolean',
            ],

            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'attribute_value_ids' => [
                'nullable',
                'array',
            ],

            'attribute_value_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('attribute_values', 'id')
                    ->where('status', true),
            ],
        ];
    }

    /**
     * Get active attributes with active values.
     */
    /**
     * Get active variant-compatible attributes with active values.
     */
    private function getActiveAttributes()
    {
        $variantTypes = collect(config('attributes.types', []))
            ->filter(fn($type) => $type['variant_compatible'] ?? false)
            ->keys()
            ->all();

        return Attribute::query()
            ->where('status', true)
            ->whereIn('type', $variantTypes)
            ->with([
                'values' => function ($query) {
                    $query->where('status', true)
                        ->orderBy('sort_order')
                        ->orderBy('id');
                },
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Validate selected attribute values.
     */
    private function validateAttributeValues(array $ids): void
    {
        if (empty($ids)) {
            return;
        }

        $variantTypes = collect(config('attributes.types', []))
            ->filter(fn($type) => $type['variant_compatible'] ?? false)
            ->keys()
            ->all();

        $values = AttributeValue::query()
            ->whereIn('id', $ids)
            ->where('status', true)
            ->whereHas('attribute', function ($query) use ($variantTypes) {
                $query->where('status', true)
                    ->whereIn('type', $variantTypes);
            })
            ->with('attribute')
            ->get();
            
        if ($values->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'attribute_value_ids' =>
                'One or more selected attribute values are invalid or inactive.',
            ]);
        }

        if ($values->pluck('attribute_id')->unique()->count() !== $values->count()) {
            throw ValidationException::withMessages([
                'attribute_value_ids' =>
                'You can select only one value from each attribute.',
            ]);
        }
    }

    /**
     * Ensure the variant belongs to the requested product.
     */
    private function ensureVariantBelongsToProduct(
        Product $product,
        ProductVariant $variant
    ): void {
        abort_unless(
            (int) $variant->product_id === (int) $product->id,
            404
        );
    }
}
