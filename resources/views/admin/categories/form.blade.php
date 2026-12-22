@extends('admin.layout')

@section('title', $category->exists ? 'Edit Category' : 'Add Category')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.categories.index') }}">Categories</a></li>
    <li class="breadcrumb-item active">{{ $category->exists ? 'Edit' : 'Create' }}</li>
@endsection

@section('content')
<form method="POST"
      enctype="multipart/form-data"
      action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
      class="product-form">
    @csrf
    @if($category->exists) @method('PUT') @endif

    <div class="page-header">
        <h1 class="mb-0">{{ $category->exists ? 'Edit Category' : 'Add Category' }}</h1>
        <div class="d-flex" style="gap:.5rem;">
            <a href="{{ route('admin.categories.index') }}" class="btn btn-default">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Category</button>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card card-outline card-primary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle mr-1"></i> Basic details</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="name">Name <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" class="form-control"
                               value="{{ old('name', $category->name) }}" required placeholder="e.g. Asian Paints">
                    </div>
                    <div class="form-group">
                        <label for="slug">Slug <small class="text-muted">(optional)</small></label>
                        <input type="text" id="slug" name="slug" class="form-control"
                               value="{{ old('slug', $category->slug) }}" placeholder="auto-from-name">
                    </div>
                    <div class="form-group">
                        <label for="category_type">Category type (brand tier) <span class="text-danger">*</span></label>
                        <select id="category_type" name="category_type" class="form-control" required>
                            @foreach($types as $type)
                                <option value="{{ $type->value }}" @selected(old('category_type', $category->category_type?->value ?? 'c') === $type->value)>
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">A = popular brands (lowest admin cut), B = mid, C = local (higher cut). Used with product grade for commission.</small>
                    </div>
                    <div class="form-group mb-0">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="4">{{ old('description', $category->description) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-outline card-secondary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-image mr-1"></i> Category image</h3></div>
                <div class="card-body">
                    @if($category->image)
                        <div class="product-gallery-item mb-3" style="max-width:160px;">
                            <img src="{{ asset('storage/'.$category->image) }}" alt="{{ $category->name }}">
                            <div class="product-gallery-meta">
                                <label class="mb-0 text-danger">
                                    <input type="checkbox" name="remove_image" value="1">
                                    Remove
                                </label>
                            </div>
                        </div>
                    @endif

                    <div class="product-dropzone" id="category-dropzone">
                        <input type="file" name="image" id="category-image" accept="image/jpeg,image/png,image/webp">
                        <div class="product-dropzone-inner">
                            <i class="fas fa-cloud-upload-alt fa-2x mb-2"></i>
                            <strong>Click to upload</strong> or drag an image here
                            <div class="text-muted text-sm mt-1">JPG, PNG, WEBP · max 2MB</div>
                        </div>
                    </div>
                    <div id="category-image-preview" class="product-preview-grid mt-3"></div>
                </div>
            </div>

            <div class="card card-outline card-warning">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-eye mr-1"></i> Visibility</h3></div>
                <div class="card-body">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
                               @checked(old('is_active', $category->is_active ?? true))>
                        <label class="custom-control-label" for="is_active">Active</label>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-save mr-1"></i> Save Category</button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const input = document.getElementById('category-image');
    const preview = document.getElementById('category-image-preview');
    const zone = document.getElementById('category-dropzone');
    if (!input || !preview || !zone) return;

    input.addEventListener('change', function () {
        preview.innerHTML = '';
        const file = (input.files || [])[0];
        if (!file || !file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            const el = document.createElement('div');
            el.className = 'product-preview-item';
            el.innerHTML = '<img src="' + e.target.result + '" alt="">';
            preview.appendChild(el);
        };
        reader.readAsDataURL(file);
    });

    ['dragenter', 'dragover'].forEach(function (evt) {
        zone.addEventListener(evt, function (e) {
            e.preventDefault();
            zone.classList.add('is-dragover');
        });
    });
    ['dragleave', 'drop'].forEach(function (evt) {
        zone.addEventListener(evt, function (e) {
            e.preventDefault();
            zone.classList.remove('is-dragover');
        });
    });
    zone.addEventListener('drop', function (e) {
        if (!e.dataTransfer.files.length) return;
        input.files = e.dataTransfer.files;
        input.dispatchEvent(new Event('change'));
    });
})();
</script>
@endpush
