@extends('admin.layouts.app')

@section('content')
    <div class="container-fluid">
        <h4 class="fw-bold py-3 mb-1 text-dark">Homepage CMS</h4>
        <p class="text-muted mb-3">
            Edit the text, links, and images rendered by the public homepage/landing pages. Changes save instantly —
            no deploy needed. Images you upload below are stored in S3 and served from the CDN.
        </p>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <form method="GET" class="form-inline mb-4">
            <label class="mr-2 mb-0">Page</label>
            <select name="page" class="form-control" onchange="this.form.submit()">
                @foreach ($pages as $option)
                    <option value="{{ $option }}" {{ $option === $page ? 'selected' : '' }}>{{ $option }}</option>
                @endforeach
            </select>
        </form>

        @forelse ($sections as $section)
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ $section->section_key }}</h5>
                    <span class="badge {{ $section->is_active ? 'badge-success' : 'badge-secondary' }}">
                        {{ $section->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.cms.update', $section) }}">
                        @csrf
                        @method('PUT')

                        <div class="form-group">
                            <label>Content (JSON)</label>
                            <textarea name="data" class="form-control" rows="10" spellcheck="false"
                                style="font-family: monospace; font-size: 12px;">{{ json_encode($section->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <div class="form-check">
                                    <input type="checkbox" name="is_active" value="1"
                                        class="form-check-input" id="active_{{ $section->id }}"
                                        {{ $section->is_active ? 'checked' : '' }}>
                                    <label class="form-check-label" for="active_{{ $section->id }}">Active</label>
                                </div>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Starts at (optional)</label>
                                <input type="datetime-local" name="starts_at" class="form-control"
                                    value="{{ optional($section->starts_at)->format('Y-m-d\TH:i') }}">
                            </div>
                            <div class="form-group col-md-4">
                                <label>Ends at (optional)</label>
                                <input type="datetime-local" name="ends_at" class="form-control"
                                    value="{{ optional($section->ends_at)->format('Y-m-d\TH:i') }}">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                    </form>

                    <hr>

                    <div class="cms-uploader" data-page="{{ $section->page }}" data-section="{{ $section->section_key }}">
                        <label class="small font-weight-bold d-block">Upload an image (stored on S3, served from the CDN)</label>
                        <div class="form-row align-items-center">
                            <div class="col-auto">
                                <input type="file" class="cms-upload-input" accept="image/*">
                            </div>
                            <div class="col-auto">
                                <button type="button" class="btn btn-outline-secondary btn-sm cms-upload-btn">Upload</button>
                            </div>
                        </div>
                        <div class="input-group input-group-sm mt-2 d-none cms-upload-result" style="max-width: 560px;">
                            <input type="text" class="form-control cms-upload-url" readonly>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary cms-upload-copy">Copy</button>
                            </div>
                        </div>
                        <small class="text-muted">Copy the URL above into the matching image field in the JSON, then Save.</small>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-muted">No sections found for "{{ $page }}" yet. Seed them via <code>CmsSectionSeeder</code>.</p>
        @endforelse
    </div>
@endsection

@section('script')
    <script>
        $(document).ready(function() {
            $('.cms-upload-btn').on('click', function() {
                const $wrap = $(this).closest('.cms-uploader');
                const $input = $wrap.find('.cms-upload-input')[0];
                const file = $input.files && $input.files[0];
                if (!file) {
                    alert('Choose an image file first.');
                    return;
                }

                const formData = new FormData();
                formData.append('image', file);
                formData.append('page', $wrap.data('page'));
                formData.append('section_key', $wrap.data('section'));
                formData.append('_token', "{{ csrf_token() }}");

                $.ajax({
                    url: "{{ route('admin.cms.upload-image') }}",
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                })
                    .done((res) => {
                        if (res.success) {
                            $wrap.find('.cms-upload-result').removeClass('d-none');
                            $wrap.find('.cms-upload-url').val(res.url);
                        }
                    })
                    .fail((xhr) => alert(xhr.responseJSON?.message || 'Upload failed'));
            });

            $('.cms-upload-copy').on('click', function() {
                const $urlInput = $(this).closest('.cms-uploader').find('.cms-upload-url')[0];
                $urlInput.select();
                navigator.clipboard?.writeText($urlInput.value);
            });
        });
    </script>
@endsection
