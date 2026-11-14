{{-- One product card styled like the real homepage ProductCard, with inline-editable
     name/price/detail/badge + an image upload overlay + an optional "paste a product URL" fetch. --}}
<div data-row class="cms-product-card flex w-[220px] shrink-0 flex-col gap-0 desktop:w-[250px]">
    <div class="group relative aspect-[81/100] overflow-hidden bg-[#EFE5D8]">
        @include('admin.pages.cms.partials.wysiwyg-image', [
            'name' => "{$name}[image]",
            'value' => $item['image'] ?? '',
            'imgClass' => 'h-full w-full object-cover',
            'wrapClass' => 'absolute inset-0 h-full w-full',
            'page' => $page,
            'sectionKey' => $sectionKey,
        ])
        <input type="hidden" name="{{ $name }}[product_id]" value="{{ $item['product_id'] ?? '' }}" class="cms-product-id" @if (empty($item['product_id'])) disabled @endif>
        <input type="text" name="{{ $name }}[badge]" value="{{ $item['badge'] ?? '' }}" placeholder="badge"
            class="cms-edit cms-product-badge absolute left-2.5 top-2.5 z-30 w-24 bg-white px-2 py-1 font-afacad text-[10px] font-medium uppercase tracking-[1px] text-[#2B1016]">
    </div>
    <div class="mt-2 flex items-start justify-between gap-2">
        <input type="text" name="{{ $name }}[name]" value="{{ $item['name'] ?? '' }}"
            class="cms-edit cms-product-name flex-1 bg-transparent font-cormorant text-[19px] font-medium text-[#2B1016]">
        <input type="text" name="{{ $name }}[price]" value="{{ $item['price'] ?? '' }}" placeholder="price"
            class="cms-edit cms-product-price w-20 shrink-0 bg-transparent font-afacad text-sm font-medium text-[#2B1016]">
    </div>
    <input type="text" name="{{ $name }}[detail]" value="{{ $item['detail'] ?? '' }}"
        class="cms-edit cms-product-detail bg-transparent font-afacad text-[13px] text-[#7A5D63]">
    <input type="hidden" name="{{ $name }}[product_id]" value="{{ $item['product_id'] ?? '' }}" class="cms-product-id">
    <input type="hidden" name="{{ $name }}[href]" value="{{ $item['href'] ?? '' }}" class="cms-product-href">

    <div class="mt-1 flex items-center gap-1">
        <input type="text" value="{{ $item['href'] ?? '' }}" class="cms-edit cms-product-url flex-1 bg-transparent text-[10px] text-gray-400"
            placeholder="Paste product URL to auto-fill…">
        <button type="button" class="cms-product-fetch-btn shrink-0 rounded border border-[#2B1016] px-1.5 py-0.5 text-[10px]">Fetch</button>
    </div>
    <div class="cms-product-fetch-status text-[10px]"></div>

    <button type="button" data-remove-row class="mt-1 self-start text-[10px] text-red-500">Remove</button>
</div>
