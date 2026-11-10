{{-- Single image field: live preview + direct-to-S3/Bunny-CDN upload. Reused standalone and inside product rows. --}}
<div class="cms-image-field" data-page="{{ $page }}" data-section-key="{{ $sectionKey }}">
    @isset($label)
        <label class="small font-weight-bold d-block">{{ $label }}</label>
    @endisset
    <div class="d-flex align-items-center mb-2" style="gap: 10px;">
        <img src="{{ $value ?: '' }}" data-image-preview class="border rounded bg-light"
            style="width: 72px; height: 72px; object-fit: cover; {{ $value ? '' : 'display:none;' }}"
            onerror="this.style.display='none'" alt="">
        <input type="text" class="form-control form-control-sm" name="{{ $name }}" value="{{ $value ?? '' }}"
            data-image-url placeholder="Image URL" style="max-width: 320px;">
    </div>
    <div class="d-flex align-items-center" style="gap: 10px;">
        <input type="file" accept="image/*" class="form-control-file form-control-sm cms-image-input" style="max-width: 220px;">
        <button type="button" class="btn btn-sm btn-outline-secondary cms-image-upload-btn">Upload new image</button>
        <span class="small cms-image-status"></span>
    </div>
</div>
