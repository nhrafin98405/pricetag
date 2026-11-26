<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttributeValueController extends Controller
{
    public function index(Attribute $attribute): View
    {
        $values = $attribute->values()
            ->withCount('productVariants')
            ->orderBy('sort_order')
            ->orderBy('value')
            ->paginate(15);

        return view('admin.attributes.values.index', compact(
            'attribute',
            'values'
        ));
    }

    public function create(Attribute $attribute): View
    {
        return view('admin.attributes.values.create', compact('attribute'));
    }

    public function store(
        Request $request,
        Attribute $attribute
    ): RedirectResponse {
        $validated = $request->validate([
            'value' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'color_code' => [
                Rule::requiredIf($attribute->type === 'color'),
                'nullable',
                'string',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'boolean'],
        ]);

        $validated['attribute_id'] = $attribute->id;
        $validated['slug'] = $this->generateUniqueSlug(
            $attribute,
            $validated['slug'] ?: $validated['value']
        );
        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['status'] = $request->boolean('status');

        AttributeValue::create($validated);

        return redirect()
            ->route('admin.attributes.values.index', $attribute)
            ->with('success', 'Attribute value created successfully.');
    }

    public function edit(
        Attribute $attribute,
        AttributeValue $value
    ): View {
        $this->ensureValueBelongsToAttribute($attribute, $value);

        return view('admin.attributes.values.edit', compact(
            'attribute',
            'value'
        ));
    }

    public function update(
        Request $request,
        Attribute $attribute,
        AttributeValue $value
    ): RedirectResponse {
        $this->ensureValueBelongsToAttribute($attribute, $value);

        $validated = $request->validate([
            'value' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'color_code' => [
                Rule::requiredIf($attribute->type === 'color'),
                'nullable',
                'string',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'boolean'],
        ]);

        $validated['slug'] = $this->generateUniqueSlug(
            $attribute,
            $validated['slug'] ?: $validated['value'],
            $value->id
        );

        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['status'] = $request->boolean('status');

        $value->update($validated);

        return redirect()
            ->route('admin.attributes.values.index', $attribute)
            ->with('success', 'Attribute value updated successfully.');
    }

    public function destroy(
        Attribute $attribute,
        AttributeValue $value
    ): RedirectResponse {
        $this->ensureValueBelongsToAttribute($attribute, $value);

        if ($value->productVariants()->exists()) {
            return redirect()
                ->route('admin.attributes.values.index', $attribute)
                ->with(
                    'error',
                    'This value cannot be deleted because it is assigned to one or more product variants.'
                );
        }

        $value->delete();

        return redirect()
            ->route('admin.attributes.values.index', $attribute)
            ->with('success', 'Attribute value deleted successfully.');
    }

    private function ensureValueBelongsToAttribute(
        Attribute $attribute,
        AttributeValue $value
    ): void {
        abort_unless(
            $value->attribute_id === $attribute->id,
            404
        );
    }

    private function generateUniqueSlug(
        Attribute $attribute,
        string $input,
        ?int $ignoreId = null
    ): string {
        $baseSlug = Str::slug($input);

        if ($baseSlug === '') {
            $baseSlug = 'value';
        }

        $slug = $baseSlug;
        $counter = 2;

        while (
            AttributeValue::withTrashed()
                ->where('attribute_id', $attribute->id)
                ->where('slug', $slug)
                ->when(
                    $ignoreId,
                    fn ($query) => $query->where('id', '!=', $ignoreId)
                )
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}