<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Collection as ProductCollection;
use App\Models\HomepageSection;
use App\Models\HomepageSectionItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HomepageSectionItemController extends Controller
{
    /**
     * Display homepage section items.
     */
    public function index(): View
    {
        $items = HomepageSectionItem::query()
            ->with('section')
            ->orderBy('homepage_section_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $this->attachTargets($items->getCollection());

        return view('admin.homepage-section-items.index', [
            'items' => $items,
        ]);
    }

    /**
     * Show the create form.
     */
    public function create(): View
    {
        return view('admin.homepage-section-items.create', [
            'sections' => $this->sectionOptions(),
            'targets' => $this->targetOptions(),
            'item' => new HomepageSectionItem(),
        ]);
    }

    /**
     * Store a homepage section item.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateItem($request);

        $settingsJson = $validated['settings_json'] ?? null;

        unset($validated['settings_json']);

        $validated['settings'] = filled($settingsJson)
            ? json_decode($settingsJson, true, 512, JSON_THROW_ON_ERROR)
            : null;

        $validated['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($validated): void {
            HomepageSectionItem::create($validated);
        });

        return redirect()
            ->route('admin.homepage-section-items.index')
            ->with('success', 'Homepage section item created successfully.');
    }

    /**
     * Show the edit form.
     */
    public function edit(
        HomepageSectionItem $homepageSectionItem
    ): View {
        return view('admin.homepage-section-items.edit', [
            'item' => $homepageSectionItem,
            'sections' => $this->sectionOptions(),
            'targets' => $this->targetOptions(),
        ]);
    }

    /**
     * Update a homepage section item.
     */
    public function update(
        Request $request,
        HomepageSectionItem $homepageSectionItem
    ): RedirectResponse {
        $validated = $this->validateItem(
            $request,
            $homepageSectionItem
        );

        $settingsJson = $validated['settings_json'] ?? null;

        unset($validated['settings_json']);

        $validated['settings'] = filled($settingsJson)
            ? json_decode($settingsJson, true, 512, JSON_THROW_ON_ERROR)
            : null;

        $validated['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use (
            $homepageSectionItem,
            $validated
        ): void {
            $homepageSectionItem->update($validated);
        });

        return redirect()
            ->route('admin.homepage-section-items.index')
            ->with('success', 'Homepage section item updated successfully.');
    }

    /**
     * Delete a homepage section item.
     */
    public function destroy(
        HomepageSectionItem $homepageSectionItem
    ): RedirectResponse {
        $homepageSectionItem->delete();

        return redirect()
            ->route('admin.homepage-section-items.index')
            ->with('success', 'Homepage section item deleted successfully.');
    }

    /**
     * Validate item fields and prevent duplicate targets in a section.
     */
    private function validateItem(
        Request $request,
        ?HomepageSectionItem $item = null
    ): array {
        $type = $request->input('item_type');

        $targetTable = match ($type) {
            'product' => 'products',
            'category' => 'categories',
            'collection' => 'collections',
            default => 'products',
        };

        $uniqueRule = Rule::unique(
            'homepage_section_items',
            'item_id'
        )->where(
            fn ($query) => $query
                ->where(
                    'homepage_section_id',
                    $request->input('homepage_section_id')
                )
                ->where('item_type', $type)
        );

        if ($item !== null) {
            $uniqueRule->ignore($item->id);
        }

        return $request->validate([
            'homepage_section_id' => [
                'required',
                'integer',
                Rule::exists('homepage_sections', 'id')
                    ->whereNull('deleted_at'),
            ],

            'item_type' => [
                'required',
                'string',
                Rule::in(['product', 'category', 'collection']),
            ],

            'item_id' => [
                'required',
                'integer',
                Rule::exists($targetTable, 'id')
                    ->whereNull('deleted_at'),
                $uniqueRule,
            ],

            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:4294967295',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],

            'settings_json' => [
                'nullable',
                'json',
                'max:10000',
            ],
        ]);
    }

    /**
     * Available sections for the form.
     */
    private function sectionOptions()
    {
        return HomepageSection::query()
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);
    }

    /**
     * Available targets grouped by type.
     */
    private function targetOptions(): array
    {
        return [
            'product' => Product::query()
                ->orderBy('name')
                ->get(['id', 'name', 'status']),

            'category' => Category::query()
                ->orderBy('name')
                ->get(['id', 'name', 'status']),

            'collection' => ProductCollection::query()
                ->orderBy('name')
                ->get(['id', 'name', 'status']),
        ];
    }

    /**
     * Attach target models in batches to avoid one query per item.
     */
    private function attachTargets($items): void
    {
        $modelMap = [
            'product' => Product::class,
            'category' => Category::class,
            'collection' => ProductCollection::class,
        ];

        foreach ($items->groupBy('item_type') as $type => $group) {
            $modelClass = $modelMap[$type] ?? null;

            if ($modelClass === null) {
                foreach ($group as $item) {
                    $item->setRelation('resolvedTarget', null);
                }

                continue;
            }

            $targets = $modelClass::query()
                ->whereIn('id', $group->pluck('item_id')->unique())
                ->get()
                ->keyBy('id');

            foreach ($group as $item) {
                $item->setRelation(
                    'resolvedTarget',
                    $targets->get($item->item_id)
                );
            }
        }
    }
}