{{--
    Page-level fields for the blog create/edit form.
    The article editor edits title, description, author, cover, read time, left CTA, sources and citation in place,
    so those controls live in a hidden container: they are still submitted with the form, just not shown twice.
--}}
@php
    $publishedAtValue = old('published_at', $blog->published_at ? $blog->published_at->format('Y-m-d\TH:i') : '');
@endphp

<div id="blog-canvas-fields" hidden>
    <input type="text" name="title" value="{{ old('title', $blog->title) }}" maxlength="255">
    <textarea name="description" maxlength="5000">{{ old('description', $blog->description) }}</textarea>
    <input type="text" name="author_name" value="{{ old('author_name', $blog->author_name) }}" maxlength="255">
    <textarea name="author_about" maxlength="3000">{{ old('author_about', $blog->author_about) }}</textarea>
    <input type="file" name="author_image" accept="image/jpeg,image/png,image/gif,image/webp">
    <input type="text" name="read_time" value="{{ old('read_time', $blog->read_time) }}" maxlength="50">
    <input type="file" name="thumbnail" accept="image/jpeg,image/png,image/gif,image/webp">
    @include('admin.pages.blogs.partials.left-cta-section', ['blog' => $blog])
    @include('admin.pages.blogs.partials.article-layout-fields', ['blog' => $blog])
</div>

<div class="card border mb-3">
    <div class="card-header py-2">
        <strong class="text-dark">Publishing &amp; SEO</strong>
        <small class="text-muted d-block">Title, author, cover image, sources and CTAs are edited directly in the article above.</small>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 form-group">
                <label for="topic_id">Topic</label>
                <select name="topic_id" id="topic_id" class="form-control">
                    <option value="">No topic</option>
                    @foreach ($topics as $topic)
                        <option value="{{ $topic->id }}" {{ (string) old('topic_id', $blog->topic_id) === (string) $topic->id ? 'selected' : '' }}>
                            {{ $topic->title }}
                        </option>
                    @endforeach
                </select>
                <small class="text-muted">Manage topics from the Blog Topics page.</small>
            </div>
            <div class="col-md-6 form-group">
                <label class="d-block">Status</label>
                <div class="custom-control custom-switch">
                    <input type="checkbox" name="is_published" value="1" class="custom-control-input" id="is_published" {{ old('is_published', $blog->is_published) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="is_published">Published on the site</label>
                </div>
                <div class="mt-2" id="published_at_container" @if (! old('is_published', $blog->is_published)) style="display: none;" @endif>
                    <label for="published_at" class="small text-muted mb-1">Publish date (leave empty for now)</label>
                    <input type="datetime-local" name="published_at" id="published_at" class="form-control" value="{{ $publishedAtValue }}">
                </div>
            </div>
        </div>

        @if ($blog->exists)
            <div class="form-group">
                <label>URL slug</label>
                <input type="text" class="form-control" value="{{ $blog->slug }}" data-blog-slug disabled>
                <small class="text-muted">Generated from the title when the title changes.</small>
            </div>
        @endif

        <div class="row">
            <div class="col-md-6 form-group">
                <label for="meta_title">Meta title</label>
                <input type="text" name="meta_title" id="meta_title" class="form-control" value="{{ old('meta_title', $blog->meta_title) }}" maxlength="255" placeholder="Leave empty to use the article title">
            </div>
            <div class="col-md-6 form-group">
                <label for="canonical_url">Canonical URL</label>
                <input type="text" name="canonical_url" id="canonical_url" class="form-control" value="{{ old('canonical_url', $blog->canonical_url) }}" maxlength="500" inputmode="url" placeholder="https://takshila.co/blog/{{ $blog->slug ?: 'your-post-slug' }}">
                <small class="text-muted">Leave empty unless this article was first published somewhere else.</small>
            </div>
        </div>
        <div class="form-group mb-0">
            <label for="meta_description">Meta description</label>
            <textarea name="meta_description" id="meta_description" class="form-control" rows="2" maxlength="500" placeholder="Short summary for search results (max 500 characters)">{{ old('meta_description', $blog->meta_description) }}</textarea>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const published = document.getElementById('is_published');
    const container = document.getElementById('published_at_container');
    if (!published || !container) return;
    published.addEventListener('change', function () {
        container.style.display = published.checked ? '' : 'none';
    });
});
</script>
@endpush
