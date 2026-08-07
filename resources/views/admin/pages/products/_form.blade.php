@php
    $isEdit = isset($product) && $product;
    $meta = $meta ?? [];
    $jewelleryCategories = $jewelleryCategories ?? [];
    $activeListingType = old('listing_type', $listingType ?? '');
    $productMediaInput = old('product_media_input', $productMediaInput ?? 'image');
    $storyMediaInput = old('story_media_input', $storyMediaInput ?? 'image');
@endphp

@include('admin.pages.products._category_picker')

<input type="hidden" name="listing_type" id="listing_type_resolved" value="{{ $activeListingType }}">

<div id="jewellery-subtype-radios" class="d-none">
    @foreach ($jewelleryCategories as $category)
        <input type="radio" class="jewellery-category-radio" data-slug="{{ $category['slug'] }}"
               value="{{ $category['id'] }}" {{ (int) old('category_id', $resolvedCategoryId ?? 0) === (int) $category['id'] ? 'checked' : '' }}>
    @endforeach
</div>

<div id="panel-listing">
    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="mb-4">Listing</h5>

                    @include('admin.pages.products._media_upload_row', [
                        'prefix' => 'product',
                        'selected' => $productMediaInput,
                        'sectionLabel' => $isEdit
                            ? 'Replace product images/videos (optional)'
                            : 'Images / video(s) <span class="text-danger">*</span>',
                        'fileRequired' => ! $isEdit,
                        'requiredRadios' => true,
                        'existing' => $isEdit ? ($productImageUrls ?? []) : [],
                        'fieldClass' => 'listing-field',
                    ])

                    <div class="mb-3">
                        <label for="product_name" class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="product_name" class="form-control listing-field" required
                               value="{{ old('name', $isEdit ? $product->name : '') }}">
                    </div>

                    <div class="mb-3">
                        <label for="listing_price" class="form-label">Price <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="price" id="listing_price" class="form-control listing-field" required
                               value="{{ old('price', $isEdit ? $product->price : '') }}">
                    </div>

                    <div class="mb-3">
                        <label for="product_description" class="form-label">Description <span class="text-danger">*</span></label>
                        <textarea name="description" id="product_description" rows="4" class="form-control listing-field" required>{{ old('description', $meta['description'] ?? '') }}</textarea>
                    </div>

                    @php
                        $oldCustomFields = old('custom_fields');
                        if (! is_array($oldCustomFields)) {
                            $oldCustomFields = $meta['custom_fields'] ?? [['label' => '', 'value' => '']];
                        }
                        if ($oldCustomFields === []) {
                            $oldCustomFields = [['label' => '', 'value' => '']];
                        }
                    @endphp

                    <div id="custom-fields-section" class="mb-0">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <label class="form-label mb-0">Product details</label>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="add-custom-field-btn">+ Add field</button>
                        </div>
                        <div class="row mb-2 d-none d-md-flex">
                            <div class="col-md-5"><small class="text-muted">Label</small></div>
                            <div class="col-md-5"><small class="text-muted">Value</small></div>
                            <div class="col-md-2"></div>
                        </div>
                        <div id="custom-fields-list">
                            @foreach ($oldCustomFields as $index => $field)
                                <div class="row custom-field-row mb-2" data-index="{{ $index }}">
                                    <div class="col-md-5 mb-2 mb-md-0">
                                        <input type="text"
                                               name="custom_fields[{{ $index }}][label]"
                                               class="form-control listing-field"
                                               placeholder="Label"
                                               value="{{ $field['label'] ?? '' }}">
                                    </div>
                                    <div class="col-md-5 mb-2 mb-md-0">
                                        <input type="text"
                                               name="custom_fields[{{ $index }}][value]"
                                               class="form-control listing-field"
                                               placeholder="Value"
                                               value="{{ $field['value'] ?? '' }}">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-outline-danger btn-sm btn-block remove-custom-field-btn">Remove</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="mb-4">Product story</h5>
                    <p class="text-muted small mb-3">Optional. Story and media are stored on the product. Publish to community also syncs to the profile feed when story or media is provided.</p>

                    @php
                        $storyContentTypes = config('story_content_types.types', []);
                        $storyContentType = old('story_content_type', $storyContentType ?? config('story_content_types.default', 'product_story'));
                    @endphp

                    <div class="mb-3">
                        <label for="story_content_type" class="form-label">Content type</label>
                        <select name="story_content_type" id="story_content_type" class="form-control listing-field">
                            @foreach ($storyContentTypes as $value => $label)
                                <option value="{{ $value }}" {{ $storyContentType === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="product_story" class="form-label">Story</label>
                        <textarea name="product_story" id="product_story" rows="4" class="form-control listing-field"
                                  placeholder="Tell the story behind this piece…">{{ old('product_story', $productStory ?? '') }}</textarea>
                    </div>

                    @include('admin.pages.products._media_upload_row', [
                        'prefix' => 'story',
                        'selected' => $storyMediaInput,
                        'sectionLabel' => 'Story media <span class="text-muted">(optional)</span>',
                        'fileRequired' => false,
                        'requiredRadios' => false,
                        'existing' => $isEdit ? ($storyMediaUrls ?? []) : [],
                        'fieldClass' => 'listing-field',
                    ])

                    <div class="form-check form-check-inline">
                        <input type="checkbox" class="form-check-input listing-field" name="is_active" value="1" id="is_active"
                            {{ old('is_active', $isEdit ? $product->is_active : true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input type="checkbox" class="form-check-input listing-field" name="is_community_uploaded" value="1" id="is_community_uploaded"
                            {{ old('is_community_uploaded', $isEdit ? $product->is_community_uploaded : false) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_community_uploaded">Publish to community</label>
                    </div>
                    <p class="text-muted small mt-2 mb-0">Also adds this story to the profile feed when story or media is provided.</p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    .media-file-chips { gap: 0.5rem; min-height: 0; }
    .media-file-chip {
        display: inline-flex; align-items: center; max-width: min(100%, 320px);
        padding: 0.35rem 0.5rem 0.35rem 0.75rem; font-size: 0.875rem;
        background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 0.25rem;
    }
    .media-file-chip-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 240px; }
    .media-file-chip-remove { border: none; background: none; color: #dc3545; font-size: 1.25rem; line-height: 1; cursor: pointer; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const isEdit = {{ $isEdit ? 'true' : 'false' }};

    window.syncListingPanelsFromCategory = function (type) {
        const hidden = document.getElementById('listing_type_resolved');
        if (hidden) hidden.value = type || '';
        syncMediaHints();
    };

    window.syncJewelleryTypeFromSubtype = function () {};
    window.syncCustomProductTypeFromSubtype = function () {};
    window.syncJewelleryCaratFields = function () {};
    window.syncJewelleryStoneOptions = function () {};

    const customFieldsList = document.getElementById('custom-fields-list');
    const addCustomFieldBtn = document.getElementById('add-custom-field-btn');

    function nextCustomFieldIndex() {
        let max = -1;
        customFieldsList?.querySelectorAll('.custom-field-row').forEach(function (row) {
            const idx = parseInt(row.getAttribute('data-index') || '0', 10);
            if (idx > max) max = idx;
        });
        return max + 1;
    }

    function bindRemoveCustomField(btn) {
        btn.addEventListener('click', function () {
            const rows = customFieldsList.querySelectorAll('.custom-field-row');
            if (rows.length <= 1) {
                rows[0]?.querySelectorAll('input').forEach(function (input) { input.value = ''; });
                return;
            }
            btn.closest('.custom-field-row')?.remove();
        });
    }

    customFieldsList?.querySelectorAll('.remove-custom-field-btn').forEach(bindRemoveCustomField);

    addCustomFieldBtn?.addEventListener('click', function () {
        const index = nextCustomFieldIndex();
        const wrap = document.createElement('div');
        wrap.className = 'row custom-field-row mb-2';
        wrap.setAttribute('data-index', String(index));
        wrap.innerHTML =
            '<div class="col-md-5 mb-2 mb-md-0">' +
                '<input type="text" name="custom_fields[' + index + '][label]" class="form-control listing-field" placeholder="Label">' +
            '</div>' +
            '<div class="col-md-5 mb-2 mb-md-0">' +
                '<input type="text" name="custom_fields[' + index + '][value]" class="form-control listing-field" placeholder="Value">' +
            '</div>' +
            '<div class="col-md-2">' +
                '<button type="button" class="btn btn-outline-danger btn-sm btn-block remove-custom-field-btn">Remove</button>' +
            '</div>';
        customFieldsList.appendChild(wrap);
        bindRemoveCustomField(wrap.querySelector('.remove-custom-field-btn'));
    });

    function syncMediaPair(kind) {
        const radio = document.querySelector('.' + kind + '-media-input-radio:checked');
        const file = document.getElementById(kind === 'product' ? 'product_media' : 'story_media');
        const hint = document.getElementById(kind + '-media-hint');
        if (!file) return;
        if (radio && radio.value === 'video') {
            file.accept = 'video/mp4,video/quicktime,video/webm,video/x-msvideo,.mp4,.mov,.webm,.avi';
            if (hint) hint.textContent = 'Videos only — up to 10MB each.';
        } else {
            file.accept = 'image/jpeg,image/png,image/jpg,image/gif,image/webp';
            if (hint) hint.textContent = 'Images only — up to 10MB each.';
        }
    }

    function syncMediaHints() {
        syncMediaPair('product');
        syncMediaPair('story');
    }

    const mediaFileStores = {};

    function initMediaFileChips(inputId) {
        const input = document.getElementById(inputId);
        if (!input || mediaFileStores[inputId]) return;

        const chipsId = input.getAttribute('data-chips-target');
        const chipsEl = chipsId ? document.getElementById(chipsId) : null;
        if (!chipsEl) return;

        const requireOnCreate = input.getAttribute('data-required-on-create') === '1';
        let files = [];

        function escapeHtml(text) {
            const el = document.createElement('span');
            el.textContent = text;
            return el.innerHTML;
        }

        function fileKey(file) {
            return [file.name, file.size, file.lastModified].join('|');
        }

        function syncInput() {
            const dt = new DataTransfer();
            files.forEach(function (f) { dt.items.add(f); });
            input.files = dt.files;
            if (!isEdit && requireOnCreate) {
                input.required = files.length === 0;
            }
            renderChips();
        }

        function renderChips() {
            chipsEl.innerHTML = '';
            files.forEach(function (file, idx) {
                const chip = document.createElement('span');
                chip.className = 'media-file-chip';
                chip.innerHTML =
                    '<span class="media-file-chip-name" title="' + escapeHtml(file.name) + '">' + escapeHtml(file.name) + '</span>' +
                    '<button type="button" class="media-file-chip-remove" data-idx="' + idx + '">&times;</button>';
                chipsEl.appendChild(chip);
            });
        }

        input.addEventListener('change', function () {
            Array.from(input.files || []).forEach(function (file) {
                const key = fileKey(file);
                if (!files.some(function (f) { return fileKey(f) === key; })) {
                    files.push(file);
                }
            });
            syncInput();
        });

        chipsEl.addEventListener('click', function (e) {
            const btn = e.target.closest('.media-file-chip-remove');
            if (!btn) return;
            e.preventDefault();
            const idx = parseInt(btn.getAttribute('data-idx'), 10);
            if (!isNaN(idx)) {
                files.splice(idx, 1);
                syncInput();
            }
        });

        mediaFileStores[inputId] = { clear: function () { files = []; syncInput(); } };
    }

    function clearMediaFiles(inputId) {
        const store = mediaFileStores[inputId];
        if (store && typeof store.clear === 'function') store.clear();
    }

    document.querySelectorAll('.product-media-input-radio').forEach(function (r) {
        r.addEventListener('change', function () {
            syncMediaPair('product');
            clearMediaFiles('product_media');
        });
    });
    document.querySelectorAll('.story-media-input-radio').forEach(function (r) {
        r.addEventListener('change', function () {
            syncMediaPair('story');
            clearMediaFiles('story_media');
        });
    });

    initMediaFileChips('product_media');
    initMediaFileChips('story_media');
    syncMediaHints();
})();
</script>
@endpush
