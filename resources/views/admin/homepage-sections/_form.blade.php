@php
    $section = $section ?? null;
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label">Section Name <span class="text-danger">*</span></label>
        <input type="text" id="name" name="name"
               class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $section?->name) }}"
               maxlength="150" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="slug" class="form-label">Slug</label>
        <input type="text" id="slug" name="slug"
               class="form-control @error('slug') is-invalid @enderror"
               value="{{ old('slug', $section?->slug) }}"
               maxlength="180"
               placeholder="Auto-generated from section name">
        @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="type" class="form-label">Section Type <span class="text-danger">*</span></label>
        <select id="type" name="type"
                class="form-select @error('type') is-invalid @enderror" required>
            <option value="">Select type</option>
            @foreach ([
                'products' => 'Products',
                'categories' => 'Categories',
                'collections' => 'Collections',
                'featured' => 'Featured Content',
                'custom' => 'Custom',
                'reels' => 'Reels / Short Videos',
            ] as $value => $label)
                <option value="{{ $value }}"
                    @selected(old('type', $section?->type) === $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="title" class="form-label">Display Title</label>
        <input type="text" id="title" name="title"
               class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $section?->title) }}"
               maxlength="255">
        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="subtitle" class="form-label">Subtitle</label>
        <textarea id="subtitle" name="subtitle"
                  class="form-control @error('subtitle') is-invalid @enderror"
                  rows="3" maxlength="500">{{ old('subtitle', $section?->subtitle) }}</textarea>
        @error('subtitle') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="sort_order" class="form-label">Display Order</label>
        <input type="number" id="sort_order" name="sort_order"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $section?->sort_order ?? 0) }}"
               min="0" max="4294967295">
        @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="starts_at" class="form-label">Start Date & Time</label>
        <input type="datetime-local" id="starts_at" name="starts_at"
               class="form-control @error('starts_at') is-invalid @enderror"
               value="{{ old('starts_at', $section?->starts_at?->format('Y-m-d\TH:i')) }}">
        @error('starts_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="ends_at" class="form-label">End Date & Time</label>
        <input type="datetime-local" id="ends_at" name="ends_at"
               class="form-control @error('ends_at') is-invalid @enderror"
               value="{{ old('ends_at', $section?->ends_at?->format('Y-m-d\TH:i')) }}">
        @error('ends_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="settings_json" class="form-label">Advanced Settings (JSON)</label>
        <textarea id="settings_json" name="settings_json"
                  class="form-control @error('settings_json') is-invalid @enderror"
                  rows="4"
                  placeholder='{"columns": 4, "show_view_all": true}'>{{ old('settings_json', isset($section) && $section?->settings !== null ? json_encode($section->settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '') }}</textarea>
        <small class="text-secondary">
            Optional valid JSON for section-specific display settings.
        </small>
        @error('settings_json') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <div class="form-check form-switch">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox"
                   id="is_active" name="is_active" value="1"
                   @checked((bool) old('is_active', $section?->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active</label>
        </div>
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="bx bx-save me-1"></i> {{ $submitLabel ?? 'Save Section' }}
    </button>

    <a href="{{ route('admin.homepage-sections.index') }}"
       class="btn btn-outline-secondary">
        Cancel
    </a>
</div>