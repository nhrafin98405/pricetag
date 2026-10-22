<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomepageSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HomepageSectionController extends Controller
{
    /**
     * Display all homepage sections.
     */
    public function index(): View
    {
        $sections = HomepageSection::query()
            ->withCount('items')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(15);

        return view('admin.homepage-sections.index', compact('sections'));
    }

    /**
     * Show the form for creating a homepage section.
     */
    public function create(): View
    {
        return view('admin.homepage-sections.create');
    }

    /**
     * Store a new homepage section.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'slug' => filled($request->input('slug'))
                ? Str::slug($request->input('slug'))
                : null,
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'slug' => [
                'nullable',
                'string',
                'max:180',
                'unique:homepage_sections,slug',
            ],
            'type' => [
                'required',
                'string',
                'max:60',
                Rule::in([
                    'products',
                    'categories',
                    'collections',
                    'featured',
                    'custom',
                    'reels',
                ]),
            ],
            'title' => [
                'nullable',
                'string',
                'max:255',
            ],
            'subtitle' => [
                'nullable',
                'string',
                'max:500',
            ],
            'settings_json' => [
                'nullable',
                'json',
                'max:10000',
            ],
            'is_active' => [
                'sometimes',
                'boolean',
            ],
            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:4294967295',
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
        ]);

        $validated['slug'] = filled($validated['slug'] ?? null)
            ? $validated['slug']
            : $this->generateUniqueSlug($validated['name']);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $settingsJson = $validated['settings_json'] ?? null;

        unset($validated['settings_json']);

        $validated['settings'] = filled($settingsJson)
            ? json_decode(
                $settingsJson,
                true,
                512,
                JSON_THROW_ON_ERROR
            )
            : null;

        HomepageSection::create($validated);

        return redirect()
            ->route('admin.homepage-sections.index')
            ->with('success', 'Homepage section created successfully.');
    }

    /**
     * Show the form for editing a homepage section.
     */
    public function edit(HomepageSection $homepageSection): View
    {
        return view('admin.homepage-sections.edit', [
            'section' => $homepageSection,
        ]);
    }

    /**
     * Update an existing homepage section.
     */
    public function update(
        Request $request,
        HomepageSection $homepageSection
    ): RedirectResponse {
        $request->merge([
            'slug' => filled($request->input('slug'))
                ? Str::slug($request->input('slug'))
                : null,
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'slug' => [
                'nullable',
                'string',
                'max:180',
                Rule::unique('homepage_sections', 'slug')
                    ->ignore($homepageSection->id),
            ],
            'type' => [
                'required',
                'string',
                'max:60',
                Rule::in([
                    'products',
                    'categories',
                    'collections',
                    'featured',
                    'custom',
                    'reels',
                ]),
            ],
            'title' => [
                'nullable',
                'string',
                'max:255',
            ],
            'subtitle' => [
                'nullable',
                'string',
                'max:500',
            ],
            'settings_json' => [
                'nullable',
                'json',
                'max:10000',
            ],
            'is_active' => [
                'sometimes',
                'boolean',
            ],
            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:4294967295',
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
        ]);

        $validated['slug'] = filled($validated['slug'] ?? null)
            ? $validated['slug']
            : $this->generateUniqueSlug(
                $validated['name'],
                $homepageSection->id
            );

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $settingsJson = $validated['settings_json'] ?? null;

        unset($validated['settings_json']);

        $validated['settings'] = filled($settingsJson)
            ? json_decode(
                $settingsJson,
                true,
                512,
                JSON_THROW_ON_ERROR
            )
            : null;

        $homepageSection->update($validated);

        return redirect()
            ->route('admin.homepage-sections.index')
            ->with('success', 'Homepage section updated successfully.');
    }

    /**
     * Generate a unique slug for a homepage section.
     */
    private function generateUniqueSlug(
        string $name,
        ?int $ignoreId = null
    ): string {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'section';
        }

        // Keep the slug within the database column limit.
        $baseSlug = Str::limit($baseSlug, 160, '');

        $slug = $baseSlug;
        $counter = 2;

        while (
            HomepageSection::query()
                ->withTrashed()
                ->where('slug', $slug)
                ->when(
                    $ignoreId !== null,
                    fn ($query) => $query->where(
                        'id',
                        '!=',
                        $ignoreId
                    )
                )
                ->exists()
        ) {
            $suffix = '-' . $counter;

            $slug = Str::limit(
                $baseSlug,
                180 - strlen($suffix),
                ''
            ) . $suffix;

            $counter++;
        }

        return $slug;
    }

    /**
     * Delete a homepage section.
     */
    public function destroy(
        HomepageSection $homepageSection
    ): RedirectResponse {
        $homepageSection->delete();

        return redirect()
            ->route('admin.homepage-sections.index')
            ->with('success', 'Homepage section deleted successfully.');
    }
}