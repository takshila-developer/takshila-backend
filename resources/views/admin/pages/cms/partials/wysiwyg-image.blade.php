{{-- A real <img> (same classes the public page uses) with a hover "Change image" overlay that
     uploads straight to S3 and swaps the src + the hidden field the form submits.
     JS scopes lookups to the .cms-wimg wrapper: field names repeat across sections. --}}
@php
    // Local "/assets/..." paths are Next.js public-folder files — they live on the frontend
    // origin, not this Laravel admin's, so resolve them there for display purposes only.
    // The hidden field keeps the original (relative) value, unchanged, for saving.
    $displaySrc = $value && str_starts_with($value, '/')
        ? rtrim(config('services.frontend.url'), '/').$value
        : $value;
@endphp
<<<<<<< Updated upstream
<div class="{{ $wrapClass ?? 'relative inline-block' }} group/img">
    <img src="{{ $displaySrc ?: 'https://placehold.co/200x200?text=No+image' }}" alt="" class="{{ $imgClass }}">
=======
<div class="cms-wimg {{ $wrapClass ?? 'relative inline-block' }} group/img">
    <img src="{{ $displaySrc ?: 'https://placehold.co/200x200?text=No+image' }}" alt="" class="cms-wimg-preview {{ $imgClass }}">
>>>>>>> Stashed changes
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" class="cms-wimg-url">
    <label class="absolute inset-0 z-30 flex cursor-pointer items-center justify-center bg-black/0 opacity-0 transition-all group-hover/img:bg-black/40 group-hover/img:opacity-100">
        <span class="rounded-full bg-white px-2 py-1 text-[10px] font-semibold text-gray-900 shadow">Change image</span>
        <input type="file" accept="image/*" class="hidden cms-wimg-input" data-page="{{ $page }}" data-section-key="{{ $sectionKey }}">
    </label>
</div>
