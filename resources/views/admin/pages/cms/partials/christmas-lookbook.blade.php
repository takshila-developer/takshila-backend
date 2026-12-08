@php
    $lookbook = $section->data;
    $looks = $lookbook['looks'] ?? [];
@endphp
@include('admin.pages.cms.partials.wysiwyg-bar', ['section' => $section, 'label' => 'Christmas lookbook'])
<form id="form-{{ $section->id }}" method="POST" action="{{ route('admin.cms.update', $section) }}">
    @csrf @method('PUT')
    <section class="bg-[#F5EFE7] px-5 py-12 text-[#2B1016] md:px-14">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-5">
            <div>
                <input type="text" name="data[eyebrow]" value="{{ $lookbook['eyebrow'] ?? '' }}" class="cms-edit block bg-transparent font-afacad text-xs font-semibold uppercase tracking-[2.2px] text-[#C09435]">
                <input type="text" name="data[heading]" value="{{ $lookbook['heading'] ?? '' }}" class="cms-edit mt-2 w-full bg-transparent font-cormorant text-4xl font-medium md:text-6xl">
            </div>
            <textarea name="data[instructions]" rows="2" class="cms-edit min-w-[240px] resize-y bg-transparent text-sm text-[#7A5D63]">{{ $lookbook['instructions'] ?? '' }}</textarea>
        </div>

        <p class="mb-3 text-xs text-[#7A5D63]">Paste a product URL and leave the field to fetch its product details. The first look is the hero; remaining looks are arranged in alternating short/tall columns.</p>
        <div id="christmas_lookbook_rows" class="flex items-stretch gap-4 overflow-x-auto pb-3">
            @foreach ($looks as $i => $look)
                @include('admin.pages.cms.partials.christmas-lookbook-item', [
                    'look' => $look,
                    'index' => $i,
                ])
            @endforeach
        </div>
        <template id="christmas_lookbook_template">
            @include('admin.pages.cms.partials.christmas-lookbook-item', [
                'look' => [
                    'id' => '',
                    'name' => '',
                    'price' => '',
                    'details' => '',
                    'image' => '',
                    'product_url' => '',
                    'hotspot' => ['x' => 50, 'y' => 50],
                    'side' => 'right',
                    'size' => 'short',
                ],
                'index' => '__INDEX__',
            ])
        </template>
        <button type="button" data-add-row="christmas_lookbook" class="mt-4 rounded-full border border-[#2B1016] px-4 py-2 text-xs font-semibold">+ Add look</button>

        <div class="mt-6 flex flex-wrap items-center gap-4">
            <input type="text" name="data[ctaLabel]" value="{{ $lookbook['ctaLabel'] ?? '' }}" class="cms-edit border border-[#2B1016] bg-transparent px-4 py-2 text-xs font-semibold uppercase tracking-widest">
            <input type="text" name="data[ctaHref]" value="{{ $lookbook['ctaHref'] ?? '' }}" class="cms-edit min-w-[220px] bg-transparent text-sm">
            <input type="text" name="data[deliveryNote]" value="{{ $lookbook['deliveryNote'] ?? '' }}" class="cms-edit min-w-[260px] bg-transparent text-sm text-[#7A5D63]">
        </div>
    </section>
</form>
