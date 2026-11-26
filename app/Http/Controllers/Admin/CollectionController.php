<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CollectionController extends Controller
{
    /**
     * Display all collections.
     */
    public function index(): View
    {
        $collections = Collection::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10);

        return view('admin.collections.index', compact('collections'));
    }

    /**
     * Show the collection creation form.
     */
    public function create(): View
    {
        $products = $this->availableProducts();

        return view('admin.collections.create', compact('products'));
    }

    /**
     * Store a new collection.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCollection($request);

        $storedPaths = [];

        try {
            $this->storeUploads($request, $validated, $storedPaths);

            $validated['slug'] = $this->uniqueSlug(
                $validated['slug'] ?? $validated['name']
            );

            DB::transaction(function () use ($validated): void {
                $collection = Collection::create(
                    $this->collectionData($validated)
                );

                $collection->products()->sync(
                    $this->productSyncData($validated)
                );
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedPaths);

            report($exception);

            throw $exception;
        }

        return redirect()
            ->route('admin.collections.index')
            ->with('success', 'Collection created successfully.');
    }

    /**
     * Show the collection editing form.
     */
    public function edit(Collection $collection): View
    {
        $products = $this->availableProducts();

        $selectedProducts = $collection->products()
            ->orderByPivot('sort_order')
            ->get(['products.id', 'products.name', 'products.sku']);

        return view('admin.collections.edit', compact(
            'collection',
            'products',
            'selectedProducts'
        ));
    }

    /**
     * Update an existing collection.
     */
    public function update(
        Request $request,
        Collection $collection
    ): RedirectResponse {
        $validated = $this->validateCollection(
            $request,
            $collection
        );

        $storedPaths = [];
        $pathsToDelete = [];

        try {
            if ($request->hasFile('image')) {
                $pathsToDelete[] = $collection->image;
            }

            if ($request->hasFile('banner')) {
                $pathsToDelete[] = $collection->banner;
            }

            $this->storeUploads($request, $validated, $storedPaths);

            $validated['slug'] = $this->uniqueSlug(
                $validated['slug'] ?? $validated['name'],
                $collection->id
            );

            DB::transaction(function () use (
                $collection,
                $validated
            ): void {
                $collection->update(
                    $this->collectionData($validated)
                );

                $collection->products()->sync(
                    $this->productSyncData($validated)
                );
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedPaths);

            report($exception);

            throw $exception;
        }

        $this->cleanupStoredFiles($pathsToDelete);

        return redirect()
            ->route('admin.collections.index')
            ->with('success', 'Collection updated successfully.');
    }

    /**
     * Soft delete a collection.
     */
    public function destroy(Collection $collection): RedirectResponse
    {
        if ($collection->products()->exists()) {
            return back()->withErrors([
                'collection' => 'Please remove all assigned products before deleting this collection.',
            ]);
        }

        $collection->delete();

        return redirect()
            ->route('admin.collections.index')
            ->with('success', 'Collection moved to trash successfully.');
    }

    /**
     * Return available products for assignment.
     */
    private function availableProducts()
    {
        return Product::query()
            ->orderBy('name')
            ->get(['id', 'name', 'sku']);
    }

    /**
     * Validate collection fields and product assignments.
     */
    private function validateCollection(
        Request $request,
        ?Collection $collection = null
    ): array {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('collections', 'slug')
                    ->ignore($collection?->id),
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'banner' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],

            'meta_title' => [
                'nullable',
                'string',
                'max:255',
            ],

            'meta_description' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'sort_order' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],

            'status' => [
                'required',
                'boolean',
            ],

            'starts_at' => [
                'nullable',
                'date',
            ],

            'ends_at' => [
                'nullable',
                'date',
                'after_or_equal:starts_at',
            ],

            'product_ids' => [
                'nullable',
                'array',
            ],

            'product_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')
                    ->whereNull('deleted_at'),
            ],

            'product_sort_orders' => [
                'nullable',
                'array',
            ],

            'product_sort_orders.*' => [
                'nullable',
                'integer',
                'min:0',
                'max:4294967295',
            ],
        ]);
    }

    /**
     * Prepare collection fields for mass assignment.
     */
    private function collectionData(array $validated): array
    {
        unset(
            $validated['product_ids'],
            $validated['product_sort_orders']
        );

        return $validated;
    }

    /**
     * Build product assignment data with pivot sort order.
     */
    private function productSyncData(array $validated): array
    {
        $syncData = [];

        foreach ($validated['product_ids'] ?? [] as $index => $productId) {
            $syncData[$productId] = [
                'sort_order' => $validated['product_sort_orders'][$productId]
                    ?? $index,
            ];
        }

        return $syncData;
    }

    /**
     * Store uploaded collection images.
     */
    private function storeUploads(
        Request $request,
        array &$validated,
        array &$storedPaths
    ): void {
        foreach (['image', 'banner'] as $field) {
            if (!$request->hasFile($field)) {
                continue;
            }

            $path = $request->file($field)->store(
                'collections',
                'public'
            );

            if ($path === false) {
                throw new RuntimeException(
                    "Unable to upload collection {$field}."
                );
            }

            $storedPaths[] = $path;
            $validated[$field] = $path;
        }
    }

    /**
     * Generate a unique slug including soft-deleted collections.
     */
    private function uniqueSlug(
        string $value,
        ?int $ignoreId = null
    ): string {
        $baseSlug = Str::slug($value);

        if ($baseSlug === '') {
            $baseSlug = 'collection';
        }

        $slug = $baseSlug;
        $counter = 2;

        while (
            Collection::withTrashed()
                ->where('slug', $slug)
                ->when(
                    $ignoreId,
                    fn($query) => $query->where('id', '!=', $ignoreId)
                )
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Delete uploaded files safely.
     */
    private function cleanupStoredFiles(array $paths): void
    {
        $paths = array_filter(array_unique($paths));

        if (!empty($paths)) {
            Storage::disk('public')->delete($paths);
        }
    }
}