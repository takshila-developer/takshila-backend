@php
    $banner = $section->data;
    $heroImage = $banner['heroImage'] ?? '';
    $heroVideo = $banner['heroVideo'] ?? '';
@endphp
@include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $section, 'label' => 'Engagement rings banner'])
<form id="form-{{ $section->id }}" method="POST" action="{{ route('admin.cms.update', $section) }}">
    @csrf @method('PUT')
    <section class="relative isolate flex min-h-[420px] w-full items-center justify-center overflow-hidden bg-[#2B1016] px-4 py-16 text-center text-[#F5EFE7]">
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_55%_35%,#7A443B,#2B1016_70%)]"></div>
        @if ($heroImage)
            <img src="{{ $heroImage }}" data-banner-image alt="" class="absolute inset-0 h-full w-full object-cover object-center">
        @else
            <img src="" data-banner-image alt="" class="absolute inset-0 hidden h-full w-full object-cover object-center">
        @endif
        @if ($heroVideo)
            <video src="{{ $heroVideo }}" data-banner-video autoplay muted loop playsinline class="absolute inset-0 h-full w-full object-cover object-center"></video>
        @else
            <video data-banner-video muted autoplay loop playsinline class="absolute inset-0 hidden h-full w-full object-cover object-center"></video>
        @endif
        <div class="absolute inset-0 bg-[linear-gradient(180deg,rgba(24,9,13,0.28)_0%,rgba(24,9,13,0.58)_100%)]"></div>
        <div class="absolute right-4 top-4 z-20 flex items-center gap-2 rounded bg-[#1B1012]/75 p-2 text-left">
            <div>
                <span class="mb-1 block text-[9px] uppercase tracking-wide text-white">Image</span>
                @include('admin.pages.cms.partials.wysiwyg-image', [
                    'name' => 'data[heroImage]',
                    'value' => $heroImage,
                    'imgClass' => 'h-10 w-10 rounded object-cover',
                    'page' => $page,
                    'sectionKey' => \App\Models\CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER,
                ])
            </div>
            <div>
                <span class="mb-1 block text-[9px] uppercase tracking-wide text-white">Video</span>
                @include('admin.pages.cms.partials.wysiwyg-image', [
                    'name' => 'data[heroVideo]',
                    'value' => $heroVideo,
                    'imgClass' => 'h-10 w-10 rounded object-cover',
                    'page' => $page,
                    'sectionKey' => \App\Models\CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER,
                    'allowVideo' => true,
                ])
            </div>
        </div>
        <div class="relative z-10 flex w-full max-w-3xl flex-col items-center">
            <input type="text" name="data[eyebrow]" value="{{ $banner['eyebrow'] ?? '' }}" class="cms-edit bg-transparent text-center font-afacad text-xs font-semibold uppercase tracking-[2.4px] text-[#C09435]">
            <input type="text" name="data[heading]" value="{{ $banner['heading'] ?? '' }}" class="cms-edit mt-2 w-full bg-transparent text-center font-cormorant text-5xl font-medium leading-none text-[#F5EFE7] md:text-7xl">
            <div class="mt-6 flex flex-wrap items-center justify-center gap-6">
                <div class="flex flex-col gap-1">
                    <input type="text" name="data[designCtaLabel]" value="{{ $banner['designCtaLabel'] ?? '' }}" class="cms-edit rounded bg-[#C09435] px-5 py-3 text-center font-semibold uppercase tracking-widest text-white">
                    <input type="text" name="data[designCtaHref]" value="{{ $banner['designCtaHref'] ?? '' }}" class="cms-edit bg-transparent text-center text-xs text-white/80">
                </div>
                <div class="flex flex-col gap-1">
                    <input type="text" name="data[shopCtaLabel]" value="{{ $banner['shopCtaLabel'] ?? '' }}" class="cms-edit bg-transparent text-center font-semibold uppercase tracking-widest text-[#F5EFE7]">
                    <input type="text" name="data[shopCtaHref]" value="{{ $banner['shopCtaHref'] ?? '' }}" class="cms-edit bg-transparent text-center text-xs text-white/80">
                </div>
            </div>
            <p class="mt-6 text-[10px] uppercase tracking-wider text-white/70">Upload banner image or video using the controls above</p>
        </div>
    </section>
</form>
