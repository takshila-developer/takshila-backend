@extends('admin.layouts.app')

@section('content')
    <div class="container-fluid">
        <h4 class="fw-bold py-3 mb-1 text-dark">Homepage CMS</h4>
        <p class="text-muted mb-3">
            Edit the text and images rendered by the public homepage, field by field — no JSON editing needed.
            Images show a live preview and upload straight to S3, served from the CDN. Uncheck "Active" to hide a
            section from the live site without deleting it. The panel on the right shows the live homepage and
            refreshes automatically whenever you save a section below.
        </p>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="row">
            <div class="col-lg-7">

        <form method="GET" class="form-inline mb-4">
            <label class="mr-2 mb-0">Page</label>
            <select name="page" class="form-control" onchange="this.form.submit()">
                @foreach ($pages as $option)
                    <option value="{{ $option }}" {{ $option === $page ? 'selected' : '' }}>{{ $option }}</option>
                @endforeach
            </select>
        </form>

        @forelse ($sections as $section)
            <div class="card mb-4 cms-section-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ \App\Support\CmsFormHelper::humanizeKey($section->section_key) }}</h5>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input cms-active-toggle" value="1"
                            id="active_{{ $section->id }}" form="cms-form-{{ $section->id }}" name="is_active"
                            {{ $section->is_active ? 'checked' : '' }}>
                        <label class="custom-control-label" for="active_{{ $section->id }}">
                            {{ $section->is_active ? 'Active' : 'Disabled' }}
                        </label>
                    </div>
                </div>
                <div class="card-body cms-section-body {{ $section->is_active ? '' : 'cms-section-disabled' }}">
                    <form method="POST" action="{{ route('admin.cms.update', $section) }}"
                        id="cms-form-{{ $section->id }}">
                        @csrf
                        @method('PUT')

                        @foreach ($section->data as $topKey => $topValue)
                            @continue($section->section_key === 'gift_edit' && $topKey === 'products')
                            @include('admin.pages.cms.partials.field', [
                                'name' => "data[{$topKey}]",
                                'label' => \App\Support\CmsFormHelper::humanizeKey((string) $topKey),
                                'value' => $topValue,
                                'sectionKey' => $section->section_key,
                                'path' => (string) $topKey,
                                'page' => $section->page,
                                'forceImage' => false,
                            ])
                        @endforeach

                        @if ($section->section_key === 'gift_edit')
                            <p class="small text-muted">
                                Gift products are shown live from the catalog (filtered by tab tag) and aren't
                                editable here.
                            </p>
                        @endif

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Starts at (optional)</label>
                                <input type="datetime-local" name="starts_at" class="form-control"
                                    value="{{ optional($section->starts_at)->format('Y-m-d\TH:i') }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label>Ends at (optional)</label>
                                <input type="datetime-local" name="ends_at" class="form-control"
                                    value="{{ optional($section->ends_at)->format('Y-m-d\TH:i') }}">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-muted">No sections found for "{{ $page }}" yet. Seed them via <code>CmsSectionSeeder</code>.</p>
        @endforelse
            </div>

            <div class="col-lg-5">
                <div class="sticky-top" style="top: 20px; z-index: 10;">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <strong>Live Preview</strong>
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-secondary active" data-preview-width="390">Mobile</button>
                                <button type="button" class="btn btn-outline-secondary" data-preview-width="100%">Desktop</button>
                            </div>
                        </div>
                        <div class="card-body p-2 text-center" style="background: #e9ecef;">
                            <div style="max-height: 78vh; overflow: auto; margin: 0 auto; border: 1px solid #ccc; background: #fff;" id="cms-preview-wrap">
                                <iframe id="cms-preview-frame" src="{{ $previewUrl }}" style="width: 390px; height: 2400px; border: 0; display: block;" title="Homepage live preview"></iframe>
                            </div>
                        </div>
                        <div class="card-footer d-flex justify-content-between align-items-center">
                            <small class="text-muted">Saving a section below refreshes this automatically.</small>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="cms-preview-refresh">Refresh now</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <style>
        .cms-section-disabled {
            opacity: .55;
        }

        .cms-row {
            position: relative;
        }
    </style>
    <script>
        $(document).ready(function() {
            let rowCounter = Date.now();

            // Dim a section's body immediately when toggled off, without waiting for save.
            $(document).on('change', '.cms-active-toggle', function() {
                const active = this.checked;
                $(this).closest('.cms-section-card').find('.cms-section-body')
                    .toggleClass('cms-section-disabled', !active);
                $(this).closest('.custom-switch').find('.custom-control-label')
                    .text(active ? 'Active' : 'Disabled');
            });

            // Generic repeatable list: clone the block's <template>, swap in a fresh index.
            $(document).on('click', '[data-add-row]', function() {
                const blockId = $(this).data('add-row');
                const template = document.getElementById(blockId + '_template');
                if (!template) return;
                const html = template.innerHTML.split('__INDEX__').join(String(rowCounter++));
                $('#' + blockId + '_rows').append(html);
            });

            $(document).on('click', '[data-remove-row]', function() {
                $(this).closest('[data-row]').remove();
            });

            $(document).on('input', '.cms-product-url', function() {
                $(this).closest('[data-row]').find('.cms-product-id').val('').prop('disabled', true);
            });

            // Per-field image upload (direct to S3, URL comes back already Bunny-CDN-prefixed).
            $(document).on('click', '.cms-image-upload-btn', function() {
                const $field = $(this).closest('.cms-image-field');
                const input = $field.find('.cms-image-input')[0];
                const file = input.files && input.files[0];
                if (!file) {
                    alert('Choose an image file first.');
                    return;
                }

                const formData = new FormData();
                formData.append('image', file);
                formData.append('page', $field.data('page'));
                formData.append('section_key', $field.data('section-key'));
                formData.append('_token', "{{ csrf_token() }}");

                const $status = $field.find('.cms-image-status');
                $status.text('Uploading…').removeClass('text-danger text-success');

                $.ajax({
                        url: "{{ route('admin.cms.upload-image') }}",
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                    })
                    .done((res) => {
                        if (res.success) {
                            $field.find('[data-image-preview]').attr('src', res.url).show();
                            $field.find('[data-image-url]').val(res.url);
                            $status.text('Uploaded ✓').addClass('text-success');
                        }
                    })
                    .fail((xhr) => {
                        $status.text(xhr.responseJSON?.message || 'Upload failed').addClass('text-danger');
                    });
            });

            // Live-preview the URL box too, in case someone pastes a URL instead of uploading.
            $(document).on('change', '[data-image-url]', function() {
                $(this).closest('.cms-image-field').find('[data-image-preview]')
                    .attr('src', this.value).toggle(!!this.value);
            });

            // Product-URL auto-fill for halloween/engagement/product_showcase product cards.
            $(document).on('click', '.cms-product-fetch-btn', function() {
                const $row = $(this).closest('[data-row]');
                const url = $row.find('.cms-product-url').val().trim();
                const $status = $row.find('.cms-product-fetch-status');
                if (!url) {
                    $status.text('Paste a product URL first.').removeClass('text-success').addClass('text-danger');
                    return;
                }

                $status.text('Looking up product…').removeClass('text-danger text-success');

                $.ajax({
                        url: "{{ route('admin.cms.resolve-product') }}",
                        type: 'POST',
                        data: {
                            url: url,
                            _token: "{{ csrf_token() }}"
                        },
                    })
                    .done((res) => {
                        if (res.success) {
                            const p = res.product;
                            $row.find('.cms-product-id').val(p.id).prop('disabled', false);
                            $row.find('.cms-product-name').val(p.name);
                            $row.find('.cms-product-price').val(p.price);
                            $row.find('.cms-product-detail').val(p.detail);
                            $row.find('.cms-product-badge').val(p.badge || '');
                            $row.find('[data-image-url]').val(p.image);
                            $row.find('[data-image-preview]').attr('src', p.image).show();
                            $status.text('Product loaded ✓').addClass('text-success');
                        }
                    })
                    .fail((xhr) => {
                        $status.text(xhr.responseJSON?.message || "Couldn't resolve that product URL.").addClass(
                            'text-danger');
                    });
            });

            // Live preview panel: cache-bust to force a fresh render, and toggle width to preview mobile vs desktop.
            const $previewFrame = $('#cms-preview-frame');
            const previewBaseSrc = $previewFrame.attr('src');

            function refreshPreview() {
                $previewFrame.attr('src', previewBaseSrc + '?ts=' + Date.now());
            }

            $('#cms-preview-refresh').on('click', refreshPreview);

            $('[data-preview-width]').on('click', function() {
                $('[data-preview-width]').removeClass('active');
                $(this).addClass('active');
                $previewFrame.css('width', $(this).data('preview-width'));
            });

            // A save redirects back to this same page with ?success — refresh the preview once on load
            // so it reflects the change immediately instead of waiting on an explicit click.
            @if (session('success'))
                refreshPreview();
            @endif
        });
    </script>
@endsection
