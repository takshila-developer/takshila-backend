<div class="mb-3">
    <label class="form-label">About the Author</label>
    <textarea name="author_about" class="form-control" rows="3" maxlength="3000">{{ old('author_about', $blog->author_about) }}</textarea>
    @error('author_about')
        <div class="text-danger">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label">Author Image</label>
    @if ($authorImageUrl ?? false)
        <div class="mb-2">
            <img src="{{ $authorImageUrl }}" alt="Current author" class="img-thumbnail" style="max-width: 120px; max-height: 120px;">
        </div>
    @endif
    <input type="file" name="author_image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
    <small class="text-muted">Optional. JPEG, PNG, GIF, or WebP; maximum 2MB.</small>
    @error('author_image')
        <div class="text-danger">{{ $message }}</div>
    @enderror
</div>
