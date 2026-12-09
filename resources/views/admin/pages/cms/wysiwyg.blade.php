@php
    use App\Support\CmsFormHelper;
    $byKey = $sections->keyBy('section_key');
    $hc = fn (string $key) => ($byKey[$key]->data ?? []);
    $promoSection = $byKey['promo_banner'] ?? null;
    $navSection = $byKey['nav_links'] ?? null;
    $heroSection = $byKey['hero'] ?? null;
    $trustSection = $byKey['trust_strip'] ?? null;
    $promptSection = $byKey['prompt_studio'] ?? null;
    $categoriesSection = $byKey['categories'] ?? null;
    $halloweenSection = $byKey['halloween'] ?? null;
    $giftEditSection = $byKey['gift_edit'] ?? null;
    $compareSection = $byKey['compare_cards'] ?? null;
    $reviewSection = $byKey['review'] ?? null;
    $carouselSection = $byKey['experience_carousel'] ?? null;
    $engagementSection = $byKey['engagement'] ?? null;
    $engagementRingsBannerSection = $byKey[\App\Models\CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER] ?? null;
    $christmasLookbookSection = $byKey[\App\Models\CmsSection::SECTION_CHRISTMAS_LOOKBOOK] ?? null;
    $showcaseSection = $byKey['product_showcase'] ?? null;
    $pressSection = $byKey['press_community'] ?? null;
    $techSection = $byKey['technology_strip'] ?? null;
    $footerSection = $byKey['footer'] ?? null;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Homepage CMS — {{ $page }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Afacad+Flux:wght@400;500;600;700&family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400;1,500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    screens: { desktop: '1440px' },
                },
            },
        };
    </script>
    <style>
        html, body { font-family: 'Afacad Flux', sans-serif; }
        .font-afacad { font-family: 'Afacad Flux', sans-serif; }
        .font-cormorant { font-family: 'Cormorant Garamond', serif; }
        .no-scrollbar { scrollbar-width: none; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .animate-cauldron-float { animation: cauldron-float 4s ease-in-out infinite; }
        @keyframes cauldron-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-4px); } }
        .animate-cms-marquee { animation: cms-marquee 30s linear infinite; }
        @keyframes cms-marquee { to { transform: translateX(-50%); } }
        @media (prefers-reduced-motion: reduce) { .animate-cms-marquee { animation: none; } }

        /* Editable text affordance: invisible until the content manager interacts with it. */
        .cms-edit { background: transparent; border: 1px dashed transparent; border-radius: 4px; padding: 1px 3px; margin: -1px -3px; }
        .cms-edit:hover { border-color: rgba(192, 148, 53, .6); }
        .cms-edit:focus { outline: none; border-color: #C09435; background: rgba(192, 148, 53, .06); }

        .cms-bar { background: #1f2430; color: #fff; }
        .cms-bar input[type="checkbox"] { accent-color: #C09435; }
        .cms-admin-toolbar { background: #1f2430; }
    </style>
</head>
<body class="bg-[#F5EFE7]">

    {{-- Admin chrome: deliberately NOT styled like the homepage, so it's obviously the editor shell. --}}
    <div class="cms-admin-toolbar sticky top-0 z-[2000] flex items-center justify-between px-4 py-2 text-sm text-white shadow">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.dashboard') }}" class="text-gray-300 hover:text-white">&larr; Admin</a>
            <strong>Homepage CMS (visual editor)</strong>
        </div>
        <form method="GET" class="flex items-center gap-2">
            <label class="text-gray-300">Page</label>
            <select name="page" onchange="this.form.submit()" class="rounded bg-gray-700 px-2 py-1 text-white">
                @foreach ($pages as $option)
                    <option value="{{ $option }}" {{ $option === $page ? 'selected' : '' }}>{{ $option }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @if (session('success'))
        <div class="bg-green-600 px-4 py-2 text-center text-sm text-white">{{ session('success') }}</div>
    @endif

    @if ($sections->isEmpty())
        <div class="mx-auto my-10 max-w-xl rounded border border-yellow-400 bg-yellow-50 p-6 text-sm text-gray-800">
            <p class="font-semibold">No CMS sections found for page "{{ $page }}" on this environment.</p>
            <p class="mt-2">This page renders one block per <code>cms_sections</code> database row, so an empty
                table means nothing below the toolbar will show. Seed the defaults with:</p>
            <pre class="mt-2 overflow-x-auto rounded bg-gray-900 p-3 text-xs text-green-300">php artisan db:seed --class=CmsSectionSeeder</pre>
        </div>
    @endif

    <div class="min-h-screen bg-[#F5EFE7] font-afacad">

        {{-- ================= PROMO BANNER ================= --}}
        @if ($promoSection)
            <div class="cms-bar flex items-center justify-between px-4 py-1 text-[10px] font-semibold uppercase tracking-wide">
                <span>Promo banner</span>
                <div class="flex items-center gap-3">
                    <label class="flex items-center gap-1.5 font-normal normal-case"><input type="checkbox" form="form-{{ $promoSection->id }}" name="is_active" value="1" {{ $promoSection->is_active ? 'checked' : '' }}> Active</label>
                    <button type="submit" form="form-{{ $promoSection->id }}" class="rounded bg-[#C09435] px-2 py-0.5 text-white hover:bg-[#A87A2C]">Save</button>
                </div>
            </div>
            <form id="form-{{ $promoSection->id }}" method="POST" action="{{ route('admin.cms.update', $promoSection) }}">
                @csrf @method('PUT')
                @php
                    $promo = $promoSection->data;
                @endphp
                <div class="relative h-[34px] z-[1400] bg-[#2B1016] px-4 py-2 text-center text-[10px] font-medium uppercase tracking-[1.4px] text-[#FAF8F4] sm:text-xs sm:tracking-[2px]">
                    <input type="text" name="data[message]" value="{{ $promo['message'] ?? '' }}" class="cms-edit w-full bg-transparent text-center text-inherit">
                </div>
            </form>
        @endif

        {{-- ================= NAV ================= --}}
        @if ($navSection)
            @php
                $nav = $navSection->data;
            @endphp
            <div class="cms-bar flex items-center justify-between px-4 py-1 text-[10px] font-semibold uppercase tracking-wide">
                <span>Navigation</span>
                <div class="flex items-center gap-3">
                    <label class="flex items-center gap-1.5 font-normal normal-case"><input type="checkbox" form="form-{{ $navSection->id }}" name="is_active" value="1" {{ $navSection->is_active ? 'checked' : '' }}> Active</label>
                    <button type="submit" form="form-{{ $navSection->id }}" class="rounded bg-[#C09435] px-2 py-0.5 text-white hover:bg-[#A87A2C]">Save</button>
                </div>
            </div>
            <form id="form-{{ $navSection->id }}" method="POST" action="{{ route('admin.cms.update', $navSection) }}">
                @csrf @method('PUT')
                <header class="border-b border-[#EADFD3] bg-[#F5EFE7]">
                    <div class="mx-[56px] flex h-[80px] items-center gap-4">
                        @include('admin.pages.cms.partials.wysiwyg-image', ['name' => 'data[logo_image]', 'value' => $nav['logo_image'] ?? '', 'imgClass' => 'h-10 w-[118px] object-contain', 'page' => $page, 'sectionKey' => 'nav_links'])
                        <nav class="flex flex-1 flex-wrap items-center justify-center gap-5">
                            @php
                                $navItems = $nav['items'] ?? [];
                            @endphp
                            <div id="nav_items_rows" class="flex flex-wrap items-center justify-center gap-5">
                                @foreach ($navItems as $i => $item)
                                    <div data-row class="flex items-center gap-1 font-afacad text-[14px] font-medium uppercase tracking-[1.5px] text-[#2B1016]">
                                        <input type="text" name="data[items][{{ $i }}][label]" value="{{ $item['label'] ?? '' }}" class="cms-edit w-28 bg-transparent text-center">
                                        <span class="text-[10px] text-[#7A5D63]">→</span>
                                        <input type="text" name="data[items][{{ $i }}][href]" value="{{ $item['href'] ?? '' }}" class="cms-edit w-24 bg-transparent text-[11px] normal-case text-[#7A5D63]">
                                        <button type="button" data-remove-row class="text-red-500">&times;</button>
                                    </div>
                                @endforeach
                            </div>
                            <template id="nav_items_template">
                                <div data-row class="flex items-center gap-1 font-afacad text-[14px] font-medium uppercase tracking-[1.5px] text-[#2B1016]">
                                    <input type="text" name="data[items][__INDEX__][label]" value="" class="cms-edit w-28 bg-transparent text-center">
                                    <span class="text-[10px] text-[#7A5D63]">→</span>
                                    <input type="text" name="data[items][__INDEX__][href]" value="" class="cms-edit w-24 bg-transparent text-[11px] normal-case text-[#7A5D63]">
                                    <button type="button" data-remove-row class="text-red-500">&times;</button>
                                </div>
                            </template>
                            <button type="button" data-add-row="nav_items" class="rounded-full border border-[#2B1016] px-2 py-0.5 text-[10px] normal-case">+ Add link</button>
                        </nav>
                        <div class="ml-auto flex items-center gap-2">
                            <span class="rounded-full bg-[#C09435] px-4 py-2 font-afacad text-[12px] font-semibold uppercase tracking-[1.4px] text-white">
                                <input type="text" name="data[upload_design_label]" value="{{ $nav['upload_design_label'] ?? '' }}" class="cms-edit bg-transparent text-white">
                            </span>
                        </div>
                    </div>
                </header>
            </form>
        @endif

        {{-- ================= HERO ================= --}}
        @if ($heroSection)
            @php
                $hero = $heroSection->data;
                $heroMedia = array_key_exists('hero_media', $hero)
                    ? $hero['hero_media']
                    : (($hero['heroVideo'] ?? '') ?: (($hero['heroImage'] ?? '') ?: ($hero['image'] ?? '')));
                $heroMedia = is_string($heroMedia) ? $heroMedia : '';
                $heroMediaExtension = strtolower(pathinfo(parse_url($heroMedia, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
                $heroMediaIsVideo = in_array($heroMediaExtension, ['mp4', 'mov', 'webm'], true);
                $heroMediaDisplay = $heroMedia && str_starts_with($heroMedia, '/')
                    ? rtrim(config('services.frontend.url'), '/').$heroMedia
                    : $heroMedia;
                $heroHeadingLine = $hero['heroHeadingLine']
                    ?? trim(($hero['heading_line1'] ?? '').' '.($hero['heading_line2'] ?? ''));
                $heroPrimaryCta = $hero['heroPrimaryCta'] ?? $hero['primary_cta'] ?? [];
                $heroSecondaryCta = $hero['heroSecondaryCta'] ?? $hero['secondary_cta'] ?? [];
                $heroMarquee = $hero['heroMarquee'] ?? collect($trustSection?->data['items'] ?? [])
                    ->map(fn ($item) => is_array($item) ? ($item['title'] ?? '') : $item)
                    ->filter()
                    ->values()
                    ->all();
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $heroSection, 'label' => 'Hero'])
            <form id="form-{{ $heroSection->id }}" method="POST" action="{{ route('admin.cms.update', $heroSection) }}">
                @csrf @method('PUT')
                <div class="flex flex-wrap items-center gap-4 bg-[#21191A] px-4 py-3 text-white">
                    <span class="text-[10px] font-semibold uppercase tracking-wide text-gray-300">Hero image or video</span>
                    @include('admin.pages.cms.partials.wysiwyg-image', ['name' => 'data[hero_media]', 'value' => $heroMedia, 'imgClass' => 'h-14 w-24 object-cover', 'page' => $page, 'sectionKey' => 'hero'])
                </div>
                <section class="relative flex h-[560px] items-end justify-center overflow-hidden bg-[#2B1016] px-5 pb-14 sm:h-[640px] desktop:h-[900px] desktop:pb-[110px]">
                    <img @if ($heroMediaDisplay && ! $heroMediaIsVideo) src="{{ $heroMediaDisplay }}" @endif alt="" data-hero-image-preview class="absolute inset-0 h-full w-full object-cover object-center {{ $heroMediaDisplay && ! $heroMediaIsVideo ? '' : 'hidden' }}">
                    <video @if ($heroMediaDisplay && $heroMediaIsVideo) src="{{ $heroMediaDisplay }}" @endif data-hero-video-preview autoplay muted loop playsinline preload="metadata" aria-hidden="true" class="absolute inset-0 h-full w-full object-cover object-center {{ $heroMediaDisplay && $heroMediaIsVideo ? '' : 'hidden' }}"></video>
                    <span aria-hidden="true" class="absolute inset-0 bg-[linear-gradient(rgba(20,15,13,0)_45%,rgba(20,15,13,0.6)_100%)]"></span>
                    <div class="relative z-10 flex w-full flex-col items-center text-center text-[#F5EFE7]">
                        <input type="text" name="data[heroEyebrow]" value="{{ $hero['heroEyebrow'] ?? $hero['eyebrow'] ?? '' }}" class="cms-edit w-full bg-transparent text-center font-afacad text-[13px] font-semibold uppercase leading-[1.2] tracking-[2.6px] text-[#C09435]">
                        <h1 class="mt-5 w-full max-w-[900px] font-cormorant text-balance text-[clamp(36px,6vw,80px)] font-medium leading-[1.1] text-[#F5EFE7]">
                            <input type="text" name="data[heroHeadingLine]" value="{{ $heroHeadingLine }}" class="cms-edit w-full bg-transparent text-center">
                        </h1>
                        <textarea name="data[heroSubcopy]" class="cms-edit cms-autogrow mt-[14px] w-full max-w-[460px] resize-none bg-transparent text-center font-afacad text-base font-normal leading-6 text-[#F5EFE7]" rows="2">{{ $hero['heroSubcopy'] ?? $hero['subcopy'] ?? '' }}</textarea>
                        <div class="mt-7 flex w-full flex-col items-center gap-5 desktop:w-auto desktop:flex-row desktop:gap-7">
                            <span class="flex w-full items-center justify-center gap-[10px] rounded-[5px] bg-[#C09435] px-5 py-[19px] font-montserrat text-[13px] font-semibold uppercase leading-[1.2] tracking-[2.08px] text-white sm:w-auto">
                                <input type="text" name="data[heroPrimaryCta][label]" value="{{ $heroPrimaryCta['label'] ?? '' }}" class="cms-edit bg-transparent text-center text-white">
                                <input type="text" name="data[heroPrimaryCta][href]" value="{{ $heroPrimaryCta['href'] ?? '' }}" class="cms-edit w-28 bg-transparent text-center text-[10px] normal-case text-white" aria-label="Primary CTA destination">
                            </span>
                            <span class="border-b border-[#F5EFE7] pb-1 font-afacad text-[14px] font-medium uppercase tracking-[2.52px] text-[#F5EFE7]">
                                <input type="text" name="data[heroSecondaryCta][label]" value="{{ $heroSecondaryCta['label'] ?? '' }}" class="cms-edit bg-transparent text-center text-[#F5EFE7]">
                                <input type="text" name="data[heroSecondaryCta][href]" value="{{ $heroSecondaryCta['href'] ?? '/shop' }}" class="cms-edit ml-2 w-24 bg-transparent text-center text-[10px] normal-case text-[#F5EFE7]" aria-label="Secondary CTA destination">
                            </span>
                        </div>
                    </div>
                </section>
                <section aria-label="Why Takshila" class="relative flex h-12 items-center overflow-hidden bg-[#2B1016] desktop:h-[58px]">
                    @php
                        $heroMarquee = is_array($heroMarquee) ? array_values($heroMarquee) : [];
                    @endphp
                    <div class="flex w-max animate-cms-marquee">
                        @foreach ([false, true] as $copy)
                            <ul @if ($copy) aria-hidden="true" @else id="hero_marquee_rows" @endif class="flex min-w-full shrink-0 items-center justify-around gap-[22px] pr-[22px] desktop:gap-7 desktop:pr-7">
                                @foreach ($heroMarquee as $i => $item)
                                    <li @if (! $copy) data-row @endif class="flex shrink-0 items-center gap-[22px] whitespace-nowrap font-afacad text-xs font-semibold uppercase leading-3 tracking-[1.6px] text-[#F5EFE7] desktop:gap-7 desktop:text-[14px] desktop:leading-[14px] desktop:tracking-[2px]">
                                        @if ($copy)
                                            <span>{{ is_array($item) ? ($item['title'] ?? '') : $item }}</span>
                                        @else
                                            <input type="text" name="data[heroMarquee][{{ $i }}]" value="{{ is_array($item) ? ($item['title'] ?? '') : $item }}" class="cms-edit min-w-20 bg-transparent text-center">
                                            <button type="button" data-remove-row class="text-red-300" aria-label="Remove marquee item">&times;</button>
                                        @endif
                                        <span aria-hidden="true" class="flex h-3 w-3 shrink-0 items-center justify-center text-[#C09435]">
                                            <svg width="12" height="12" viewBox="0 0 12 12" fill="currentColor"><path d="M6 0l1.4 4.6L12 6 7.4 7.4 6 12 4.6 7.4 0 6l4.6-1.4z" /></svg>
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endforeach
                    </div>
                    <button type="button" data-add-row="hero_marquee" class="absolute right-3 z-20 rounded-full border border-white/60 bg-[#2B1016] px-2 py-1 text-[10px] text-white">+ Add item</button>
                </section>
                <template id="hero_marquee_template">
                    <li data-row class="flex shrink-0 items-center gap-[22px] whitespace-nowrap font-afacad text-xs font-semibold uppercase leading-3 tracking-[1.6px] text-[#F5EFE7] desktop:gap-7 desktop:text-[14px] desktop:leading-[14px] desktop:tracking-[2px]">
                        <input type="text" name="data[heroMarquee][__INDEX__]" value="" class="cms-edit min-w-20 bg-transparent text-center">
                        <button type="button" data-remove-row class="text-red-300" aria-label="Remove marquee item">&times;</button>
                    </li>
                </template>
            </form>
        @endif

        @if ($trustSection && $page !== \App\Models\CmsSection::PAGE_NEW_HOME)
            @php
                $trust = $trustSection->data['items'] ?? [];
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $trustSection, 'label' => 'Trust strip'])
            <form id="form-{{ $trustSection->id }}" method="POST" action="{{ route('admin.cms.update', $trustSection) }}">
                @csrf @method('PUT')
                <section class="flex flex-wrap items-start justify-between gap-x-6 gap-y-7 border-y border-[#EADFD3] bg-[#2B1016] px-5 py-8 desktop:px-14 desktop:py-11">
                    <div id="trust_rows" class="contents">
                        @foreach ($trust as $i => $item)
                            <div data-row class="flex w-fit max-w-full flex-col gap-1">
                                <input type="text" name="data[items][{{ $i }}][title]" value="{{ $item['title'] ?? '' }}" class="cms-edit bg-transparent font-cormorant text-lg font-medium leading-tight text-[#F5E9DA]">
                                <input type="text" name="data[items][{{ $i }}][detail]" value="{{ $item['detail'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-xs text-[#F0D79A]">
                                <button type="button" data-remove-row class="self-start text-[10px] text-red-300">Remove</button>
                            </div>
                        @endforeach
                    </div>
                    <template id="trust_template">
                        <div data-row class="flex w-fit max-w-full flex-col gap-1">
                            <input type="text" name="data[items][__INDEX__][title]" value="" class="cms-edit bg-transparent font-cormorant text-lg font-medium leading-tight text-[#F5E9DA]">
                            <input type="text" name="data[items][__INDEX__][detail]" value="" class="cms-edit bg-transparent font-afacad text-xs text-[#F0D79A]">
                            <button type="button" data-remove-row class="self-start text-[10px] text-red-300">Remove</button>
                        </div>
                    </template>
                    <button type="button" data-add-row="trust" class="self-center rounded-full border border-[#F5E9DA] px-3 py-1 text-[10px] text-[#F5E9DA]">+ Add</button>
                </section>
            </form>
        @endif

        {{-- ================= PROMPT STUDIO ================= --}}
        @if ($promptSection)
            @php
                $ps = $promptSection->data;
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $promptSection, 'label' => 'Prompt studio'])
            <form id="form-{{ $promptSection->id }}" method="POST" action="{{ route('admin.cms.update', $promptSection) }}">
                @csrf @method('PUT')
                <section class="bg-white px-5 py-16 text-center desktop:px-14 desktop:py-[100px]">
                    <div class="mx-auto flex max-w-[1088px] flex-col items-center gap-6">
                        <input type="text" name="data[eyebrow]" value="{{ $ps['eyebrow'] ?? '' }}" class="cms-edit text-center font-afacad text-[13px] font-semibold uppercase tracking-[2.6px] text-[#6D3B54] bg-transparent w-full">
                        <h2 class="font-cormorant text-[clamp(32px,5vw,56px)] font-medium leading-[1.04] tracking-[-.02em] text-[#2B1016] w-full">
                            <input type="text" name="data[heading_line1]" value="{{ $ps['heading_line1'] ?? '' }}" class="cms-edit block w-full bg-transparent text-center">
                            <input type="text" name="data[heading_line2]" value="{{ $ps['heading_line2'] ?? '' }}" class="cms-edit block w-full bg-transparent text-center italic">
                        </h2>
                        <textarea name="data[subcopy]" rows="2" class="cms-edit cms-autogrow max-w-3xl w-full resize-none bg-transparent text-center font-afacad text-base leading-relaxed text-[#7A5D63]">{{ $ps['subcopy'] ?? '' }}</textarea>
                        <input type="text" name="data[placeholder]" value="{{ $ps['placeholder'] ?? '' }}" class="cms-edit w-full max-w-xl bg-transparent text-center text-sm text-[#7A5D63]" placeholder="Textarea placeholder text">

                        <div class="flex max-w-full flex-wrap items-center justify-center gap-2">
                            <span class="font-afacad text-sm font-medium text-[#7A5D63]">Try:</span>
                            @php
                                $ideas = $ps['ideas'] ?? [];
                            @endphp
                            <div id="ideas_rows" class="contents">
                                @foreach ($ideas as $i => $idea)
                                    <div data-row class="flex items-center gap-1 rounded-full border border-[#EADFD3] bg-white px-3 py-2">
                                        <input type="text" name="data[ideas][{{ $i }}]" value="{{ $idea }}" class="cms-edit bg-transparent text-xs text-[#2B1016]">
                                        <button type="button" data-remove-row class="text-red-500">&times;</button>
                                    </div>
                                @endforeach
                            </div>
                            <template id="ideas_template">
                                <div data-row class="flex items-center gap-1 rounded-full border border-[#EADFD3] bg-white px-3 py-2">
                                    <input type="text" name="data[ideas][__INDEX__]" value="" class="cms-edit bg-transparent text-xs text-[#2B1016]">
                                    <button type="button" data-remove-row class="text-red-500">&times;</button>
                                </div>
                            </template>
                            <button type="button" data-add-row="ideas" class="rounded-full border border-[#EADFD3] px-3 py-2 text-xs">+ Add idea</button>
                        </div>

                        <input type="text" name="data[upload_sketch_label]" value="{{ $ps['upload_sketch_label'] ?? '' }}" class="cms-edit bg-transparent text-sm text-[#C09435] underline">

                        <input type="text" name="data[how_it_works_label]" value="{{ $ps['how_it_works_label'] ?? '' }}" class="cms-edit text-center font-afacad text-[13px] font-semibold uppercase tracking-[2.6px] text-[#6D3B54] bg-transparent">

                        @php
                            $steps = $ps['steps'] ?? [];
                        @endphp
                        <div id="pstudio_steps_rows" class="mt-1 grid w-full gap-6 border-t border-[#EADFD3] pt-8 md:grid-cols-3">
                            @foreach ($steps as $i => $step)
                                <div data-row class="flex items-center gap-4 text-left">
                                    @include('admin.pages.cms.partials.wysiwyg-image', ['name' => "data[steps][{$i}][image]", 'value' => $step['image'] ?? '', 'imgClass' => 'h-[88px] w-[88px] shrink-0 rounded-lg object-cover bg-[#2B1016]', 'page' => $page, 'sectionKey' => 'prompt_studio'])
                                    <div class="flex-1">
                                        <div class="flex items-baseline gap-1 font-cormorant text-[18px] italic text-[#2B1016]">
                                            <input type="text" name="data[steps][{{ $i }}][number]" value="{{ $step['number'] ?? '' }}" class="cms-edit w-8 bg-transparent">
                                            <input type="text" name="data[steps][{{ $i }}][title]" value="{{ $step['title'] ?? '' }}" class="cms-edit flex-1 bg-transparent not-italic">
                                        </div>
                                        <textarea name="data[steps][{{ $i }}][copy]" rows="2" class="cms-edit cms-autogrow w-full resize-none bg-transparent font-afacad text-sm leading-snug text-[#7A5D63]">{{ $step['copy'] ?? '' }}</textarea>
                                    </div>
                                    <button type="button" data-remove-row class="text-red-500">&times;</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" data-add-row="pstudio_steps" class="rounded-full border border-[#EADFD3] px-3 py-1 text-xs">+ Add step</button>
                        <template id="pstudio_steps_template">
                            <div data-row class="flex items-center gap-4 text-left">
                                @include('admin.pages.cms.partials.wysiwyg-image', ['name' => "data[steps][__INDEX__][image]", 'value' => '', 'imgClass' => 'h-[88px] w-[88px] shrink-0 rounded-lg object-cover bg-[#2B1016]', 'page' => $page, 'sectionKey' => 'prompt_studio'])
                                <div class="flex-1">
                                    <div class="flex items-baseline gap-1 font-cormorant text-[18px] italic text-[#2B1016]">
                                        <input type="text" name="data[steps][__INDEX__][number]" value="" class="cms-edit w-8 bg-transparent">
                                        <input type="text" name="data[steps][__INDEX__][title]" value="" class="cms-edit flex-1 bg-transparent not-italic">
                                    </div>
                                    <textarea name="data[steps][__INDEX__][copy]" rows="2" class="cms-edit cms-autogrow w-full resize-none bg-transparent font-afacad text-sm leading-snug text-[#7A5D63]"></textarea>
                                </div>
                                <button type="button" data-remove-row class="text-red-500">&times;</button>
                            </div>
                        </template>
                    </div>
                </section>
            </form>
        @endif

        {{-- ================= CATEGORIES ================= --}}
        @if ($categoriesSection)
            @php
                $cat = $categoriesSection->data;
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $categoriesSection, 'label' => 'Categories'])
            <form id="form-{{ $categoriesSection->id }}" method="POST" action="{{ route('admin.cms.update', $categoriesSection) }}">
                @csrf @method('PUT')
                <section class="bg-[#F5EFE7] py-12">
                    <div class="px-[56px]">
                        <input type="text" name="data[eyebrow]" value="{{ $cat['eyebrow'] ?? '' }}" class="cms-edit font-afacad text-[13px] font-semibold uppercase tracking-[2.6px] text-[#6D3B54] bg-transparent">
                        <input type="text" name="data[heading]" value="{{ $cat['heading'] ?? '' }}" class="cms-edit block mt-2 font-cormorant font-medium text-[#2B1016] text-[30px] bg-transparent w-full">
                        <div id="categories_rows" class="mt-6 flex gap-4 overflow-x-auto no-scrollbar pb-2">
                            @foreach ($cat['items'] ?? [] as $i => $item)
                                <div data-row class="group relative h-[240px] w-[180px] shrink-0 overflow-hidden bg-[#EFE5D8]">
                                    @include('admin.pages.cms.partials.wysiwyg-image', ['name' => "data[items][{$i}][image]", 'value' => $item['image'] ?? '', 'imgClass' => 'h-full w-full object-cover', 'wrapClass' => 'absolute inset-0 h-full w-full', 'page' => $page, 'sectionKey' => 'categories'])
                                    <span class="absolute inset-0 bg-gradient-to-t from-[#140F0D]/75 via-transparent to-transparent"></span>
                                    <div class="absolute bottom-6 left-3 right-3 z-20 flex flex-col gap-1">
                                        <input type="text" name="data[items][{{ $i }}][label]" value="{{ $item['label'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-[16px] font-semibold uppercase tracking-[2.5px] text-white">
                                        <input type="text" name="data[items][{{ $i }}][count]" value="{{ $item['count'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-[13px] text-white/85">
                                        <button type="button" data-remove-row class="mt-1 self-start rounded bg-white/20 px-2 py-0.5 text-[10px] text-white">Remove</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <template id="categories_template">
                            <div data-row class="group relative h-[240px] w-[180px] shrink-0 overflow-hidden bg-[#EFE5D8]">
                                @include('admin.pages.cms.partials.wysiwyg-image', ['name' => 'data[items][__INDEX__][image]', 'value' => '', 'imgClass' => 'h-full w-full object-cover', 'wrapClass' => 'absolute inset-0 h-full w-full', 'page' => $page, 'sectionKey' => 'categories'])
                                <span class="absolute inset-0 bg-gradient-to-t from-[#140F0D]/75 via-transparent to-transparent"></span>
                                <div class="absolute bottom-6 left-3 right-3 z-20 flex flex-col gap-1">
                                    <input type="text" name="data[items][__INDEX__][label]" value="" class="cms-edit bg-transparent font-afacad text-[16px] font-semibold uppercase tracking-[2.5px] text-white">
                                    <input type="text" name="data[items][__INDEX__][count]" value="" class="cms-edit bg-transparent font-afacad text-[13px] text-white/85">
                                    <button type="button" data-remove-row class="mt-1 self-start rounded bg-white/20 px-2 py-0.5 text-[10px] text-white">Remove</button>
                                </div>
                            </div>
                        </template>
                        <button type="button" data-add-row="categories" class="mt-3 rounded-full border border-[#2B1016] px-3 py-1 text-xs">+ Add category</button>
                    </div>
                </section>
            </form>
        @endif

        {{-- ================= CHRISTMAS LOOKBOOK ================= --}}
        @if ($christmasLookbookSection)
            @include('admin.pages.cms.partials.christmas-lookbook', [
                'section' => $christmasLookbookSection,
                'page' => $page,
            ])
        @endif

        {{-- ================= HALLOWEEN ================= --}}
        @if ($halloweenSection)
            @php
                $hw = $halloweenSection->data;
                $day = $hw['day'] ?? [];
                $night = $hw['night'] ?? [];
                $spell = $hw['spell_panel'] ?? [];
                $pumpkin = $hw['pumpkin_pick'] ?? [];
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $halloweenSection, 'label' => 'Halloween'])
            <form id="form-{{ $halloweenSection->id }}" method="POST" action="{{ route('admin.cms.update', $halloweenSection) }}">
                @csrf @method('PUT')
                <section class="bg-[#F5EFE7] px-[16px] py-16 desktop:px-14">
                    <div class="mx-auto flex flex-col items-center gap-10">

                        <div class="grid w-full gap-8 md:grid-cols-2">
                            <div class="flex flex-col items-center gap-2 rounded-lg border border-[#EADFD3] bg-white/40 p-4 text-center">
                                <span class="text-[10px] font-semibold uppercase tracking-wide text-gray-500">☀️ Day copy</span>
                                <input type="text" name="data[day][eyebrow]" value="{{ $day['eyebrow'] ?? '' }}" class="cms-edit w-full bg-transparent text-center font-afacad text-[13px] font-semibold uppercase tracking-[2.6px] text-[#6D3B54]">
                                <input type="text" name="data[day][heading]" value="{{ $day['heading'] ?? '' }}" class="cms-edit w-full bg-transparent text-center font-cormorant text-[clamp(28px,5vw,48px)] font-medium italic text-[#2B1016]">
                                <textarea name="data[day][copy]" rows="2" class="cms-edit cms-autogrow w-full resize-none bg-transparent text-center font-afacad text-[#7A5D63]">{{ $day['copy'] ?? '' }}</textarea>
                                <input type="text" name="data[day][products_heading]" value="{{ $day['products_heading'] ?? '' }}" class="cms-edit w-full bg-transparent text-center font-cormorant text-xl font-medium text-[#2B1016]">
                            </div>
                            <div class="flex flex-col items-center gap-2 rounded-lg border border-[#47302C] bg-[#1A1010] p-4 text-center">
                                <span class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">🌙 Night copy</span>
                                <input type="text" name="data[night][eyebrow]" value="{{ $night['eyebrow'] ?? '' }}" class="cms-edit w-full bg-transparent text-center font-afacad text-[13px] font-semibold uppercase tracking-[2.6px] text-[#D8B15A]">
                                <input type="text" name="data[night][heading_line1]" value="{{ $night['heading_line1'] ?? '' }}" class="cms-edit w-full bg-transparent text-center font-cormorant text-[clamp(28px,5vw,48px)] font-medium italic text-[#F5EFE7]">
                                <input type="text" name="data[night][heading_line2]" value="{{ $night['heading_line2'] ?? '' }}" class="cms-edit w-full bg-transparent text-center font-cormorant text-[clamp(28px,5vw,48px)] font-medium italic text-[#F5EFE7]">
                                <textarea name="data[night][copy]" rows="2" class="cms-edit cms-autogrow w-full resize-none bg-transparent text-center font-afacad text-[#BDA89F]">{{ $night['copy'] ?? '' }}</textarea>
                                <input type="text" name="data[night][products_heading]" value="{{ $night['products_heading'] ?? '' }}" class="cms-edit w-full bg-transparent text-center font-cormorant text-xl font-medium text-[#F5EFE7]">
                            </div>
                        </div>

                        <input type="text" name="data[shop_edit_label]" value="{{ $hw['shop_edit_label'] ?? '' }}" class="cms-edit bg-transparent text-[11px] font-semibold uppercase tracking-[1.5px] text-[#2B1016]">

                        @php
                            $hwProducts = $hw['products'] ?? [];
                        @endphp
                        <div class="w-full">
                            <label class="mb-2 block text-xs font-semibold uppercase text-gray-500">The Halloween picks (product cards)</label>
                            <div id="hw_products_rows" class="grid grid-cols-2 gap-4 desktop:grid-cols-4">
                                @foreach ($hwProducts as $i => $p)
                                    @include('admin.pages.cms.partials.wysiwyg-product-card', ['name' => "data[products][{$i}]", 'item' => $p, 'page' => $page, 'sectionKey' => 'halloween'])
                                @endforeach
                            </div>
                            <template id="hw_products_template">
                                @include('admin.pages.cms.partials.wysiwyg-product-card', ['name' => 'data[products][__INDEX__]', 'item' => ['name' => '', 'price' => '', 'detail' => '', 'image' => '', 'badge' => ''], 'page' => $page, 'sectionKey' => 'halloween'])
                            </template>
                            <button type="button" data-add-row="hw_products" class="mt-3 rounded-full border border-[#2B1016] px-3 py-1 text-xs">+ Add product</button>
                        </div>

                        <div class="grid w-full gap-5 desktop:grid-cols-2">
                            <div class="rounded border border-[#EADFD3] p-4">
                                <label class="mb-2 block text-xs font-semibold uppercase text-gray-500">Pumpkin pick messages</label>
                                <textarea name="data[pumpkin_pick][messages][idle]" rows="2" class="cms-edit cms-autogrow mb-1 w-full resize-none bg-transparent text-sm">{{ $pumpkin['messages']['idle'] ?? '' }}</textarea>
                                <textarea name="data[pumpkin_pick][messages][treat]" rows="2" class="cms-edit cms-autogrow mb-1 w-full resize-none bg-transparent text-sm">{{ $pumpkin['messages']['treat'] ?? '' }}</textarea>
                                <textarea name="data[pumpkin_pick][messages][trick]" rows="2" class="cms-edit cms-autogrow w-full resize-none bg-transparent text-sm">{{ $pumpkin['messages']['trick'] ?? '' }}</textarea>
                            </div>
                            <div class="flex flex-col gap-6 border border-[#EADFD3] bg-[#F3EADF] p-6">
                                <input type="text" name="data[spell_panel][eyebrow]" value="{{ $spell['eyebrow'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-[11px] font-semibold uppercase tracking-[2.6px] text-[#6D3B54]">
                                <h3 class="font-cormorant text-[clamp(24px,4.2vw,32px)] font-medium leading-[1.05] text-[#2B1016]">
                                    <input type="text" name="data[spell_panel][heading_line1]" value="{{ $spell['heading_line1'] ?? '' }}" class="cms-edit block w-full bg-transparent">
                                    <input type="text" name="data[spell_panel][heading_line2]" value="{{ $spell['heading_line2'] ?? '' }}" class="cms-edit block w-full bg-transparent italic">
                                </h3>
                                @include('admin.pages.cms.partials.wysiwyg-image', ['name' => 'data[spell_panel][pot_image]', 'value' => $spell['pot_image'] ?? '', 'imgClass' => 'h-20 w-20 object-contain', 'page' => $page, 'sectionKey' => 'halloween'])
                                <input type="text" name="data[spell_panel][prompt_example]" value="{{ $spell['prompt_example'] ?? '' }}" class="cms-edit bg-transparent font-cormorant text-lg italic text-[#2B1016]">
                                <input type="text" name="data[spell_panel][cta_label]" value="{{ $spell['cta_label'] ?? '' }}" class="cms-edit w-fit rounded-[5px] bg-[#C09435] px-6 py-3 font-afacad text-[11px] font-semibold uppercase tracking-[1.6px] text-white">
                                <div class="flex flex-wrap gap-2">
                                    @foreach (($spell['quick_prompts'] ?? []) as $i => $qp)
                                        <input type="text" name="data[spell_panel][quick_prompts][{{ $i }}]" value="{{ $qp }}" class="cms-edit rounded-full border border-[#EADFD3] px-3 py-1 text-xs">
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </form>
        @endif

        {{-- ================= GIFT EDIT ================= --}}
        @if ($giftEditSection)
            @php
                $ge = $giftEditSection->data;
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $giftEditSection, 'label' => 'Gift edit'])
            <form id="form-{{ $giftEditSection->id }}" method="POST" action="{{ route('admin.cms.update', $giftEditSection) }}">
                @csrf @method('PUT')
                <section class="bg-[#EFE5D8] px-5 py-14 desktop:px-14">
                    <input type="text" name="data[eyebrow]" value="{{ $ge['eyebrow'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-[13px] font-semibold tracking-[2.86px] text-[#6D3B54]">
                    <h2 class="font-cormorant text-[40px] font-medium leading-[105%] text-[#2B1016]">
                        <input type="text" name="data[heading_line1]" value="{{ $ge['heading_line1'] ?? '' }}" class="cms-edit bg-transparent">
                        <input type="text" name="data[heading_line2]" value="{{ $ge['heading_line2'] ?? '' }}" class="cms-edit bg-transparent italic">
                    </h2>
                    <textarea name="data[subcopy]" rows="2" class="cms-edit cms-autogrow w-full max-w-md resize-none bg-transparent font-afacad text-[15px] text-[#7A5D63]">{{ $ge['subcopy'] ?? '' }}</textarea>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach (($ge['tabs'] ?? []) as $i => $tab)
                            <input type="text" name="data[tabs][{{ $i }}][label]" value="{{ is_array($tab) ? ($tab['label'] ?? '') : $tab }}" class="cms-edit rounded-full border border-[#EADFD3] px-[18px] py-[10px] font-afacad text-[14px]">
                            <input type="hidden" name="data[tabs][{{ $i }}][tag]" value="{{ is_array($tab) ? ($tab['tag'] ?? '') : \Illuminate\Support\Str::slug($tab, '') }}">
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-gray-500">Gift products themselves are shown live from the catalog (filtered by the tab tags above) and aren't editable here.</p>
                    <div class="mt-6 flex flex-wrap items-center gap-x-10 gap-y-4 border-t border-[#EADFD3] pt-6">
                        @foreach (($ge['services'] ?? []) as $i => $svc)
                            <input type="text" name="data[services][{{ $i }}][label]" value="{{ $svc['label'] ?? '' }}" class="cms-edit font-afacad text-[14px] font-medium text-[#2B1016]">
                            <input type="hidden" name="data[services][{{ $i }}][icon]" value="{{ $svc['icon'] ?? '' }}">
                        @endforeach
                        <input type="text" name="data[cta_label]" value="{{ $ge['cta_label'] ?? '' }}" class="cms-edit rounded-[5px] bg-[#C09435] px-7 py-[15px] font-afacad text-[12px] font-semibold uppercase text-white">
                    </div>
                </section>
            </form>
        @endif

        {{-- ================= ENGAGEMENT RINGS BANNER ================= --}}
        @if ($engagementRingsBannerSection)
            @include('admin.pages.cms.partials.engagement-rings-banner', [
                'section' => $engagementRingsBannerSection,
                'page' => $page,
            ])
        @endif

        {{-- ================= COMPARE CARDS ================= --}}
        @if ($compareSection)
            @php
                $cc = $compareSection->data;
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $compareSection, 'label' => 'Compare cards'])
            <form id="form-{{ $compareSection->id }}" method="POST" action="{{ route('admin.cms.update', $compareSection) }}">
                @csrf @method('PUT')
                <section class="bg-[#F5EFE7] px-[16px] py-16 desktop:px-[56px]">
                    <div class="mb-8 flex flex-col gap-4">
                        <input type="text" name="data[eyebrow]" value="{{ $cc['eyebrow'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-[13px] font-semibold uppercase tracking-[2.6px] text-[#C09435]">
                        <h2 class="font-cormorant text-[40px] font-medium leading-[104%] text-[#2B1016]">
                            <input type="text" name="data[heading_line1]" value="{{ $cc['heading_line1'] ?? '' }}" class="cms-edit block w-full bg-transparent">
                            <input type="text" name="data[heading_line2]" value="{{ $cc['heading_line2'] ?? '' }}" class="cms-edit block w-full bg-transparent italic">
                        </h2>
                        <textarea name="data[subcopy]" rows="2" class="cms-edit cms-autogrow w-full max-w-md resize-none bg-transparent font-afacad text-[15px] text-[#7A5D63]">{{ $cc['subcopy'] ?? '' }}</textarea>
                        <input type="text" name="data[cta_label]" value="{{ $cc['cta_label'] ?? '' }}" class="cms-edit w-fit rounded-[5px] bg-[#C09435] px-7 py-3 font-afacad text-[13px] font-semibold uppercase text-white">
                    </div>
                    <div id="compare_rows" class="flex gap-6 overflow-x-auto no-scrollbar pb-3">
                        @foreach (($cc['items'] ?? []) as $i => $item)
                            <div data-row class="flex w-[min(84vw,620px)] shrink-0 flex-col gap-3 rounded border border-[#EADFD3] bg-white p-4">
                                <div class="flex items-center gap-2 text-xs text-gray-500">
                                    <input type="text" name="data[items][{{ $i }}][index]" value="{{ $item['index'] ?? '' }}" class="cms-edit w-8 bg-transparent">
                                    <input type="text" name="data[items][{{ $i }}][topic]" value="{{ $item['topic'] ?? '' }}" class="cms-edit flex-1 bg-transparent uppercase tracking-[0.18em] text-[#A77F2E]">
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="flex flex-col gap-2">
                                        @include('admin.pages.cms.partials.wysiwyg-image', ['name' => "data[items][{$i}][elsewhereImage]", 'value' => $item['elsewhereImage'] ?? '', 'imgClass' => 'aspect-video w-full rounded object-cover grayscale', 'page' => $page, 'sectionKey' => 'compare_cards'])
                                        <span class="text-[10px] uppercase tracking-[0.18em] text-[#7A5D63]">Elsewhere</span>
                                        <input type="text" name="data[items][{{ $i }}][elsewhereTitle]" value="{{ $item['elsewhereTitle'] ?? '' }}" class="cms-edit font-cormorant text-[22px] font-medium text-[#2B1016]/60">
                                        <textarea name="data[items][{{ $i }}][elsewhereText]" rows="2" class="cms-edit cms-autogrow resize-none bg-transparent text-[14px] text-[#7A5D63]">{{ $item['elsewhereText'] ?? '' }}</textarea>
                                    </div>
                                    <div class="flex flex-col gap-2">
                                        @include('admin.pages.cms.partials.wysiwyg-image', ['name' => "data[items][{$i}][takshilaImage]", 'value' => $item['takshilaImage'] ?? '', 'imgClass' => 'aspect-video w-full rounded object-cover', 'page' => $page, 'sectionKey' => 'compare_cards'])
                                        <span class="text-[10px] uppercase tracking-[0.18em] text-[#A77F2E]">At Takshila</span>
                                        <input type="text" name="data[items][{{ $i }}][takshilaTitle]" value="{{ $item['takshilaTitle'] ?? '' }}" class="cms-edit font-cormorant italic text-[22px] font-medium text-[#2B1016]">
                                        <textarea name="data[items][{{ $i }}][takshilaText]" rows="2" class="cms-edit cms-autogrow resize-none bg-transparent text-[14px] text-[#2B1016]/80">{{ $item['takshilaText'] ?? '' }}</textarea>
                                    </div>
                                </div>
                                <button type="button" data-remove-row class="self-start text-xs text-red-500">Remove card</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" data-add-row="compare" class="mt-3 rounded-full border border-[#2B1016] px-3 py-1 text-xs">+ Add comparison</button>
                </section>
            </form>
        @endif

        {{-- ================= REVIEW ================= --}}
        @if ($reviewSection)
            @php
                $rv = $reviewSection->data;
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $reviewSection, 'label' => 'Review'])
            <form id="form-{{ $reviewSection->id }}" method="POST" action="{{ route('admin.cms.update', $reviewSection) }}">
                @csrf @method('PUT')
                <section class="flex flex-col items-center gap-4 bg-[#F5EFE7] px-5 py-14 text-center">
                    <input type="number" min="1" max="5" name="data[rating]" value="{{ $rv['rating'] ?? 5 }}" class="cms-edit w-16 bg-transparent text-center tracking-[4.5px] text-[#C09435]">
                    <textarea name="data[quote]" rows="2" class="cms-edit cms-autogrow w-full max-w-xl resize-none bg-transparent text-center font-cormorant text-[28px] font-medium italic text-[#2B1016]">{{ $rv['quote'] ?? '' }}</textarea>
                    <input type="text" name="data[attribution]" value="{{ $rv['attribution'] ?? '' }}" class="cms-edit bg-transparent text-center font-afacad text-[11.5px] font-medium uppercase tracking-[2.3px] text-[#6D3B54]">
                </section>
            </form>
        @endif

        {{-- ================= EXPERIENCE CAROUSEL ================= --}}
        @if ($carouselSection)
            @php
                $ec = $carouselSection->data;
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $carouselSection, 'label' => 'Experience carousel'])
            <form id="form-{{ $carouselSection->id }}" method="POST" action="{{ route('admin.cms.update', $carouselSection) }}">
                @csrf @method('PUT')
                <section class="bg-[#2B1016] px-5 py-14 text-[#F5E9DA] desktop:px-14">
                    <input type="text" name="data[eyebrow]" value="{{ $ec['eyebrow'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-[13px] font-semibold uppercase tracking-[3.38px] text-[#F0D79A]">
                    <input type="text" name="data[heading]" value="{{ $ec['heading'] ?? '' }}" class="cms-edit block w-full bg-transparent font-cormorant text-2xl text-[#F5EFE7B2]">
                    <div id="carousel_steps_rows" class="mt-6 flex flex-col gap-4">
                        @foreach (($ec['steps'] ?? []) as $i => $step)
                            <div data-row class="rounded border border-white/10 p-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <input type="text" name="data[steps][{{ $i }}][label]" value="{{ $step['label'] ?? '' }}" class="cms-edit w-28 bg-transparent text-xs uppercase tracking-widest text-[#F0D79A]">
                                    <input type="text" name="data[steps][{{ $i }}][title][0]" value="{{ $step['title'][0] ?? '' }}" class="cms-edit flex-1 bg-transparent font-cormorant text-lg">
                                    <input type="text" name="data[steps][{{ $i }}][title][1]" value="{{ $step['title'][1] ?? '' }}" class="cms-edit flex-1 bg-transparent font-cormorant text-lg italic">
                                </div>
                                <textarea name="data[steps][{{ $i }}][body]" rows="2" class="cms-edit cms-autogrow mt-1 w-full resize-none bg-transparent text-sm text-[#F5E9DA]/75">{{ $step['body'] ?? '' }}</textarea>
                                <input type="hidden" name="data[steps][{{ $i }}][duration]" value="{{ $step['duration'] ?? 6000 }}">
                                <button type="button" data-remove-row class="text-xs text-red-400">Remove step</button>
                            </div>
                        @endforeach
                    </div>
                    <template id="carousel_steps_template">
                        <div data-row class="rounded border border-white/10 p-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <input type="text" name="data[steps][__INDEX__][label]" value="" class="cms-edit w-28 bg-transparent text-xs uppercase tracking-widest text-[#F0D79A]">
                                <input type="text" name="data[steps][__INDEX__][title][0]" value="" class="cms-edit flex-1 bg-transparent font-cormorant text-lg">
                                <input type="text" name="data[steps][__INDEX__][title][1]" value="" class="cms-edit flex-1 bg-transparent font-cormorant text-lg italic">
                            </div>
                            <textarea name="data[steps][__INDEX__][body]" rows="2" class="cms-edit cms-autogrow mt-1 w-full resize-none bg-transparent text-sm text-[#F5E9DA]/75"></textarea>
                            <input type="hidden" name="data[steps][__INDEX__][duration]" value="6000">
                            <button type="button" data-remove-row class="text-xs text-red-400">Remove step</button>
                        </div>
                    </template>
                    <button type="button" data-add-row="carousel_steps" class="mt-2 rounded-full border border-white/40 px-3 py-1 text-xs">+ Add step</button>
                </section>
            </form>
        @endif

        {{-- ================= ENGAGEMENT ================= --}}
        @if ($engagementSection)
            @php
                $eg = $engagementSection->data;
                $campaign = $eg['campaign'] ?? [];
                // Pre-`tab_products` data had one shared `items` list shown under every tab; start each tab from it.
                $engagementTabs = $eg['tab_products'] ?? array_map(
                    fn ($label) => ['label' => $label, 'items' => $eg['items'] ?? []],
                    $eg['tabs'] ?? ['Solitaire', 'Toi et Moi', 'Bridal Sets']
                );
                $emptyProduct = ['name' => '', 'price' => '', 'detail' => '', 'image' => '', 'badge' => ''];
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $engagementSection, 'label' => 'Engagement rings'])
            <form id="form-{{ $engagementSection->id }}" method="POST" action="{{ route('admin.cms.update', $engagementSection) }}">
                @csrf @method('PUT')
                @foreach (['image', 'heading', 'subcopy'] as $campaignField)
                    <input type="hidden" name="data[campaign][{{ $campaignField }}]" value="{{ $campaign[$campaignField] ?? '' }}">
                @endforeach
                <section class="bg-[#F5EFE7] px-[16px] py-16 text-center desktop:px-[56px]">
                    <input type="text" name="data[eyebrow]" value="{{ $eg['eyebrow'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-[13px] font-semibold uppercase tracking-[2.6px] text-[#6D3B54]">
                    <input type="text" name="data[heading]" value="{{ $eg['heading'] ?? '' }}" class="cms-edit block w-full bg-transparent font-cormorant text-[40px] font-light text-[#2B1016]">
                    <div class="mt-6 flex flex-col gap-4 text-left">
                        @foreach ($engagementTabs as $t => $tabGroup)
                            @php $tabCampaign = $tabGroup['campaign'] ?? $campaign; @endphp
                            <div class="rounded border border-[#EADFD3] bg-white/50 p-3" data-engagement-tab="{{ $t }}">
                                <div class="mb-3 flex flex-wrap items-center gap-2">
                                    <span class="text-[10px] uppercase text-gray-500">Tab {{ $t + 1 }}</span>
                                    <input type="text" name="data[tab_products][{{ $t }}][label]" value="{{ $tabGroup['label'] ?? '' }}" class="cms-edit border-b border-[#2B1016] pb-1 font-afacad text-[11px] font-semibold uppercase tracking-[1.8px] text-[#2B1016]">
                                    <label class="flex items-center gap-1 text-[10px] text-gray-500">
                                        Tag slug
                                        <input type="text" name="data[tab_products][{{ $t }}][slug]" value="{{ $tabGroup['slug'] ?? '' }}" data-engagement-tag-slug="{{ $t }}" class="cms-edit w-32 border-b border-[#2B1016] bg-transparent px-1 text-xs text-[#2B1016]" placeholder="e.g. solitaire">
                                    </label>
                                    <button type="button" data-engagement-fetch-products="{{ $t }}" class="shrink-0 rounded border border-[#2B1016] px-2 py-1 text-[10px]">Fetch 9 products</button>
                                    <span data-engagement-products-status="{{ $t }}" class="text-[10px]"></span>
                                </div>
                                <div class="grid gap-4 md:grid-cols-[220px_minmax(0,1fr)]">
                                    <div class="cms-engagement-campaign-card self-start rounded border border-[#EADFD3] bg-white p-3">
                                        <span class="text-[10px] uppercase text-gray-500">Campaign card</span>
                                        @include('admin.pages.cms.partials.wysiwyg-image', ['name' => "data[tab_products][{$t}][campaign][image]", 'value' => $tabCampaign['image'] ?? '', 'imgClass' => 'aspect-[300/420] w-full max-w-[220px] object-cover', 'page' => $page, 'sectionKey' => 'engagement'])
                                        <input type="hidden" name="data[tab_products][{{ $t }}][campaign][product_id]" value="{{ $tabCampaign['product_id'] ?? '' }}" class="cms-engagement-campaign-product-id" @if (empty($tabCampaign['product_id'])) disabled @endif>
                                        <input type="hidden" name="data[tab_products][{{ $t }}][campaign][href]" value="{{ $tabCampaign['href'] ?? '' }}" class="cms-engagement-campaign-href">
                                        <input type="text" name="data[tab_products][{{ $t }}][campaign][heading]" value="{{ $tabCampaign['heading'] ?? '' }}" class="cms-edit cms-engagement-campaign-heading mt-2 w-full bg-transparent font-cormorant text-xl">
                                        <input type="text" name="data[tab_products][{{ $t }}][campaign][subcopy]" value="{{ $tabCampaign['subcopy'] ?? '' }}" class="cms-edit cms-engagement-campaign-subcopy w-full bg-transparent text-xs text-[#7A5D63]">
                                        <div class="mt-2 flex gap-1">
                                            <input type="text" value="{{ $tabCampaign['href'] ?? '' }}" class="cms-edit cms-engagement-campaign-url min-w-0 flex-1 bg-transparent text-[10px] text-gray-400" placeholder="Paste campaign product URL">
                                            <button type="button" data-engagement-fetch-campaign="{{ $t }}" class="shrink-0 rounded border border-[#2B1016] px-1.5 py-0.5 text-[10px]">Fetch</button>
                                        </div>
                                        <div data-engagement-campaign-status="{{ $t }}" class="text-[10px]"></div>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="mb-2 text-[10px] text-gray-500">Nine products matching the tab slug are shown beside the campaign card.</p>
                                        <div id="engagement_tab{{ $t }}_rows" class="flex gap-4 overflow-x-auto pb-3">
                                            @foreach (($tabGroup['items'] ?? []) as $i => $item)
                                                @include('admin.pages.cms.partials.wysiwyg-product-card', ['name' => "data[tab_products][{$t}][items][{$i}]", 'item' => $item, 'page' => $page, 'sectionKey' => 'engagement', 'enableProductFetch' => false])
                                            @endforeach
                                        </div>
                                        <template id="engagement_tab{{ $t }}_template">
                                            @include('admin.pages.cms.partials.wysiwyg-product-card', ['name' => "data[tab_products][{$t}][items][__INDEX__]", 'item' => $emptyProduct, 'page' => $page, 'sectionKey' => 'engagement', 'enableProductFetch' => false])
                                        </template>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <input type="text" name="data[cta_label]" value="{{ $eg['cta_label'] ?? '' }}" class="cms-edit mt-4 border-b border-[#2B1016] pb-1 font-afacad text-[11px] font-semibold uppercase tracking-[1.7px] text-[#2B1016]">
                </section>
            </form>
        @endif

        {{-- ================= PRODUCT SHOWCASE ================= --}}
        @if ($showcaseSection)
            @php
                $sc = $showcaseSection->data;
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $showcaseSection, 'label' => 'First fine jewelry'])
            <form id="form-{{ $showcaseSection->id }}" method="POST" action="{{ route('admin.cms.update', $showcaseSection) }}">
                @csrf @method('PUT')
                <section class="bg-[#F5EFE7] px-[16px] py-16 desktop:px-[56px]">
                    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <input type="text" name="data[eyebrow]" value="{{ $sc['eyebrow'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-[13px] font-semibold uppercase tracking-[2.6px] text-[#6D3B54]">
                            <input type="text" name="data[heading]" value="{{ $sc['heading'] ?? '' }}" class="cms-edit block w-full bg-transparent font-cormorant text-[clamp(32px,6vw,48px)] font-medium text-[#2B1016]">
                        </div>
                        <input type="text" name="data[cta_label]" value="{{ $sc['cta_label'] ?? '' }}" class="cms-edit border-b border-[#2B1016] pb-1 font-afacad text-[11px] font-semibold uppercase tracking-[1.7px] text-[#2B1016]">
                    </div>
                    <div id="showcase_rows" class="flex gap-4 overflow-x-auto no-scrollbar pb-3">
                        @foreach (($sc['items'] ?? []) as $i => $item)
                            @include('admin.pages.cms.partials.wysiwyg-product-card', ['name' => "data[items][{$i}]", 'item' => $item, 'page' => $page, 'sectionKey' => 'product_showcase'])
                        @endforeach
                    </div>
                    <template id="showcase_template">
                        @include('admin.pages.cms.partials.wysiwyg-product-card', ['name' => 'data[items][__INDEX__]', 'item' => ['name' => '', 'price' => '', 'detail' => '', 'image' => '', 'badge' => ''], 'page' => $page, 'sectionKey' => 'product_showcase'])
                    </template>
                    <button type="button" data-add-row="showcase" class="mt-3 rounded-full border border-[#2B1016] px-3 py-1 text-xs">+ Add product</button>
                </section>
            </form>
        @endif

        {{-- ================= PRESS / COMMUNITY ================= --}}
        @if ($pressSection)
            @php
                $pc = $pressSection->data;
                $press = $pc['press'] ?? [];
                $community = $pc['community'] ?? [];
                $communityImages = [];
                foreach ($community['images'] ?? [] as $i => $image) {
                    $communityImages[] = [
                        'image_url' => is_array($image) ? ($image['image_url'] ?? '') : $image,
                        'product_id' => is_array($image)
                            ? ($image['product_id'] ?? '')
                            : ($community['product_ids'][$i] ?? ''),
                    ];
                }
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $pressSection, 'label' => 'Press & community'])
            <form id="form-{{ $pressSection->id }}" method="POST" action="{{ route('admin.cms.update', $pressSection) }}">
                @csrf @method('PUT')
                <section class="bg-[#F5EFE7] px-[16px] py-16 text-center desktop:px-14">
                    <input type="text" name="data[press][eyebrow]" value="{{ $press['eyebrow'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-[13px] font-semibold uppercase tracking-[2.6px] text-[#C09435]">
                    <textarea name="data[press][quote]" rows="2" class="cms-edit cms-autogrow mx-auto mt-4 block w-full max-w-2xl resize-none bg-transparent text-center font-cormorant text-[28px] font-medium italic text-[#2B1016]">{{ $press['quote'] ?? '' }}</textarea>
                    <div class="mt-3 flex items-center justify-center gap-2 text-sm">
                        <input type="text" name="data[press][publication]" value="{{ $press['publication'] ?? '' }}" class="cms-edit bg-transparent font-semibold uppercase text-[#2B1016]">
                        <span>·</span>
                        <input type="text" name="data[press][date]" value="{{ $press['date'] ?? '' }}" class="cms-edit bg-transparent text-[#7A5D63]">
                    </div>
                    <input type="text" name="data[press][cta_label]" value="{{ $press['cta_label'] ?? '' }}" class="cms-edit mt-3 border-b border-[#2B1016] pb-1 font-afacad text-[11px] font-semibold uppercase tracking-[2px] text-[#2B1016]">
                    <input type="text" name="data[press][url]" value="{{ $press['url'] ?? '' }}" class="cms-edit mt-1 block w-full max-w-xl bg-transparent text-center text-xs text-[#7A5D63]" placeholder="https://... (article link)">
                    <div class="mt-5">
                        @include('admin.pages.cms.partials.wysiwyg-image', ['name' => 'data[press][logo_image]', 'value' => $press['logo_image'] ?? '', 'imgClass' => 'mx-auto w-[220px] object-contain', 'page' => $page, 'sectionKey' => 'press_community'])
                    </div>

                    <div class="mt-10 border-t border-[#EADFD3] pt-8 text-left">
                        <input type="text" name="data[community][eyebrow]" value="{{ $community['eyebrow'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-[13px] font-semibold uppercase tracking-[2.6px] text-[#6D3B54]">
                        <input type="text" name="data[community][cta_label]" value="{{ $community['cta_label'] ?? '' }}" class="cms-edit float-right border-b border-[#2B1016] pb-1 font-afacad text-[10px] font-semibold uppercase tracking-[1.5px] text-[#2B1016]">
                        <div id="community_images_rows" class="mt-4 flex gap-3 overflow-x-auto no-scrollbar">
                            @foreach ($communityImages as $i => $image)
                                <div data-row class="cms-community-product-row w-[220px] shrink-0">
                                    <div class="relative h-[110px] w-[111px] bg-[#EFE5D8]">
                                        @include('admin.pages.cms.partials.wysiwyg-image', ['name' => "data[community][images][{$i}][image_url]", 'value' => $image['image_url'], 'imgClass' => 'h-full w-full object-cover', 'wrapClass' => 'absolute inset-0 h-full w-full', 'page' => $page, 'sectionKey' => 'press_community'])
                                        <button type="button" data-remove-row class="absolute -top-2 -right-2 z-30 flex h-5 w-5 items-center justify-center rounded-full bg-red-600 text-xs text-white">&times;</button>
                                    </div>
                                    <input type="hidden" name="data[community][images][{{ $i }}][product_id]" value="{{ $image['product_id'] }}" class="cms-product-id">
                                    <div class="mt-1 flex gap-1">
                                        <input type="text" class="cms-product-url min-w-0 flex-1 border-b border-[#2B1016] bg-transparent text-[10px]" placeholder="Paste product URL">
                                        <button type="button" class="cms-community-product-fetch-btn shrink-0 rounded border border-[#2B1016] px-1.5 py-0.5 text-[10px]">Fetch</button>
                                    </div>
                                    <div class="cms-product-fetch-status text-[10px]"></div>
                                </div>
                            @endforeach
                        </div>
                        <template id="community_images_template">
                            <div data-row class="cms-community-product-row w-[220px] shrink-0">
                                <div class="relative h-[110px] w-[111px] bg-[#EFE5D8]">
                                    @include('admin.pages.cms.partials.wysiwyg-image', ['name' => 'data[community][images][__INDEX__][image_url]', 'value' => '', 'imgClass' => 'h-full w-full object-cover', 'wrapClass' => 'absolute inset-0 h-full w-full', 'page' => $page, 'sectionKey' => 'press_community'])
                                    <button type="button" data-remove-row class="absolute -top-2 -right-2 z-30 flex h-5 w-5 items-center justify-center rounded-full bg-red-600 text-xs text-white">&times;</button>
                                </div>
                                <input type="hidden" name="data[community][images][__INDEX__][product_id]" value="" class="cms-product-id">
                                <div class="mt-1 flex gap-1">
                                    <input type="text" class="cms-product-url min-w-0 flex-1 border-b border-[#2B1016] bg-transparent text-[10px]" placeholder="Paste product URL">
                                    <button type="button" class="cms-community-product-fetch-btn shrink-0 rounded border border-[#2B1016] px-1.5 py-0.5 text-[10px]">Fetch</button>
                                </div>
                                <div class="cms-product-fetch-status text-[10px]"></div>
                            </div>
                        </template>
                        <button type="button" data-add-row="community_images" class="mt-2 rounded-full border border-[#2B1016] px-3 py-1 text-xs">+ Add image</button>
                    </div>
                </section>
            </form>
        @endif

        {{-- ================= TECHNOLOGY STRIP ================= --}}
        @if ($techSection)
            @php
                $tech = $techSection->data;
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $techSection, 'label' => 'Technology strip'])
            <form id="form-{{ $techSection->id }}" method="POST" action="{{ route('admin.cms.update', $techSection) }}">
                @csrf @method('PUT')
                <section class="border-t border-[#EADFD3] bg-white px-5 py-10 text-center">
                    <input type="text" name="data[eyebrow]" value="{{ $tech['eyebrow'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-[13px] font-semibold uppercase tracking-[3.38px] text-[#C09435]">
                    <textarea name="data[subcopy]" rows="2" class="cms-edit cms-autogrow mx-auto mt-2 block w-full max-w-xl resize-none bg-transparent text-center text-[#7A5D63]">{{ $tech['subcopy'] ?? '' }}</textarea>
                    <div id="tech_rows" class="mt-6 flex flex-wrap items-center justify-center gap-6">
                        @foreach (($tech['items'] ?? []) as $i => $item)
                            <div data-row class="flex items-center gap-2">
                                @include('admin.pages.cms.partials.wysiwyg-image', ['name' => "data[items][{$i}][icon]", 'value' => $item['icon'] ?? '', 'imgClass' => 'h-6 w-6 object-contain', 'page' => $page, 'sectionKey' => 'technology_strip'])
                                <input type="text" name="data[items][{{ $i }}][name]" value="{{ $item['name'] ?? '' }}" class="cms-edit bg-transparent text-lg font-medium text-[#2B1016]/75">
                                <button type="button" data-remove-row class="text-red-500">&times;</button>
                            </div>
                        @endforeach
                    </div>
                    <template id="tech_template">
                        <div data-row class="flex items-center gap-2">
                            @include('admin.pages.cms.partials.wysiwyg-image', ['name' => 'data[items][__INDEX__][icon]', 'value' => '', 'imgClass' => 'h-6 w-6 object-contain', 'page' => $page, 'sectionKey' => 'technology_strip'])
                            <input type="text" name="data[items][__INDEX__][name]" value="" class="cms-edit bg-transparent text-lg font-medium text-[#2B1016]/75">
                            <button type="button" data-remove-row class="text-red-500">&times;</button>
                        </div>
                    </template>
                    <button type="button" data-add-row="tech" class="mt-2 rounded-full border border-[#2B1016] px-3 py-1 text-xs">+ Add</button>
                </section>
            </form>
        @endif

        {{-- ================= FOOTER ================= --}}
        @if ($footerSection)
            @php
                $ft = $footerSection->data;
            @endphp
            @include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $footerSection, 'label' => 'Footer'])
            <form id="form-{{ $footerSection->id }}" method="POST" action="{{ route('admin.cms.update', $footerSection) }}">
                @csrf @method('PUT')
                <footer class="pb-6 pt-4 desktop:px-[24px]">
                    <div class="mx-auto flex flex-col gap-8 overflow-hidden rounded-[26px] bg-[#2B1016] p-8 desktop:px-[56px]">
                        <div class="grid gap-8 desktop:grid-cols-[2fr_1fr]">
                            <div class="flex max-w-[400px] flex-col gap-3">
                                @include('admin.pages.cms.partials.wysiwyg-image', ['name' => 'data[logo_image]', 'value' => $ft['logo_image'] ?? '', 'imgClass' => 'h-8 w-24 object-contain', 'page' => $page, 'sectionKey' => 'footer'])
                                <textarea name="data[description]" rows="3" class="cms-edit cms-autogrow w-full resize-none bg-transparent font-afacad text-[15px] leading-[1.6] text-[#F8F3EC]/65">{{ $ft['description'] ?? '' }}</textarea>
                                <input type="text" name="data[shipping_note]" value="{{ $ft['shipping_note'] ?? '' }}" class="cms-edit bg-transparent font-afacad text-sm font-medium text-[#F8F3EC]/85">
                            </div>
                            <div class="grid grid-cols-3 gap-6">
                                @foreach (($ft['groups'] ?? []) as $gi => $group)
                                    <div class="flex flex-col gap-2">
                                        <input type="text" name="data[groups][{{ $gi }}][title]" value="{{ $group['title'] ?? '' }}" class="cms-edit bg-transparent text-xs font-semibold uppercase tracking-[2.3px] text-[#F8F3EC]/50">
                                        @foreach (($group['links'] ?? []) as $li => $link)
                                            <div class="flex gap-1">
                                                <input type="text" name="data[groups][{{ $gi }}][links][{{ $li }}][label]" value="{{ $link['label'] ?? '' }}" class="cms-edit w-20 bg-transparent text-sm text-[#F8F3EC]/90">
                                                <input type="text" name="data[groups][{{ $gi }}][links][{{ $li }}][href]" value="{{ $link['href'] ?? '' }}" class="cms-edit flex-1 bg-transparent text-xs text-[#F8F3EC]/50">
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <input type="text" name="data[newsletter_heading]" value="{{ $ft['newsletter_heading'] ?? '' }}" class="cms-edit bg-transparent font-cormorant text-3xl font-medium italic text-[#F8F3EC]">
                            <input type="text" name="data[newsletter_placeholder]" value="{{ $ft['newsletter_placeholder'] ?? '' }}" class="cms-edit block bg-transparent text-sm text-[#F8F3EC]/60">
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#F8F3EC]/15 pt-6">
                            <input type="text" name="data[back_to_top_label]" value="{{ $ft['back_to_top_label'] ?? '' }}" class="cms-edit bg-transparent text-sm text-[#F8F3EC]">
                            <div id="social_rows" class="flex gap-2">
                                @foreach (($ft['social'] ?? []) as $i => $icon)
                                    <div data-row>
                                        @include('admin.pages.cms.partials.wysiwyg-image', ['name' => "data[social][{$i}]", 'value' => $icon, 'imgClass' => 'h-8 w-8 rounded-full border border-[#F8F3EC40] object-contain p-1', 'page' => $page, 'sectionKey' => 'footer'])
                                    </div>
                                @endforeach
                            </div>
                            <template id="social_template">
                                <div data-row>
                                    @include('admin.pages.cms.partials.wysiwyg-image', ['name' => 'data[social][__INDEX__]', 'value' => '', 'imgClass' => 'h-8 w-8 rounded-full border border-[#F8F3EC40] object-contain p-1', 'page' => $page, 'sectionKey' => 'footer'])
                                </div>
                            </template>
                            <button type="button" data-add-row="social" class="rounded-full border border-[#F8F3EC] px-2 py-0.5 text-[10px] text-[#F8F3EC]">+</button>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <input type="text" name="data[email]" value="{{ $ft['email'] ?? '' }}" class="cms-edit bg-transparent text-[17px] text-[#F8F3EC]">
                            <input type="text" name="data[copyright]" value="{{ $ft['copyright'] ?? '' }}" class="cms-edit bg-transparent text-sm text-[#F8F3EC]/55">
                            <div id="payments_rows" class="flex flex-wrap gap-2">
                                @foreach (($ft['payments'] ?? []) as $i => $payment)
                                    <input type="text" name="data[payments][{{ $i }}]" value="{{ $payment }}" class="cms-edit border border-[#EADFD3] bg-white px-2 py-1 text-[9px] font-medium text-[#2B1016]">
                                @endforeach
                            </div>
                        </div>
                    </div>
                </footer>
            </form>
        @endif

    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        $(document).ready(function () {
            const CSRF = "{{ csrf_token() }}";
            const UPLOAD_URL = "{{ route('admin.cms.upload-image') }}";
            const RESOLVE_URL = "{{ route('admin.cms.resolve-product') }}";
            const ENGAGEMENT_PRODUCTS_URL = "{{ route('admin.cms.engagement-products') }}";
            let rowCounter = Date.now();

            // Auto-grow textareas so multi-line copy doesn't get clipped.
            function autogrow(el) { el.style.height = 'auto'; el.style.height = el.scrollHeight + 'px'; }
            $('.cms-autogrow').each(function () { autogrow(this); }).on('input', function () { autogrow(this); });

            function reflowChristmasLookbook() {
                const $container = $('#christmas_lookbook_rows');
                if (!$container.length) return;

                const rows = $container.find('[data-look-row]').detach().toArray();
                const columns = [];
                $container.empty();

                rows.forEach((row, index) => {
                    let columnIndex = 0;
                    let size = 'hero';
                    let side = 'right';

                    if (index > 0) {
                        const position = index - 1;
                        const columnPosition = Math.floor(position / 2);
                        const cardPosition = position % 2;
                        columnIndex = columnPosition + 1;
                        const shortFirst = columnPosition % 2 === 0;
                        size = (cardPosition === 0) === shortFirst ? 'short' : 'tall';
                        side = columnPosition % 2 === 0 ? 'right' : 'left';
                    }

                    if (!columns[columnIndex]) {
                        columns[columnIndex] = $('<div class="flex shrink-0 flex-col gap-4"></div>')
                            .css('width', columnIndex === 0 ? '420px' : '290px');
                        $container.append(columns[columnIndex]);
                    }

                    const $row = $(row);
                    $row.css('width', columnIndex === 0 ? '100%' : '290px');
                    $row.find('[data-look-size]').val(size);
                    $row.find('[data-look-side]').val(side);
                    $row.find('[data-look-image]').css('height', size === 'hero' ? '420px' : size === 'tall' ? '280px' : '190px');
                    columns[columnIndex].append($row);
                });
            }

            // Generic repeatable list: clone the block's <template>, swap in a fresh index.
            $(document).on('click', '[data-add-row]', function () {
                const blockId = $(this).data('add-row');
                const template = document.getElementById(blockId + '_template');
                if (!template) return;
                const html = template.innerHTML.split('__INDEX__').join(String(rowCounter++));
                $('#' + blockId + '_rows').append(html);
                $('#' + blockId + '_rows').find('.cms-autogrow').each(function () { autogrow(this); });
                if (blockId === 'christmas_lookbook') reflowChristmasLookbook();
            });

            $(document).on('click', '[data-remove-row]', function () {
                const $row = $(this).closest('[data-row]');
                const isChristmasLook = $row.closest('#christmas_lookbook_rows').length > 0;
                $row.remove();
                if (isChristmasLook) reflowChristmasLookbook();
            });

            function clearChristmasLookProduct($row) {
                $row.find('[data-look-id], [data-look-name-value], [data-look-price-value], [data-look-details-value], [data-look-image-value]').val('');
                $row.find('[data-look-name], [data-look-price], [data-look-details]').text('');
                $row.find('[data-look-image-preview]').attr('src', '').addClass('hidden');
            }

            function fetchChristmasLookProduct($row, force) {
                const $url = $row.find('[data-look-url]');
                const url = $url.val().trim();
                const $status = $row.find('[data-look-fetch-status]');

                if (!url) {
                    if (force) $status.text('Paste a product URL first.').css('color', '#dc2626');
                    return;
                }
                if (!force && url === $row.attr('data-resolved-url')) return;
                if (url === $row.attr('data-fetching-url')) return;

                $row.attr('data-fetching-url', url);
                $status.text('Looking up product…').css('color', '#6b7280');
                $.ajax({ url: RESOLVE_URL, type: 'POST', data: { url: url, _token: CSRF } })
                    .done((res) => {
                        if ($url.val().trim() !== url) return;
                        const product = res.product;
                        $row.find('[data-look-id]').val(String(product.product_id));
                        $row.find('[data-look-name-value]').val(product.name);
                        $row.find('[data-look-price-value]').val(product.price);
                        $row.find('[data-look-details-value]').val(product.detail);
                        $row.find('[data-look-image-value]').val(product.image);
                        $row.find('[data-look-name]').text(product.name);
                        $row.find('[data-look-price]').text(product.price);
                        $row.find('[data-look-details]').text(product.detail);
                        $row.find('[data-look-image-preview]').attr('src', product.image).removeClass('hidden');
                        $row.attr('data-resolved-url', url);
                        $status.text('Product details loaded. Save this section to publish.').css('color', '#16a34a');
                    })
                    .fail((xhr) => {
                        if ($url.val().trim() === url) {
                            $status.text(xhr.responseJSON?.message || "Couldn't resolve product URL.").css('color', '#dc2626');
                        }
                    })
                    .always(() => {
                        if ($row.attr('data-fetching-url') === url) $row.removeAttr('data-fetching-url');
                    });
            }

            $(document).on('input', '[data-look-url]', function () {
                const $row = $(this).closest('[data-look-row]');
                const url = $(this).val().trim();
                if (url !== $row.attr('data-resolved-url')) {
                    clearChristmasLookProduct($row);
                    $row.removeAttr('data-resolved-url');
                }
                $row.find('[data-look-fetch-status]').text('');
            });
            $(document).on('focusout', '[data-look-url]', function () {
                fetchChristmasLookProduct($(this).closest('[data-look-row]'), false);
            });
            $(document).on('click', '[data-fetch-look-product]', function () {
                fetchChristmasLookProduct($(this).closest('[data-look-row]'), true);
            });
            $(document).on('input', '[data-look-hotspot-x], [data-look-hotspot-y]', function () {
                const $row = $(this).closest('[data-look-row]');
                const xValue = $row.find('[data-look-hotspot-x]').val();
                const yValue = $row.find('[data-look-hotspot-y]').val();
                if (xValue === '' || yValue === '') return;
                const x = Number(xValue);
                const y = Number(yValue);
                if (!Number.isFinite(x) || !Number.isFinite(y)) return;
                $row.find('[data-look-hotspot]').css({
                    left: Math.min(100, Math.max(0, x)) + '%',
                    top: Math.min(100, Math.max(0, y)) + '%',
                });
            });
            $(document).on('submit', 'form', function (event) {
                const $rows = $(this).find('#christmas_lookbook_rows [data-look-row]');
                const $unresolved = $rows.filter(function () {
                    const $row = $(this);
                    const url = $row.find('[data-look-url]').val().trim();
                    return url !== '' && url !== $row.attr('data-resolved-url');
                });
                if ($unresolved.length) {
                    event.preventDefault();
                    $unresolved.each(function () {
                        fetchChristmasLookProduct($(this), false);
                    });
                }
            });
            reflowChristmasLookbook();

            $(document).on('input', '.cms-product-url', function () {
                const $row = $(this).closest('[data-row]');
                const $productId = $row.find('.cms-product-id').val('');
                $row.find('.cms-product-fetch-status').text('');
                if (!$row.hasClass('cms-community-product-row')) {
                    $productId.prop('disabled', true);
                }
            });

            // Media upload overlay: direct to S3, URL comes back already Bunny-CDN-prefixed.
            $(document).on('change', '.cms-wimg-input', function () {
                const file = this.files && this.files[0];
                if (!file) return;
                const $wrap = $(this).closest('.cms-wimg');
                const isVideo = file.type.startsWith('video/');

                const formData = new FormData();
                formData.append('image', file);
                formData.append('page', $(this).data('page'));
                formData.append('section_key', $(this).data('section-key'));
                formData.append('_token', CSRF);

                $.ajax({ url: UPLOAD_URL, type: 'POST', data: formData, processData: false, contentType: false })
                    .done((res) => {
                        if (res.success) {
                            $wrap.find('.cms-wimg-preview').toggleClass('hidden', isVideo).attr('src', res.url);
                            const $videoPreview = $wrap.find('.cms-wimg-video-preview');
                            if ($videoPreview.length) {
                                if (isVideo) {
                                    $videoPreview.removeClass('hidden').attr('src', res.url);
                                    $videoPreview[0].load();
                                } else {
                                    $videoPreview.addClass('hidden').removeAttr('src');
                                }
                            }
                            $wrap.find('.cms-wimg-url').val(res.url);
                            const uploadedSectionKey = $(this).data('section-key');
                            if (uploadedSectionKey === 'hero') {
                                const $form = $wrap.closest('form');
                                const $heroImage = $form.find('[data-hero-image-preview]');
                                const $heroVideo = $form.find('[data-hero-video-preview]');
                                $heroImage.toggleClass('hidden', isVideo);
                                $heroVideo.toggleClass('hidden', !isVideo);
                                if (isVideo) {
                                    $heroVideo.attr('src', res.url);
                                    if ($heroVideo.length) $heroVideo[0].load();
                                } else {
                                    $heroImage.attr('src', res.url);
                                    $heroVideo.removeAttr('src');
                                    if ($heroVideo.length) $heroVideo[0].load();
                                }
                            }
                            if (uploadedSectionKey === "{{ \App\Models\CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER }}") {
                                const $form = $wrap.closest('form');
                                const $bannerImage = $form.find('[data-banner-image]');
                                const $bannerVideo = $form.find('[data-banner-video]');
                                $bannerImage.toggleClass('hidden', isVideo);
                                $bannerVideo.toggleClass('hidden', !isVideo);
                                if (isVideo) {
                                    $bannerVideo.attr('src', res.url);
                                    if ($bannerVideo.length) $bannerVideo[0].load();
                                } else {
                                    $bannerImage.attr('src', res.url);
                                    $bannerVideo.removeAttr('src');
                                    if ($bannerVideo.length) $bannerVideo[0].load();
                                }
                            }
                            const $communityRow = $wrap.closest('.cms-community-product-row');
                            if ($communityRow.length) {
                                $communityRow.find('.cms-product-url').val('');
                                $communityRow.find('.cms-product-id').val('');
                            }
                        }
                    })
                    .fail((xhr) => alert(xhr.responseJSON?.message || 'Upload failed'));
            });

            // Product-URL auto-fill for CMS product cards that still use manual URL lookup.
            $(document).on('click', '.cms-product-fetch-btn', function () {
                const $row = $(this).closest('.cms-product-card');
                const url = $row.find('.cms-product-url').val().trim();
                const $status = $row.find('.cms-product-fetch-status');
                if (!url) { $status.text('Paste a product URL first.').css('color', '#dc2626'); return; }

                $status.text('Looking up…').css('color', '#6b7280');
                $.ajax({ url: RESOLVE_URL, type: 'POST', data: { url: url, _token: CSRF } })
                    .done((res) => {
                        if (res.success) {
                            const p = res.product;
                            $row.find('.cms-product-id').val(p.id).prop('disabled', false);
                            $row.find('.cms-product-name').val(p.name);
                            $row.find('.cms-product-price').val(p.price);
                            $row.find('.cms-product-detail').val(p.detail);
                            $row.find('.cms-product-badge').val(p.badge || '');
                            $row.find('.cms-product-id').val(p.product_id);
                            $row.find('.cms-product-href').val(p.href);
                            const $image = $row.find('.cms-wimg').first();
                            $image.find('.cms-wimg-url').val(p.image);
                            $image.find('.cms-wimg-preview').attr('src', p.image);
                            $status.text('Loaded ✓ Save this section to publish.').css('color', '#16a34a');
                        }
                    })
                    .fail((xhr) => $status.text(xhr.responseJSON?.message || "Couldn't resolve URL.").css('color', '#dc2626'));
            });

            function campaignProductIdForTab(tabIndex) {
                const $tab = $('[data-engagement-tab="' + tabIndex + '"]');
                const hiddenId = $tab.find('.cms-engagement-campaign-product-id').val();
                if (hiddenId) return String(hiddenId);

                const url = $tab.find('.cms-engagement-campaign-url').val().trim();
                const match = url.match(/\/product\/(\d+)/) || url.match(/^(\d+)$/);
                return match ? match[1] : '';
            }

            function fillProductCard($row, product) {
                $row.find('.cms-product-id').val(product.product_id).prop('disabled', false);
                $row.find('.cms-product-name').val(product.name);
                $row.find('.cms-product-price').val(product.price);
                $row.find('.cms-product-detail').val(product.detail);
                $row.find('.cms-product-badge').val(product.badge || '');
                $row.find('.cms-product-href').val(product.href);
                const $image = $row.find('.cms-wimg').first();
                $image.find('.cms-wimg-url').val(product.image);
                $image.find('.cms-wimg-preview').attr('src', product.image);
            }

            $(document).on('input', '[data-engagement-tag-slug]', function () {
                const tabIndex = $(this).data('engagement-tag-slug');
                const $tab = $('[data-engagement-tab="' + tabIndex + '"]');
                $tab.find('.cms-engagement-campaign-product-id').val('').prop('disabled', true);
                $tab.find('.cms-engagement-campaign-href').val('');
                $tab.find('[data-engagement-campaign-status]').text('Fetch the campaign product again for this slug.').css('color', '#6b7280');
            });

            $(document).on('input', '.cms-engagement-campaign-url', function () {
                const $tab = $(this).closest('.rounded.border');
                $tab.find('.cms-engagement-campaign-product-id').val('').prop('disabled', true);
                $tab.find('.cms-engagement-campaign-href').val('');
                $tab.find('[data-engagement-campaign-status]').text('');
            });

            $(document).on('click', '[data-engagement-fetch-campaign]', function () {
                const tabIndex = $(this).data('engagement-fetch-campaign');
                const $tab = $('[data-engagement-tab="' + tabIndex + '"]');
                const tagSlug = $tab.find('[data-engagement-tag-slug]').val().trim();
                const url = $tab.find('.cms-engagement-campaign-url').val().trim();
                const $status = $tab.find('[data-engagement-campaign-status]');

                if (!tagSlug) {
                    $status.text('Enter the tab tag slug first.').css('color', '#dc2626');
                    return;
                }
                if (!url) {
                    $status.text('Paste a campaign product URL first.').css('color', '#dc2626');
                    return;
                }

                $status.text('Checking product tag…').css('color', '#6b7280');
                $.ajax({
                    url: RESOLVE_URL,
                    type: 'POST',
                    data: { url: url, tag_slug: tagSlug, _token: CSRF }
                })
                    .done((res) => {
                        const product = res.product;
                        if (!product || String(product.tag_slug || '').toLowerCase() !== tagSlug.toLowerCase()) {
                            $status.text('The product does not match this tab tag slug.').css('color', '#dc2626');
                            return;
                        }

                        $tab.find('.cms-engagement-campaign-product-id').val(product.product_id).prop('disabled', false);
                        $tab.find('.cms-engagement-campaign-href').val(product.href);
                        $tab.find('.cms-engagement-campaign-heading').val(product.name);
                        $tab.find('.cms-engagement-campaign-subcopy').val(product.price + ' · ' + product.detail);
                        $tab.find('.cms-engagement-campaign-card .cms-wimg-url').val(product.image);
                        $tab.find('.cms-engagement-campaign-card .cms-wimg-preview').attr('src', product.image);
                        $status.text('Campaign product loaded ✓ Save this section to publish.').css('color', '#16a34a');
                        $tab.find('[data-engagement-fetch-products]').trigger('click');
                    })
                    .fail((xhr) => $status.text(xhr.responseJSON?.message || "Couldn't resolve campaign product.").css('color', '#dc2626'));
            });

            $(document).on('click', '[data-engagement-fetch-products]', function () {
                const tabIndex = $(this).data('engagement-fetch-products');
                const $tab = $('[data-engagement-tab="' + tabIndex + '"]');
                const tagSlug = $tab.find('[data-engagement-tag-slug]').val().trim();
                const $status = $tab.find('[data-engagement-products-status]');
                const campaignProductId = campaignProductIdForTab(tabIndex);

                if (!tagSlug) {
                    $status.text('Enter the tab tag slug first.').css('color', '#dc2626');
                    return;
                }

                $status.text('Checking tag and loading products…').css('color', '#6b7280');
                $.ajax({
                    url: ENGAGEMENT_PRODUCTS_URL,
                    type: 'POST',
                    data: {
                        tag_slug: tagSlug,
                        campaign_product_id: campaignProductId,
                        _token: CSRF
                    }
                })
                    .done((res) => {
                        const products = (res.products || [])
                            .filter((product) => String(product.product_id) !== campaignProductId)
                            .filter((product, index, list) =>
                                list.findIndex((candidate) => String(candidate.product_id) === String(product.product_id)) === index
                            )
                            .slice(0, 9);
                        const $rows = $('#engagement_tab' + tabIndex + '_rows').empty();
                        const template = document.getElementById('engagement_tab' + tabIndex + '_template');

                        products.forEach((product) => {
                            const html = template.innerHTML.split('__INDEX__').join(String(rowCounter++));
                            $rows.append(html);
                            fillProductCard($rows.children('[data-row]').last(), product);
                        });

                        $status.text('Loaded ' + products.length + ' products ✓ Save this section to publish.').css('color', '#16a34a');
                    })
                    .fail((xhr) => $status.text(xhr.responseJSON?.message || "Couldn't fetch products for this tag.").css('color', '#dc2626'));
            });

            $(document).on('click', '.cms-community-product-fetch-btn', function () {
                const $row = $(this).closest('.cms-community-product-row');
                const url = $row.find('.cms-product-url').val().trim();
                const $status = $row.find('.cms-product-fetch-status');
                if (!url) { $status.text('Paste a product URL first.').css('color', '#dc2626'); return; }

                $status.text('Looking up…').css('color', '#6b7280');
                $.ajax({ url: RESOLVE_URL, type: 'POST', data: { url: url, _token: CSRF } })
                    .done((res) => {
                        if (res.success) {
                            $row.find('.cms-wimg-url').val(res.product.image);
                            $row.find('.cms-wimg-preview').attr('src', res.product.image);
                            $row.find('.cms-product-id').val(res.product.product_id);
                            $status.text('Loaded ✓ Save this section to publish.').css('color', '#16a34a');
                        }
                    })
                    .fail((xhr) => $status.text(xhr.responseJSON?.message || "Couldn't resolve URL.").css('color', '#dc2626'));
            });
        });
    </script>
</body>
</html>
