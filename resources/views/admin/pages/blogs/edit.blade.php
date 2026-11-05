@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark"><span class="text-muted fw-light"></span>Edit Blog</h4>

        <!-- Basic Layout & Basic with Icons -->
        <div class="row">
            <!-- Basic Layout -->
            <div class="col-12">
                @if (session('success'))
                    <div class="alert alert-success" role="alert">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger" role="alert">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="card mb-4">
                    <div class="card-body">
                        <form id="blogForm" action="{{ route('admin.blogs.update', $blog->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label class="form-label">Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control" value="{{ old('title', $blog->title) }}" required>
                                @error('title')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Author Name</label>
                                <input type="text" name="author_name" class="form-control" value="{{ old('author_name', $blog->author_name) }}" maxlength="255">
                                @error('author_name')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Slug</label>
                                <input type="text" class="form-control" value="{{ $blog->slug }}" disabled>
                                <small class="text-muted">Slug is auto-generated from title</small>
                            </div>

                            <div class="card border mb-3">
                                <div class="card-header py-2">
                                    <strong class="text-dark">SEO</strong>
                                    <small class="text-muted d-block">Optional. Leave blank to use defaults from the blog title/URL.</small>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Meta Title</label>
                                        <input type="text" name="meta_title" class="form-control" value="{{ old('meta_title', $blog->meta_title) }}" maxlength="255" placeholder="Custom title tag for Google">
                                        @error('meta_title')
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Meta Description</label>
                                        <textarea name="meta_description" class="form-control" rows="3" maxlength="500" placeholder="Short summary for search results (max 500 chars)">{{ old('meta_description', $blog->meta_description) }}</textarea>
                                        @error('meta_description')
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label">Canonical URL</label>
                                        <input type="url" name="canonical_url" class="form-control" value="{{ old('canonical_url', $blog->canonical_url) }}" maxlength="500" placeholder="https://takshila.co/blogs/{{ $blog->slug }}">
                                        <small class="text-muted">Leave blank to use https://takshila.co/blogs/{{ $blog->slug }}</small>
                                        @error('canonical_url')
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Content <span class="text-danger">*</span></label>
                                <textarea name="content" class="form-control" rows="10" required>{{ old('content', $blog->content) }}</textarea>
                                @error('content')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Current Thumbnail</label>
                                @if($thumbnailUrl)
                                    <div class="mb-2">
                                        <img src="{{ $thumbnailUrl }}" alt="Current Thumbnail" class="img-thumbnail" style="max-width: 200px;">
                                    </div>
                                @else
                                    <p class="text-muted">No thumbnail uploaded</p>
                                @endif
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Change Thumbnail</label>
                                <input type="file" name="thumbnail" class="form-control" accept="image/*">
                                @error('thumbnail')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Leave empty to keep current thumbnail. Max size: 2MB. Allowed formats: JPEG, PNG, JPG, GIF</small>
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="is_published" value="1" class="form-check-input" id="is_published" {{ old('is_published', $blog->is_published) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_published">
                                        Publish Blog
                                    </label>
                                </div>
                            </div>

                            <div class="mb-3" id="published_at_container">
                                <label class="form-label">Published At</label>
                                <input type="datetime-local" name="published_at" class="form-control" value="{{ old('published_at', $blog->published_at ? $blog->published_at->format('Y-m-d\TH:i') : '') }}">
                                @error('published_at')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="row mt-4">
                                <div class="col-sm-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="mdi mdi-content-save me-1"></i> Update Blog
                                    </button>
                                    <a href="{{ route('admin.blogs.show', $blog->id) }}" class="btn btn-outline-primary me-2">
                                        <i class="mdi mdi-eye me-1"></i> View
                                    </a>
                                    <a href="{{ route('admin.blogs.index') }}" class="btn btn-outline-secondary ms-2">
                                        <i class="mdi mdi-arrow-left me-1"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(document).ready(function() {
            // Show/hide published_at field based on is_published checkbox
            $('#is_published').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#published_at_container').show();
                } else {
                    $('#published_at_container').hide();
                }
            });

            // Trigger on page load if checkbox is already checked
            if ($('#is_published').is(':checked')) {
                $('#published_at_container').show();
            } else {
                $('#published_at_container').hide();
            }

            // Client-side guards: block oversized submissions before they hit the
            // server (mirrors validation limits and prevents 413 Content Too Large).
            $('#blogForm').on('submit', function(e) {
                var MAX_THUMBNAIL_BYTES = 2 * 1024 * 1024; // 2MB — matches validation max:2048
                var MAX_CONTENT_BYTES = 5 * 1024 * 1024;   // 5MB

                var thumbnailInput = document.querySelector('#blogForm input[name="thumbnail"]');
                if (thumbnailInput && thumbnailInput.files.length && thumbnailInput.files[0].size > MAX_THUMBNAIL_BYTES) {
                    e.preventDefault();
                    window.alert('Thumbnail is too large. Please choose an image of 2MB or less.');
                    return;
                }

                var content = document.querySelector('#blogForm textarea[name="content"]');
                if (content && new Blob([content.value]).size > MAX_CONTENT_BYTES) {
                    e.preventDefault();
                    window.alert('The content is too large. Please reduce its size or remove embedded (base64) images.');
                }
            });
        });
    </script>
@endsection

