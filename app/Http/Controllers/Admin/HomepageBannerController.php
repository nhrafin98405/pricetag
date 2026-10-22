<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomepageBanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HomepageBannerController extends Controller
{
    public function index(): View
    {
        $banners = HomepageBanner::query()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(15);

        return view('admin.homepage-banners.index', compact('banners'));
    }

    public function create(): View
    {
        return view('admin.homepage-banners.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        $data['slug'] = $this->uniqueSlug(
            $data['slug'] ?? '',
            $data['name']
        );

        $data['desktop_image'] = $request->hasFile('desktop_image')
            ? $request->file('desktop_image')->store('homepage-banners', 'public')
            : null;

        $data['mobile_image'] = $request->hasFile('mobile_image')
            ? $request->file('mobile_image')->store('homepage-banners', 'public')
            : null;

        try {
            DB::transaction(function () use ($data) {
                HomepageBanner::create($data);
            });
        } catch (\Throwable $exception) {
            $this->deleteManagedImage($data['desktop_image']);
            $this->deleteManagedImage($data['mobile_image']);

            throw $exception;
        }

        return redirect()
            ->route('admin.homepage-banners.index')
            ->with('success', 'Homepage banner created successfully.');
    }

    public function edit(HomepageBanner $homepage_banner): View
    {
        $banner = $homepage_banner;

        return view('admin.homepage-banners.edit', compact('banner'));
    }

    public function update(
        Request $request,
        HomepageBanner $homepage_banner
    ): RedirectResponse {
        $banner = $homepage_banner;
        $data = $this->validatedData($request, $banner);

        $data['slug'] = $this->uniqueSlug(
            $data['slug'] ?? '',
            $data['name'],
            $banner->id
        );

        $oldImages = [
            $banner->desktop_image,
            $banner->mobile_image,
        ];

        if ($request->boolean('remove_desktop_image')) {
            $data['desktop_image'] = null;
        } else {
            unset($data['desktop_image']);

            if ($request->hasFile('desktop_image')) {
                $data['desktop_image'] = $request
                    ->file('desktop_image')
                    ->store('homepage-banners', 'public');
            }
        }

        if ($request->boolean('remove_mobile_image')) {
            $data['mobile_image'] = null;
        } else {
            unset($data['mobile_image']);

            if ($request->hasFile('mobile_image')) {
                $data['mobile_image'] = $request
                    ->file('mobile_image')
                    ->store('homepage-banners', 'public');
            }
        }

        $newDesktopImage = array_key_exists('desktop_image', $data)
            ? $data['desktop_image']
            : $banner->desktop_image;

        $newMobileImage = array_key_exists('mobile_image', $data)
            ? $data['mobile_image']
            : $banner->mobile_image;

        $newImages = [
            $newDesktopImage,
            $newMobileImage,
        ];

        try {
            DB::transaction(function () use ($banner, $data) {
                $banner->update($data);
            });
        } catch (\Throwable $exception) {
            foreach ($newImages as $image) {
                if ($image !== null && !in_array($image, $oldImages, true)) {
                    $this->deleteManagedImage($image);
                }
            }

            throw $exception;
        }

        foreach ($oldImages as $oldImage) {
            if ($oldImage !== null && !in_array($oldImage, $newImages, true)) {
                $this->deleteManagedImage($oldImage);
            }
        }

        return redirect()
            ->route('admin.homepage-banners.index')
            ->with('success', 'Homepage banner updated successfully.');
    }

    public function destroy(HomepageBanner $homepage_banner): RedirectResponse
    {
        // Soft-delete the banner. Keep its images in case recovery is needed.
        $homepage_banner->delete();

        return redirect()
            ->route('admin.homepage-banners.index')
            ->with('success', 'Homepage banner deleted successfully.');
    }

    private function validatedData(
        Request $request,
        ?HomepageBanner $banner = null
    ): array {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:180'],
            'placement' => ['required', 'string', 'max:60'],

            'eyebrow' => ['nullable', 'string', 'max:150'],
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string'],

            'desktop_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp,avif',
                'max:5120',
            ],
            'mobile_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp,avif',
                'max:5120',
            ],
            'image_alt' => ['nullable', 'string', 'max:255'],

            'desktop_video' => ['nullable', 'string', 'max:500'],
            'mobile_video' => ['nullable', 'string', 'max:500'],

            'button_text' => ['nullable', 'string', 'max:100'],
            'button_url' => ['nullable', 'string', 'max:1000'],
            'secondary_button_text' => ['nullable', 'string', 'max:100'],
            'secondary_button_url' => ['nullable', 'string', 'max:1000'],

            'text_alignment' => ['required', 'in:left,center,right'],
            'content_position' => ['nullable', 'in:top,center,bottom'],

            'settings_json' => ['nullable', 'string', 'max:10000'],

            'open_in_new_tab' => ['nullable', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'],

            'starts_at' => ['nullable', 'date'],
            'ends_at' => [
                'nullable',
                'date',
                'after_or_equal:starts_at',
            ],

            'remove_desktop_image' => ['nullable', 'boolean'],
            'remove_mobile_image' => ['nullable', 'boolean'],
        ]);

        $settingsJson = trim($data['settings_json'] ?? '');
        unset($data['settings_json']);

        if ($settingsJson === '') {
            $data['settings'] = null;
        } else {
            $settings = json_decode($settingsJson, true);

            if (json_last_error() !== JSON_ERROR_NONE || !is_array($settings)) {
                throw ValidationException::withMessages([
                    'settings_json' => 'Settings must contain valid JSON representing an object or array.',
                ]);
            }

            $data['settings'] = $settings;
        }

        $data['open_in_new_tab'] = $request->boolean('open_in_new_tab');
        $data['is_active'] = $request->boolean('is_active');

        unset(
            $data['remove_desktop_image'],
            $data['remove_mobile_image']
        );

        return $data;
    }

    private function uniqueSlug(
        string $requestedSlug,
        string $name,
        ?int $ignoreId = null
    ): string {
        $base = Str::slug(trim($requestedSlug) !== '' ? $requestedSlug : $name);

        if ($base === '') {
            $base = 'banner';
        }

        $base = Str::limit($base, 160, '');
        $slug = $base;
        $suffix = 2;

        while (
            HomepageBanner::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn($query) => $query->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = Str::limit($base, 160, '') . '-' . $suffix++;
        }

        return $slug;
    }

    private function deleteManagedImage(?string $path): void
    {
        if (
            $path !== null
            && str_starts_with($path, 'homepage-banners/')
            && !str_contains($path, '..')
        ) {
            Storage::disk('public')->delete($path);
        }
    }
}
