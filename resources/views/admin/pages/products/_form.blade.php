@php
    $isEdit = isset($product) && $product;
    $meta = $meta ?? [];
    $jewelleryCategories = $jewelleryCategories ?? [];
    $activeListingType = old('listing_type', $listingType ?? '');
    $diamondShapes = ['Round', 'Princess', 'Emerald', 'Oval', 'Marquise', 'Cushion', 'Radiant', 'Pear', 'Asscher', 'Heart'];
    $jewelleryStoneType = old('stoneType', $meta['stoneType'] ?? 'diamond');
    $jewelleryShape = old('diamondShape', $meta['diamondShape'] ?? 'Round');
    $jewellerySideCarat = (float) old('sideStoneCarat', $meta['sideStoneCarat'] ?? 0);
    $jewelleryHasSideStones = $jewellerySideCarat > 0;
    $productMediaInput = old('product_media_input', $productMediaInput ?? 'image');
    $storyMediaInput = old('story_media_input', $storyMediaInput ?? 'image');
    $showListingPanel = in_array($activeListingType, ['jewellery', 'custom'], true);
@endphp

@include('admin.pages.products._category_picker')

<input type="hidden" name="listing_type" id="listing_type_resolved" value="{{ $activeListingType }}">

<div id="jewellery-subtype-radios" class="d-none">
    @foreach ($jewelleryCategories as $category)
        <input type="radio" class="jewellery-category-radio" data-slug="{{ $category['slug'] }}"
               value="{{ $category['id'] }}" {{ (int) old('category_id', $resolvedCategoryId ?? 0) === (int) $category['id'] ? 'checked' : '' }}>
    @endforeach
</div>

<div id="panel-listing" class="{{ $showListingPanel ? '' : 'd-none' }}">
    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-body py-4 px-4">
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

                    <div class="form-group mb-4">
                        <label for="product_name">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="product_name" class="form-control listing-field" required
                               value="{{ old('name', $isEdit ? $product->name : '') }}">
                    </div>

                    <div class="form-group mb-4">
                        <label for="product_description">Description <span class="text-danger listing-required-star">*</span></label>
                        <textarea name="description" id="product_description" rows="4" class="form-control listing-field">{{ old('description', $meta['description'] ?? '') }}</textarea>
                    </div>

                    <div id="jewellery-specs-section" class="{{ $activeListingType === 'jewellery' ? '' : 'd-none' }}">
                        @include('admin.pages.products._form_jewellery_specs')
                    </div>

                    <div id="custom-only-section" class="{{ $activeListingType === 'custom' ? '' : 'd-none' }}">
                        <input type="hidden" name="product_type" id="custom_product_type" class="custom-only-field"
                               value="{{ old('product_type', $isEdit ? ($product->resolvedProductTypeLabel() ?? '') : '') }}">

                        <div class="form-group mb-0">
                            <label for="custom_price">Price <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="price" id="custom_price" class="form-control custom-only-field"
                                   value="{{ old('price', $isEdit ? $product->price : '') }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-body py-4 px-4">
                    <h5 class="mb-4">Product story</h5>
                    <p class="text-muted small mb-3">Optional. Story and media are stored on the product. Publish to community also syncs to the profile feed when story or media is provided.</p>

                    @php
                        $storyContentTypes = config('story_content_types.types', []);
                        $storyContentType = old('story_content_type', $storyContentType ?? config('story_content_types.default', 'product_story'));
                    @endphp

                    <div class="form-group mb-4">
                        <label for="story_content_type">Content type</label>
                        <select name="story_content_type" id="story_content_type" class="form-control listing-field">
                            @foreach ($storyContentTypes as $value => $label)
                                <option value="{{ $value }}" {{ $storyContentType === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-4">
                        <label for="product_story">Story</label>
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

                    <div class="custom-control custom-checkbox custom-control-inline">
                        <input type="checkbox" class="custom-control-input listing-field" name="is_active" value="1" id="is_active"
                            {{ old('is_active', $isEdit ? $product->is_active : true) ? 'checked' : '' }}>
                        <label class="custom-control-label" for="is_active">Active</label>
                    </div>
                    <div class="custom-control custom-checkbox custom-control-inline">
                        <input type="checkbox" class="custom-control-input listing-field" name="is_community_uploaded" value="1" id="is_community_uploaded"
                            {{ old('is_community_uploaded', $isEdit ? $product->is_community_uploaded : false) ? 'checked' : '' }}>
                        <label class="custom-control-label" for="is_community_uploaded">Publish to community</label>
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
    const CHAIN = ['necklace', 'bracelet', 'anklet'];
    const isEdit = {{ $isEdit ? 'true' : 'false' }};

    function listingType() {
        const el = document.getElementById('listing_type_resolved');
        return el ? el.value : '';
    }

    window.syncListingPanelsFromCategory = function (type) {
        const hidden = document.getElementById('listing_type_resolved');
        if (hidden) hidden.value = type;
        syncListingPanels();
        if (type === 'jewellery' && typeof window.syncJewelleryTypeFromSubtype === 'function') {
            window.syncJewelleryTypeFromSubtype();
        }
    };

    function syncListingPanels() {
        const type = listingType();
        const isJewellery = type === 'jewellery';
        const isCustom = type === 'custom';
        const hasListing = isJewellery || isCustom;

        const panel = document.getElementById('panel-listing');
        if (panel) panel.classList.toggle('d-none', !hasListing);

        const jewellerySpecs = document.getElementById('jewellery-specs-section');
        const customOnly = document.getElementById('custom-only-section');
        if (jewellerySpecs) jewellerySpecs.classList.toggle('d-none', !isJewellery);
        if (customOnly) customOnly.classList.toggle('d-none', !isCustom);

        syncCustomProductType();

        const descStar = document.querySelector('.listing-required-star');
        const descField = document.getElementById('product_description');

        document.querySelectorAll('.listing-field').forEach(function (el) {
            el.disabled = !hasListing;
            if (el.id === 'product_name') {
                el.required = hasListing;
            } else if (el.id === 'product_description') {
                el.required = hasListing && isJewellery;
            } else if (el.type === 'file' && el.id === 'product_media') {
                const requireOnCreate = el.getAttribute('data-required-on-create') === '1';
                el.required = hasListing && requireOnCreate && !isEdit;
            } else if (el.classList.contains('product-media-input-radio')) {
                el.required = hasListing;
            }
        });

        if (descStar) descStar.classList.toggle('d-none', !isJewellery);
        if (descField && isCustom) descField.required = false;

        document.querySelectorAll('.jewellery-field').forEach(function (el) {
            el.disabled = !isJewellery;
        });

        document.querySelectorAll('.custom-only-field').forEach(function (el) {
            el.disabled = !isCustom;
            if (el.id === 'custom_price') el.required = isCustom;
        });

        syncProductMediaAccept();
        syncStoryMediaAccept();

        if (isJewellery && typeof window.syncJewelleryTypeFromSubtype === 'function') {
            window.syncJewelleryTypeFromSubtype();
        }
    }

    function syncCustomProductType() {
        const hidden = document.getElementById('custom_product_type');
        const subtype = document.getElementById('subtype_id');
        if (!hidden || !subtype || !subtype.value) return;
        hidden.value = (subtype.options[subtype.selectedIndex]?.text || '').trim();
    }

    window.syncCustomProductTypeFromSubtype = syncCustomProductType;

    function syncJewellerySubtypeRadio(categoryId) {
        document.querySelectorAll('.jewellery-category-radio').forEach(function (radio) {
            radio.checked = String(radio.value) === String(categoryId);
        });
    }

    function jewellerySubtypeSlug() {
        const subtype = document.getElementById('subtype_id');
        if (subtype && subtype.value) {
            const opt = subtype.options[subtype.selectedIndex];
            const fromSelect = opt && opt.getAttribute('data-slug');
            if (fromSelect) {
                return fromSelect;
            }
        }
        const el = document.querySelector('.jewellery-category-radio:checked');
        return el ? (el.getAttribute('data-slug') || '') : 'ring';
    }

    function syncJewelleryType() {
        if (listingType() !== 'jewellery') return;

        const resolved = document.getElementById('resolved_category_id');
        if (resolved && resolved.value) syncJewellerySubtypeRadio(resolved.value);

        const s = jewellerySubtypeSlug();
        document.getElementById('ring-size-group')?.classList.toggle('d-none', s !== 'ring');
        document.getElementById('weight-group')?.classList.toggle('d-none', s === 'ring');
        document.getElementById('length-group')?.classList.toggle('d-none', !CHAIN.includes(s));

        const metalType = document.querySelector('.jewellery-field[name="metalType"]:checked');
        const goldOptions = document.getElementById('gold-options');
        if (goldOptions) {
            goldOptions.classList.toggle('d-none', metalType && metalType.value === 'silver');
        }

        syncJewelleryCaratFields(s);
        syncJewelleryStoneOptions();
    }

    function syncJewelleryStoneOptions() {
        const stoneType = document.querySelector('.jewellery-stone-type:checked');
        const qualityGroup = document.getElementById('quality-group');
        if (!qualityGroup) return;
        qualityGroup.classList.toggle('d-none', !(stoneType && stoneType.value === 'diamond'));
    }

    function syncJewelleryCaratFields(slug) {
        const isRing = slug === 'ring';
        const centerLabel = document.getElementById('center-carat-label');
        const sideStonesWrap = document.getElementById('side-stones-wrap');
        const sideCaratWrap = document.getElementById('side-carat-wrap');
        const hasSideStones = document.getElementById('hasSideStones');
        const sideCarat = document.getElementById('sideStoneCarat');

        if (centerLabel) {
            centerLabel.textContent = isRing ? 'Center carat' : 'Total carat weight';
        }
        if (sideStonesWrap) sideStonesWrap.classList.toggle('d-none', !isRing);
        if (sideCaratWrap) sideCaratWrap.classList.toggle('d-none', !isRing);

        if (!isRing) {
            if (sideCarat) { sideCarat.value = '0'; sideCarat.disabled = true; }
            if (hasSideStones) hasSideStones.value = 'no';
        } else if (hasSideStones && sideCarat) {
            const showSide = hasSideStones.value === 'yes';
            sideCarat.disabled = !showSide;
            if (!showSide) sideCarat.value = '0';
        }
    }

    window.syncJewelleryTypeFromSubtype = syncJewelleryType;

    function syncMediaPair(kind) {
        const radio = document.querySelector('.' + kind + '-media-input-radio:checked');
        const file = document.getElementById(kind === 'product' ? 'product_media' : 'story_media');
        const hint = document.getElementById(kind + '-media-hint');
        if (!file) return;
        if (radio && radio.value === 'video') {
            file.accept = 'video/mp4,video/quicktime,video/webm,video/x-msvideo,.mp4,.mov,.webm,.avi';
            if (hint) hint.textContent = 'Videos only — up to 100MB each.';
        } else {
            file.accept = 'image/jpeg,image/png,image/jpg,image/gif,image/webp';
            if (hint) hint.textContent = 'Images only — up to 10MB each.';
        }
    }

    function syncProductMediaAccept() { syncMediaPair('product'); }
    function syncStoryMediaAccept() { syncMediaPair('story'); }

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

    document.getElementById('resolved_category_id')?.addEventListener('input', syncJewelleryType);
    document.querySelector('form')?.addEventListener('submit', function () {
        syncCustomProductType();
        const sideCarat = document.getElementById('sideStoneCarat');
        if (sideCarat && sideCarat.disabled) sideCarat.disabled = false;
        const slug = jewellerySubtypeSlug();
        if (slug && slug !== 'ring' && sideCarat) sideCarat.value = '0';
    });
    document.querySelectorAll('.jewellery-field[name="metalType"]').forEach(function (el) {
        el.addEventListener('change', syncJewelleryType);
    });
    document.querySelectorAll('.jewellery-stone-type').forEach(function (el) {
        el.addEventListener('change', syncJewelleryStoneOptions);
    });
    document.getElementById('hasSideStones')?.addEventListener('change', function () {
        syncJewelleryCaratFields(jewellerySubtypeSlug() || 'ring');
    });
    document.querySelectorAll('.product-media-input-radio').forEach(function (r) {
        r.addEventListener('change', function () {
            syncProductMediaAccept();
            clearMediaFiles('product_media');
        });
    });
    document.querySelectorAll('.story-media-input-radio').forEach(function (r) {
        r.addEventListener('change', function () {
            syncStoryMediaAccept();
            clearMediaFiles('story_media');
        });
    });

    initMediaFileChips('product_media');
    initMediaFileChips('story_media');

    syncListingPanels();
    syncJewelleryType();
    syncJewelleryStoneOptions();
    syncProductMediaAccept();
    syncStoryMediaAccept();
})();
</script>
@endpush
