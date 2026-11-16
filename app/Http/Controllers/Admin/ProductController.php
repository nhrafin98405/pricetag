<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\ProductVariant;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ProductController extends Controller
{
    /**
     * Display products with search and filters.
     */
    public function index(Request $request): View
    {
        $query = Product::query()
            ->with(['categories:id,name', 'collections:id,name'])
            ->withCount(['variants', 'media']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if (in_array((string) $request->input('status'), ['0', '1'], true)) {
            $query->where('status', (int) $request->input('status'));
        }

        if (in_array(
            $request->input('product_type'),
            ['simple', 'variable'],
            true
        )) {
            $query->where('product_type', $request->input('product_type'));
        }

        $products = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    /**
     * Show the product creation form.
     */
    public function create(): View
    {
        return view('admin.products.create', $this->formData());
    }

    /**
     * Store a new product and its media.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $storedPaths = [];

        try {
            DB::transaction(function () use (
                $request,
                $validated,
                &$storedPaths
            ): void {
                $product = Product::create(
                    $this->productData($validated)
                );

                $product->categories()->sync(
                    $validated['category_ids'] ?? []
                );

                $product->collections()->sync(
                    $validated['collection_ids'] ?? []
                );

                $this->storeProductMedia(
                    $request,
                    $product,
                    $storedPaths
                );
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedPaths);

            report($exception);

            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            return back()
                ->withInput()
                ->with(
                    'error',
                    'The product could not be saved. Please check the submitted information and try again.'
                );
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product created successfully.');
    }

    /**
     * Show the product edit form.
     */
    public function edit(Product $product): View
    {
        $product->load([
            'categories:id',
            'collections:id',
            'media',
        ]);

        return view(
            'admin.products.edit',
            array_merge($this->formData(), compact('product'))
        );
    }

    /**
     * Update a product and manage its media.
     */
    public function update(
        Request $request,
        Product $product
    ): RedirectResponse {
        $validated = $this->validateProduct($request, $product);
        $storedPaths = [];
        $pathsToDelete = [];

        try {
            DB::transaction(function () use (
                $request,
                $validated,
                $product,
                &$storedPaths,
                &$pathsToDelete
            ): void {
                $product->update(
                    $this->productData($validated, $product)
                );

                $product->categories()->sync(
                    $validated['category_ids'] ?? []
                );

                $product->collections()->sync(
                    $validated['collection_ids'] ?? []
                );

                $this->deleteRequestedMedia(
                    $request,
                    $product,
                    $pathsToDelete
                );

                $this->storeProductMedia(
                    $request,
                    $product,
                    $storedPaths
                );

                $this->ensurePrimaryImage($product);
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedPaths);

            report($exception);

            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            return back()
                ->withInput()
                ->with(
                    'error',
                    'The product could not be updated. Please check the submitted information and try again.'
                );
        }

        // Delete old files only after the database transaction succeeds.
        $this->cleanupStoredFiles($pathsToDelete);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    /**
     * Soft-delete a product.
     *
     * Media files are retained to support a future restore workflow.
     */
    public function destroy(Product $product): RedirectResponse
    {
        try {
            $product->delete();
        } catch (QueryException $exception) {
            report($exception);

            return redirect()
                ->route('admin.products.index')
                ->with(
                    'error',
                    'The product could not be deleted because it is referenced by other records.'
                );
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product moved to trash successfully.');
    }

    /**
     * Data required by create and edit forms.
     */
    private function formData(): array
    {
        return [
            'categories' => Category::query()
                ->where('status', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name']),

            'collections' => Collection::query()
                ->where('status', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }

    /**
     * Validate product fields, relationships and media uploads.
     */
    private function validateProduct(
        Request $request,
        ?Product $product = null
    ): array {
        $uniqueSku = function (
            string $attribute,
            mixed $value,
            \Closure $fail
        ) use ($product): void {
            if ($value === null || trim((string) $value) === '') {
                return;
            }

            $sku = trim((string) $value);

            $productQuery = Product::withTrashed()
                ->where('sku', $sku);

            if ($product) {
                $productQuery->where('id', '!=', $product->id);
            }

            $variantExists = ProductVariant::query()
                ->where('sku', $sku)
                ->exists();

            if ($productQuery->exists() || $variantExists) {
                $fail(
                    'This SKU is already used by a product or product variant.'
                );
            }
        };

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'slug')
                    ->ignore($product?->id),
            ],

            'sku' => ['nullable', 'string', 'max:255', $uniqueSku],
            'barcode' => ['nullable', 'string', 'max:255'],

            'product_type' => [
                'required',
                Rule::in(['simple', 'variable']),
            ],

            'brand' => ['nullable', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string'],

            'price' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'compare_at_price' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'cost_price' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'tax_class' => ['nullable', 'string', 'max:255'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],

            'track_inventory' => ['required', 'boolean'],
            'allow_backorder' => ['required', 'boolean'],

            'min_order_quantity' => ['required', 'integer', 'min:1'],

            'max_order_quantity' => [
                'nullable',
                'integer',
                'min:1',
                'gte:min_order_quantity',
            ],

            'requires_shipping' => ['required', 'boolean'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:9999999.999'],
            'length' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'width' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'height' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],

            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'meta_keywords' => ['nullable', 'string', 'max:1000'],

            'featured' => ['required', 'boolean'],
            'status' => ['required', 'boolean'],

            'sort_order' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],

            'published_at' => ['nullable', 'date'],

            'category_ids' => ['nullable', 'array'],

            'category_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('categories', 'id')
                    ->where('status', 1)
                    ->whereNull('deleted_at'),
            ],

            'collection_ids' => ['nullable', 'array'],

            'collection_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('collections', 'id')
                    ->where('status', 1)
                    ->whereNull('deleted_at'),
            ],

            // Product images: maximum 20 images, 5 MB each.
            'media_images' => ['nullable', 'array', 'max:20'],

            'media_images.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            // Index of the newly uploaded image to make primary.
            'primary_image' => [
                'nullable',
                'integer',
                'min:0',
            ],

            // Uploaded product video: maximum 50 MB.
            'media_video' => [
                'nullable',
                'file',
                'mimes:mp4,webm,mov',
                'max:51200',
            ],

            // Optional external video URL.
            'external_video_url' => [
                'nullable',
                'url',
                'max:2048',
            ],

            // Existing media IDs to remove while editing.
            'delete_media_ids' => ['nullable', 'array'],

            'delete_media_ids.*' => [
                'required',
                'integer',
                'distinct',
            ],
        ]);

        $validated['name'] = trim($validated['name']);

        foreach (['sku', 'barcode', 'slug'] as $field) {
            if (isset($validated[$field])) {
                $validated[$field] = trim($validated[$field]);
            }
        }

        // Verify the primary-image index belongs to an uploaded image.
        $files = $request->file('media_images', []);

        if (
            $request->filled('primary_image')
            && !array_key_exists(
                (int) $request->input('primary_image'),
                $files
            )
        ) {
            throw ValidationException::withMessages([
                'primary_image' => 'The selected primary image is invalid.',
            ]);
        }

        // Ensure every requested media ID belongs to this product.
        if ($product) {
            $requestedIds = $validated['delete_media_ids'] ?? [];

            if ($requestedIds !== []) {
                $ownedCount = $product->media()
                    ->whereIn('id', $requestedIds)
                    ->count();

                if ($ownedCount !== count(array_unique($requestedIds))) {
                    throw ValidationException::withMessages([
                        'delete_media_ids' => 'One or more selected media files do not belong to this product.',
                    ]);
                }
            }
        } elseif (!empty($validated['delete_media_ids'])) {
            throw ValidationException::withMessages([
                'delete_media_ids' => 'Media cannot be deleted while creating a product.',
            ]);
        }

        return $validated;
    }

    /**
     * Map validated input to the products table.
     */
    private function productData(
        array $validated,
        ?Product $product = null
    ): array {
        $name = trim($validated['name']);

        if (filled($validated['slug'] ?? null)) {
            $requestedSlug = Str::slug($validated['slug']);
        } elseif ($product) {
            $requestedSlug = $product->slug;
        } else {
            $requestedSlug = Str::slug($name);
        }

        return [
            'name' => $name,
            'slug' => $this->uniqueSlug($requestedSlug, $product),

            'sku' => filled($validated['sku'] ?? null)
                ? $validated['sku']
                : null,

            'barcode' => filled($validated['barcode'] ?? null)
                ? $validated['barcode']
                : null,

            'product_type' => $validated['product_type'],
            'brand' => $validated['brand'] ?? null,
            'short_description' => $validated['short_description'] ?? null,
            'description' => $validated['description'] ?? null,

            'price' => $validated['price'],
            'compare_at_price' => $validated['compare_at_price'] ?? null,
            'cost_price' => $validated['cost_price'] ?? null,

            'tax_class' => $validated['tax_class'] ?? null,
            'tax_rate' => $validated['tax_rate'] ?? 0,

            'track_inventory' => $validated['track_inventory'],
            'allow_backorder' => $validated['allow_backorder'],

            'min_order_quantity' => $validated['min_order_quantity'],
            'max_order_quantity' => $validated['max_order_quantity'] ?? null,

            'requires_shipping' => $validated['requires_shipping'],
            'weight' => $validated['weight'] ?? null,
            'length' => $validated['length'] ?? null,
            'width' => $validated['width'] ?? null,
            'height' => $validated['height'] ?? null,

            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'meta_keywords' => $validated['meta_keywords'] ?? null,

            'featured' => $validated['featured'],
            'status' => $validated['status'],
            'sort_order' => $validated['sort_order'],
            'published_at' => $validated['published_at'] ?? null,
        ];
    }

    /**
     * Save uploaded images, an optional external video URL,
     * and an optional uploaded video file.
     *
     * The caller supplies $storedPaths so newly created files can
     * be removed if the surrounding database transaction fails.
     */
    private function storeProductMedia(
        Request $request,
        Product $product,
        array &$storedPaths
    ): void {
        $files = $request->file('media_images', []);
        $primaryIndex = $request->input('primary_image');

        foreach ($files as $index => $file) {
            $path = $file->store(
                'products/' . $product->id,
                'public'
            );

            if (!$path) {
                throw new \RuntimeException(
                    'Unable to store product image.'
                );
            }

            $storedPaths[] = $path;

            $isPrimary = $primaryIndex !== null
                ? (int) $primaryIndex === (int) $index
                : (
                    !$product->media()
                        ->where('type', 'image')
                        ->where('is_primary', true)
                        ->exists()
                    && $index === array_key_first($files)
                );

            if ($isPrimary) {
                $product->media()
                    ->where('type', 'image')
                    ->update(['is_primary' => false]);
            }

            ProductMedia::create([
                'product_id' => $product->id,
                'type' => 'image',
                'source_type' => 'upload',
                'disk' => 'public',
                'file_path' => $path,
                'external_url' => null,
                'thumbnail' => null,
                'title' => $product->name,
                'alt_text' => $product->name,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'duration' => null,
                'sort_order' => $product->media()->count(),
                'is_primary' => $isPrimary,
                'status' => true,
            ]);
        }

        // Save external video URL, if provided.
        $videoUrl = $request->input('external_video_url');

        if (filled($videoUrl)) {
            ProductMedia::create([
                'product_id' => $product->id,
                'type' => 'video',
                'source_type' => 'external',
                'disk' => 'public',
                'file_path' => null,
                'external_url' => $videoUrl,
                'thumbnail' => null,
                'title' => $product->name . ' video',
                'alt_text' => null,
                'mime_type' => null,
                'file_size' => null,
                'duration' => null,
                'sort_order' => $product->media()->count(),
                'is_primary' => false,
                'status' => true,
            ]);
        }

        // Save an uploaded video file, if provided.
        if ($request->hasFile('media_video')) {
            $video = $request->file('media_video');

            $path = $video->store(
                'products/' . $product->id . '/videos',
                'public'
            );

            if (!$path) {
                throw new \RuntimeException(
                    'Unable to store product video.'
                );
            }

            // Rollback cleanup if the database transaction fails.
            $storedPaths[] = $path;

            ProductMedia::create([
                'product_id' => $product->id,
                'type' => 'video',
                'source_type' => 'upload',
                'disk' => 'public',
                'file_path' => $path,
                'external_url' => null,
                'thumbnail' => null,
                'title' => $product->name . ' video',
                'alt_text' => null,
                'mime_type' => $video->getMimeType(),
                'file_size' => $video->getSize(),
                'duration' => null,
                'sort_order' => $product->media()->count(),
                'is_primary' => false,
                'status' => true,
            ]);
        }
    }

    /**
     * Remove selected media records and queue their files for cleanup.
     */
    private function deleteRequestedMedia(
        Request $request,
        Product $product,
        array &$pathsToDelete
    ): void {
        $ids = $request->input('delete_media_ids', []);

        if (!is_array($ids) || $ids === []) {
            return;
        }

        $mediaItems = $product->media()
            ->whereIn('id', $ids)
            ->get();

        foreach ($mediaItems as $media) {
            if ($media->file_path) {
                $pathsToDelete[] = [
                    'disk' => $media->disk ?: 'public',
                    'path' => $media->file_path,
                ];
            }

            $media->delete();
        }
    }

    /**
     * Ensure that a product with images has exactly one primary image.
     */
    private function ensurePrimaryImage(Product $product): void
    {
        $images = $product->media()
            ->where('type', 'image')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($images->isEmpty()) {
            return;
        }

        $primaryImages = $images->where('is_primary', true);

        if ($primaryImages->count() === 1) {
            return;
        }

        $chosen = $primaryImages->first() ?? $images->first();

        $product->media()
            ->where('type', 'image')
            ->update(['is_primary' => false]);

        $chosen->update(['is_primary' => true]);
    }

    /**
     * Remove files created during a failed transaction, or files whose
     * database records were successfully deleted.
     */
    private function cleanupStoredFiles(array $files): void
    {
        foreach ($files as $file) {
            try {
                if (is_string($file)) {
                    Storage::disk('public')->delete($file);
                    continue;
                }

                if (
                    is_array($file)
                    && isset($file['path'])
                    && isset($file['disk'])
                ) {
                    Storage::disk($file['disk'])->delete($file['path']);
                }
            } catch (Throwable $exception) {
                Log::warning('Product media file cleanup failed.', [
                    'file' => $file,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }
    }

    /**
     * Generate a unique slug, including against soft-deleted products.
     */
    private function uniqueSlug(
        string $slug,
        ?Product $product = null
    ): string {
        $baseSlug = Str::slug($slug);

        if ($baseSlug === '') {
            $baseSlug = 'product';
        }

        $candidate = $baseSlug;
        $counter = 2;

        while (
            Product::withTrashed()
                ->where('slug', $candidate)
                ->when(
                    $product,
                    fn ($query) => $query->where('id', '!=', $product->id)
                )
                ->exists()
        ) {
            $candidate = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $candidate;
    }
}