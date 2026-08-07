@php
    $rootCategories = $rootCategories ?? [];
    $oldRootId = old('root_category_id', $selectedRootId ?? null);
    $oldSubtypeId = old('subtype_id', $selectedSubtypeId ?? null);
    $subtypeMap = $subtypeMap ?? [];
    $assetUrl = rtrim(env('ASSET_URL', ''), '/');
@endphp

<div class="card mb-4" id="product-category-section">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3 mb-md-0">
                <label for="root_category_id" class="form-label">Category <span class="text-danger">*</span></label>
                <select name="root_category_id" id="root_category_id" class="form-control category-select" required>
                    <option value="">Select category</option>
                    @foreach ($rootCategories as $root)
                        <option value="{{ $root['id'] }}"
                                data-slug="{{ $root['slug'] }}"
                                {{ (int) $oldRootId === (int) $root['id'] ? 'selected' : '' }}>
                            {{ $root['name'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6" id="subtype-field-wrap">
                <label for="subtype_id" class="form-label">
                    Sub category <span class="text-danger subtype-required-mark d-none">*</span>
                </label>
                <select name="subtype_id" id="subtype_id" class="form-control category-select" {{ $oldRootId ? '' : 'disabled' }}>
                    <option value="">Select sub category</option>
                </select>
            </div>
        </div>

        <input type="hidden" name="category_id" id="resolved_category_id" value="{{ old('category_id', $resolvedCategoryId ?? '') }}">
    </div>
</div>

@once
    @push('styles')
        <link href="{{ $assetUrl }}/dashboard/assets/plugins/select2/select2.min.css" rel="stylesheet">
        <style>
            #root_category_id + .select2-container,
            #subtype_id + .select2-container {
                width: 100% !important;
            }
        </style>
    @endpush
    @push('scripts')
        <script src="{{ $assetUrl }}/dashboard/assets/plugins/select2/select2.min.js"></script>
        <script>
        (function () {
            if (!window.jQuery) return;

            const subtypeMap = @json($subtypeMap);
            const initialRootId = @json($oldRootId);
            const initialSubtypeId = @json($oldSubtypeId);

            const $root = jQuery('#root_category_id');
            const $subtype = jQuery('#subtype_id');
            const $resolved = jQuery('#resolved_category_id');

            const select2Opts = {
                width: '100%',
                allowClear: true,
            };

            function initSelect2($el) {
                if ($el.hasClass('select2-hidden-accessible')) {
                    $el.select2('destroy');
                }
                $el.select2(select2Opts);
            }

            function rootSlug() {
                return $root.find('option:selected').data('slug') || '';
            }

            function syncResolvedCategoryId() {
                const subtypeVal = $subtype.val();
                const rootId = $root.val();
                $resolved.val(subtypeVal || rootId || '').trigger('input');
            }

            function setSubtypeRequired(required) {
                $subtype.prop('required', !!required);
                const mark = document.querySelector('.subtype-required-mark');
                if (mark) mark.classList.toggle('d-none', !required);
            }

            function syncListingPanels() {
                const slug = rootSlug();
                const hiddenListing = document.getElementById('listing_type_resolved');
                let listingType = '';
                if (slug) {
                    listingType = slug === 'jewellery' ? 'jewellery' : 'custom';
                }
                if (hiddenListing) {
                    hiddenListing.value = listingType;
                }
                if (typeof window.syncListingPanelsFromCategory === 'function') {
                    window.syncListingPanelsFromCategory(listingType);
                }
                if (typeof window.syncCustomProductTypeFromSubtype === 'function') {
                    window.syncCustomProductTypeFromSubtype();
                }
            }

            function fillSubtypes(rootId, selectedSubtypeId) {
                const list = subtypeMap[String(rootId)] || subtypeMap[rootId] || [];
                const hadSelect2 = $subtype.hasClass('select2-hidden-accessible');

                if (hadSelect2) {
                    $subtype.select2('destroy');
                }

                $subtype.empty().append(
                    jQuery('<option></option>').val('').text(
                        list.length === 0 && rootId ? 'No sub categories' : 'Select sub category'
                    )
                );

                list.forEach(function (st) {
                    $subtype.append(
                        jQuery('<option></option>')
                            .val(st.id)
                            .text(st.name)
                            .attr('data-slug', st.slug || '')
                    );
                });

                if (selectedSubtypeId) {
                    $subtype.val(String(selectedSubtypeId));
                } else {
                    $subtype.val('');
                }

                $subtype.prop('disabled', !rootId || list.length === 0);
                setSubtypeRequired(list.length > 0);

                initSelect2($subtype);
                syncResolvedCategoryId();
            }

            function onRootChange() {
                const rootId = $root.val();

                if (!rootId) {
                    if ($subtype.hasClass('select2-hidden-accessible')) {
                        $subtype.select2('destroy');
                    }
                    $subtype.empty()
                        .append(jQuery('<option></option>').val('').text('Select sub category'))
                        .prop('disabled', true);
                    setSubtypeRequired(false);
                    initSelect2($subtype);
                    $resolved.val('').trigger('input');
                    syncListingPanels();
                    return;
                }

                fillSubtypes(rootId, null);
                syncListingPanels();
            }

            initSelect2($root);

            $root.on('change select2:select select2:clear', onRootChange);

            $subtype.on('change select2:select select2:clear', function () {
                syncResolvedCategoryId();
                syncListingPanels();
                if (typeof window.syncJewelleryTypeFromSubtype === 'function') {
                    window.syncJewelleryTypeFromSubtype();
                }
            });

            if (initialRootId) {
                fillSubtypes(initialRootId, initialSubtypeId);
                syncListingPanels();
            } else {
                initSelect2($subtype);
            }
        })();
        </script>
    @endpush
@endonce
