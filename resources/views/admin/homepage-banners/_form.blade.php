@php
$banner = $banner ?? null;

$desktopImage = $banner?->desktop_image;
$mobileImage = $banner?->mobile_image;

$settingsValue = old(
'settings_json',
$banner?->settings !== null
? json_encode(
$banner->settings,
JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
)
: ''
);
@endphp

<div class="row g-3">
    {{-- Basic information --}}
    <div class="col-12">
        <h6 class="border-bottom pb-2">Basic Information</h6>
    </div>

    <div class="col-md-6">
        <label for="name" class="form-label">
            Banner Name <span class="text-danger">*</span>
        </label>

        <input type="text" id="name" name="name"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $banner?->name) }}"
            maxlength="150" required>

        @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="slug" class="form-label">Slug</label>

        <input type="text" id="slug" name="slug"
            class="form-control @error('slug') is-invalid @enderror"
            value="{{ old('slug', $banner?->slug) }}"
            maxlength="180"
            placeholder="Generated from banner name if empty">

        @error('slug')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="placement" class="form-label">
            Placement <span class="text-danger">*</span>
        </label>

        <select id="placement" name="placement"
            class="form-select @error('placement') is-invalid @enderror"
            required>
            @foreach ([
            'hero' => 'Hero Banner',
            'promotional' => 'Promotional Banner',
            'category' => 'Category Banner',
            'collection' => 'Collection Banner',
            'middle' => 'Middle Page Banner',
            'footer' => 'Footer Banner',
            ] as $value => $label)
            <option value="{{ $value }}"
                @selected(old('placement', $banner?->placement ?? 'hero') === $value)>
                {{ $label }}
            </option>
            @endforeach
        </select>

        @error('placement')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="sort_order" class="form-label">Display Order</label>

        <input type="number" id="sort_order" name="sort_order"
            class="form-control @error('sort_order') is-invalid @enderror"
            value="{{ old('sort_order', $banner?->sort_order ?? 0) }}"
            min="0" max="4294967295" required>

        @error('sort_order')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="text_alignment" class="form-label">Text Alignment</label>

        <select id="text_alignment" name="text_alignment"
            class="form-select @error('text_alignment') is-invalid @enderror"
            required>
            @foreach (['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $value => $label)
            <option value="{{ $value }}"
                @selected(old('text_alignment', $banner?->text_alignment ?? 'left') === $value)>
                {{ $label }}
            </option>
            @endforeach
        </select>

        @error('text_alignment')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="content_position" class="form-label">Content Position</label>

        <select id="content_position" name="content_position"
            class="form-select @error('content_position') is-invalid @enderror">
            <option value="">Use template default</option>
            @foreach (['top' => 'Top', 'center' => 'Center', 'bottom' => 'Bottom'] as $value => $label)
            <option value="{{ $value }}"
                @selected(old('content_position', $banner?->content_position) === $value)>
                {{ $label }}
            </option>
            @endforeach
        </select>

        @error('content_position')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Banner text --}}
    <div class="col-12 mt-4">
        <h6 class="border-bottom pb-2">Banner Content</h6>
    </div>

    <div class="col-md-6">
        <label for="eyebrow" class="form-label">Eyebrow Text</label>

        <input type="text" id="eyebrow" name="eyebrow"
            class="form-control @error('eyebrow') is-invalid @enderror"
            value="{{ old('eyebrow', $banner?->eyebrow) }}"
            maxlength="150">

        @error('eyebrow')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="title" class="form-label">Banner Title</label>

        <input type="text" id="title" name="title"
            class="form-control @error('title') is-invalid @enderror"
            value="{{ old('title', $banner?->title) }}"
            maxlength="255">

        @error('title')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="subtitle" class="form-label">Subtitle / Description</label>

        <textarea id="subtitle" name="subtitle"
            class="form-control @error('subtitle') is-invalid @enderror"
            rows="3">{{ old('subtitle', $banner?->subtitle) }}</textarea>

        @error('subtitle')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Images --}}
    <div class="col-12 mt-4">
        <h6 class="border-bottom pb-2">Banner Images</h6>
        <small class="text-secondary">
            JPG, PNG, WebP or AVIF. Maximum 5 MB per image.
        </small>
    </div>

    <div class="col-md-6">
        <label for="desktop_image" class="form-label">Desktop Image</label>

        <input type="file" id="desktop_image" name="desktop_image"
            accept=".jpg,.jpeg,.png,.webp,.avif,image/jpeg,image/png,image/webp,image/avif"
            class="form-control @error('desktop_image') is-invalid @enderror">

        @error('desktop_image')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        @if ($desktopImage)
        <div class="mt-3">
            <img src="{{ asset('storage/' . $desktopImage) }}"
                alt="{{ $banner?->image_alt ?: $banner?->name }}"
                style="display:block; max-width:100%; max-height:200px; object-fit:contain; border-radius:8px;">

            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox"
                    id="remove_desktop_image" name="remove_desktop_image"
                    value="1"
                    @checked(old('remove_desktop_image'))>
                <label class="form-check-label" for="remove_desktop_image">
                    Remove current desktop image
                </label>
            </div>
        </div>
        @endif
    </div>

    <div class="col-md-6">
        <label for="mobile_image" class="form-label">Mobile Image</label>

        <input type="file" id="mobile_image" name="mobile_image"
            accept=".jpg,.jpeg,.png,.webp,.avif,image/jpeg,image/png,image/webp,image/avif"
            class="form-control @error('mobile_image') is-invalid @enderror">

        @error('mobile_image')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        @if ($mobileImage)
        <div class="mt-3">
            <img src="{{ asset('storage/' . $mobileImage) }}"
                alt="{{ $banner?->image_alt ?: $banner?->name }}"
                style="display:block; max-width:100%; max-height:200px; object-fit:contain; border-radius:8px;">

            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox"
                    id="remove_mobile_image" name="remove_mobile_image"
                    value="1"
                    @checked(old('remove_mobile_image'))>
                <label class="form-check-label" for="remove_mobile_image">
                    Remove current mobile image
                </label>
            </div>
        </div>
        @endif
    </div>

    <div class="col-12">
        <label for="image_alt" class="form-label">Image Alt Text</label>

        <input type="text" id="image_alt" name="image_alt"
            class="form-control @error('image_alt') is-invalid @enderror"
            value="{{ old('image_alt', $banner?->image_alt) }}"
            maxlength="255">

        @error('image_alt')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Optional video paths --}}
    <div class="col-12 mt-4">
        <h6 class="border-bottom pb-2">Optional Video Paths</h6>
        <small class="text-secondary">
            Enter an existing video URL or path. Video upload is not enabled in this form.
        </small>
    </div>

    <div class="col-md-6">
        <label for="desktop_video" class="form-label">Desktop Video URL / Path</label>

        <input type="text" id="desktop_video" name="desktop_video"
            class="form-control @error('desktop_video') is-invalid @enderror"
            value="{{ old('desktop_video', $banner?->desktop_video) }}"
            maxlength="500">

        @error('desktop_video')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="mobile_video" class="form-label">Mobile Video URL / Path</label>

        <input type="text" id="mobile_video" name="mobile_video"
            class="form-control @error('mobile_video') is-invalid @enderror"
            value="{{ old('mobile_video', $banner?->mobile_video) }}"
            maxlength="500">

        @error('mobile_video')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Buttons --}}
    <div class="col-12 mt-4">
        <h6 class="border-bottom pb-2">Primary Button</h6>
    </div>

    <div class="col-md-6">
        <label for="button_text" class="form-label">Button Text</label>

        <input type="text" id="button_text" name="button_text"
            class="form-control @error('button_text') is-invalid @enderror"
            value="{{ old('button_text', $banner?->button_text) }}"
            maxlength="100">

        @error('button_text')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="button_url" class="form-label">Button URL</label>

        <input type="text" id="button_url" name="button_url"
            class="form-control @error('button_url') is-invalid @enderror"
            value="{{ old('button_url', $banner?->button_url) }}"
            maxlength="1000"
            placeholder="/collections/new-arrivals">

        @error('button_url')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="secondary_button_text" class="form-label">Secondary Button Text</label>

        <input type="text" id="secondary_button_text" name="secondary_button_text"
            class="form-control @error('secondary_button_text') is-invalid @enderror"
            value="{{ old('secondary_button_text', $banner?->secondary_button_text) }}"
            maxlength="100">

        @error('secondary_button_text')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="secondary_button_url" class="form-label">Secondary Button URL</label>

        <input type="text" id="secondary_button_url" name="secondary_button_url"
            class="form-control @error('secondary_button_url') is-invalid @enderror"
            value="{{ old('secondary_button_url', $banner?->secondary_button_url) }}"
            maxlength="1000">

        @error('secondary_button_url')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <div class="form-check form-switch">
            <input type="hidden" name="open_in_new_tab" value="0">

            <input class="form-check-input" type="checkbox"
                id="open_in_new_tab" name="open_in_new_tab" value="1"
                @checked((bool) old('open_in_new_tab', $banner?->open_in_new_tab ?? false))>

            <label class="form-check-label" for="open_in_new_tab">
                Open primary banner link in a new tab
            </label>
        </div>
    </div>

    {{-- Schedule --}}
    <div class="col-12 mt-4">
        <h6 class="border-bottom pb-2">Scheduling</h6>
    </div>

    <div class="col-md-6">
        <label for="starts_at" class="form-label">Start Date &amp; Time</label>

        <input type="datetime-local" id="starts_at" name="starts_at"
            class="form-control @error('starts_at') is-invalid @enderror"
            value="{{ old('starts_at', $banner?->starts_at?->format('Y-m-d\TH:i')) }}">

        @error('starts_at')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="ends_at" class="form-label">End Date &amp; Time</label>

        <input type="datetime-local" id="ends_at" name="ends_at"
            class="form-control @error('ends_at') is-invalid @enderror"
            value="{{ old('ends_at', $banner?->ends_at?->format('Y-m-d\TH:i')) }}">

        @error('ends_at')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <div class="form-check form-switch">
            <input type="hidden" name="is_active" value="0">

            <input class="form-check-input" type="checkbox"
                id="is_active" name="is_active" value="1"
                @checked((bool) old('is_active', $banner?->is_active ?? true))>

            <label class="form-check-label" for="is_active">
                Active
            </label>
        </div>
    </div>

    {{-- Advanced settings --}}
    <div class="col-12 mt-4">
        <h6 class="border-bottom pb-2">Advanced Settings</h6>

        <label for="settings_json" class="form-label">Settings JSON</label>

        <textarea id="settings_json" name="settings_json"
            class="form-control @error('settings_json') is-invalid @enderror"
            rows="5"
            placeholder='{"overlay": true, "theme": "dark"}'>{{ $settingsValue }}</textarea>

        <small class="text-secondary">
            Optional valid JSON object or array for additional banner settings.
        </small>

        @error('settings_json')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="bx bx-save me-1"></i>
        {{ $submitLabel ?? 'Save Banner' }}
    </button>

    <a href="{{ route('admin.homepage-banners.index') }}"
        class="btn btn-outline-secondary">
        Cancel
    </a>
</div>