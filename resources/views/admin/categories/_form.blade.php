@csrf

<div class="row g-3">
    {{-- Category Name --}}
    <div class="col-md-6">
        <label for="name" class="form-label">Category Name <span class="text-danger">*</span></label>
        <input
            type="text"
            name="name"
            id="name"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $category->name ?? '') }}"
            required
            maxlength="255"
            placeholder="e.g. Premium Bags">
        @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Slug --}}
    <div class="col-md-6">
        <label for="slug" class="form-label">Slug</label>
        <input
            type="text"
            name="slug"
            id="slug"
            class="form-control @error('slug') is-invalid @enderror"
            value="{{ old('slug', $category->slug ?? '') }}"
            maxlength="255"
            placeholder="premium-bags (auto-generated if blank)">
        @error('slug')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <small class="text-muted">Leave blank to generate automatically.</small>
    </div>

    {{-- Parent Category --}}
    <div class="col-md-6">
        <label for="parent_id" class="form-label">Parent Category</label>
        <select
            name="parent_id"
            id="parent_id"
            class="form-select @error('parent_id') is-invalid @enderror">
            <option value="">No Parent (Main Category)</option>

            @foreach ($categories as $parent)
            <option
                value="{{ $parent->id }}"
                @selected((string) old('parent_id', $category->parent_id ?? '') === (string) $parent->id)
                >
                {{ $parent->name }}
            </option>
            @endforeach
        </select>
        @error('parent_id')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Sort Order --}}
    <div class="col-md-6">
        <label for="sort_order" class="form-label">Sort Order <span class="text-danger">*</span></label>
        <input
            type="number"
            name="sort_order"
            id="sort_order"
            class="form-control @error('sort_order') is-invalid @enderror"
            value="{{ old('sort_order', $category->sort_order ?? 0) }}"
            min="0"
            max="4294967295"
            required>
        @error('sort_order')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Category Image --}}
    <div class="col-12">
        <label for="image" class="form-label">Category Image</label>
        <input
            type="file"
            name="image"
            id="image"
            class="form-control @error('image') is-invalid @enderror"
            accept=".jpg,.jpeg,.png,.webp">
        @error('image')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <small class="text-muted">JPG, JPEG, PNG or WebP; maximum 5 MB.</small>

        @if (!empty($category?->image))
        <div class="mt-3">
            <p class="mb-2">Current Image:</p>
            <img
                src="{{ asset('storage/' . ltrim($category->image, '/')) }}"
                alt="{{ $category->name }}"
                style="width: 120px; height: 120px; object-fit: cover;"
                class="rounded border">
        </div>
        @endif
    </div>

    {{-- Description --}}
    <div class="col-12">
        <label for="description" class="form-label">Description</label>
        <textarea
            name="description"
            id="description"
            rows="4"
            maxlength="5000"
            class="form-control @error('description') is-invalid @enderror"
            placeholder="Describe this category...">{{ old('description', $category->description ?? '') }}</textarea>
        @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- SEO Meta Title --}}
    <div class="col-md-6">
        <label for="meta_title" class="form-label">SEO Meta Title</label>
        <input
            type="text"
            name="meta_title"
            id="meta_title"
            maxlength="255"
            class="form-control @error('meta_title') is-invalid @enderror"
            value="{{ old('meta_title', $category->meta_title ?? '') }}">
        @error('meta_title')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- SEO Meta Description --}}
    <div class="col-md-6">
        <label for="meta_description" class="form-label">SEO Meta Description</label>
        <textarea
            name="meta_description"
            id="meta_description"
            rows="3"
            maxlength="1000"
            class="form-control @error('meta_description') is-invalid @enderror">{{ old('meta_description', $category->meta_description ?? '') }}</textarea>
        @error('meta_description')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Status --}}
    <div class="col-12">
        <div class="form-check form-switch">
            <input
                type="hidden"
                name="status"
                value="0">
            <input
                type="checkbox"
                name="status"
                id="status"
                value="1"
                class="form-check-input"
                @checked((bool) old('status', $category->status ?? true))
            >
            <label for="status" class="form-check-label">Active Category</label>
        </div>
        @error('status')
        <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="bx bx-save me-1"></i>
        {{ isset($category) ? 'Update Category' : 'Create Category' }}
    </button>

    <a href="{{ route('admin.categories.index') }}" class="btn btn-light border">
        Cancel
    </a>
</div>