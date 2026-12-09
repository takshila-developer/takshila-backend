{{-- A real media preview with a hover "Change image/media" overlay that uploads straight to S3
     and swaps the src + the hidden field the form submits.
     JS scopes lookups to the .cms-wimg wrapper: field names repeat across sections. --}}
@php
    // Local "/assets/..." paths are Next.js public-folder files — they live on the frontend
    // origin, not this Laravel admin's, so resolve them there for display purposes only.
    // The hidden field keeps the original (relative) value, unchanged, for saving.
    $displaySrc = $value && str_starts_with($value, '/')
        ? rtrim(config('services.frontend.url'), '/').$value
        : $value;
    $extension = strtolower(pathinfo(parse_url((string) $value, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
    $isVideo = in_array($extension, ['mp4', 'mov', 'webm'], true);
    $allowVideo = ($sectionKey ?? '') === 'hero' || ($allowVideo ?? false);
@endphp
<div class="cms-wimg {{ $wrapClass ?? 'relative inline-block' }} group/img">
    <img src="{{ $displaySrc ?: 'https://placehold.co/200x200?text=No+image' }}" alt="" class="cms-wimg-preview {{ $imgClass }} {{ $isVideo ? 'hidden' : '' }}">
    @if ($allowVideo)
        <video @if ($isVideo) src="{{ $displaySrc }}" @endif muted autoplay loop playsinline class="cms-wimg-video-preview {{ $imgClass }} {{ $isVideo ? '' : 'hidden' }}"></video>
    @endif
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" class="cms-wimg-url">
    <label class="absolute inset-0 z-30 flex cursor-pointer items-center justify-center bg-black/0 opacity-0 transition-all group-hover/img:bg-black/40 group-hover/img:opacity-100">
        <span class="rounded-full bg-white px-2 py-1 text-[10px] font-semibold text-gray-900 shadow">{{ $allowVideo ? 'Change media' : 'Change image' }}</span>
        <input type="file" accept="{{ $allowVideo ? 'image/*,video/mp4,video/webm,video/quicktime' : 'image/*' }}" class="hidden cms-wimg-input" data-page="{{ $page }}" data-section-key="{{ $sectionKey }}">
    </label>
</div>
