@php
    $look = is_array($look ?? null) ? $look : [];
    $index = $index ?? '__INDEX__';
    $image = $look['image'] ?? '';
    $hotspot = $look['hotspot'] ?? ['x' => 50, 'y' => 50];
@endphp
<div data-row data-look-row data-resolved-url="{{ $look['product_url'] ?? '' }}" class="w-[290px] shrink-0 rounded-md bg-[#D9C4B0] p-3 shadow-sm">
    <div data-look-image class="relative mb-3 h-48 overflow-hidden rounded bg-[linear-gradient(160deg,#e7cdb7,#a8613f_90%)]">
        <img data-look-image-preview src="{{ $image }}" alt="{{ $look['name'] ?? '' }}" class="{{ $image ? '' : 'hidden' }} absolute inset-0 h-full w-full object-cover">
        <span data-look-hotspot class="absolute rounded-full border-2 border-white bg-[#2B1016]/30 p-2 text-xs text-white"
            style="left: {{ (float) ($hotspot['x'] ?? 50) }}%; top: {{ (float) ($hotspot['y'] ?? 50) }}%">●</span>
        <div class="absolute inset-x-2 bottom-2 flex justify-between rounded bg-white/90 px-2 py-1 text-xs text-[#2B1016]">
            <span data-look-name>{{ $look['name'] ?? '' }}</span>
            <span data-look-price>{{ $look['price'] ?? '' }}</span>
        </div>
    </div>

    <div class="flex gap-1">
        <input type="text" inputmode="url" name="data[looks][{{ $index }}][product_url]" value="{{ $look['product_url'] ?? '' }}" data-look-url class="min-w-0 flex-1 border-b border-[#2B1016] bg-transparent px-1 text-xs" placeholder="Paste product URL">
        <button type="button" data-fetch-look-product class="shrink-0 rounded border border-[#2B1016] px-2 py-1 text-[10px]">Fetch</button>
    </div>
    <div data-look-fetch-status class="min-h-5 pt-1 text-[10px] text-[#7A5D63]"></div>
    <p data-look-details class="min-h-10 text-xs text-[#7A5D63]">{{ $look['details'] ?? '' }}</p>

    <div class="grid grid-cols-2 gap-2">
        <label class="text-[10px] uppercase tracking-wide text-[#7A5D63]">Hotspot X (%)
            <input type="number" min="0" max="100" step="0.1" name="data[looks][{{ $index }}][hotspot][x]" value="{{ $hotspot['x'] ?? 50 }}" data-look-hotspot-x class="cms-edit w-full bg-white/70 text-sm">
        </label>
        <label class="text-[10px] uppercase tracking-wide text-[#7A5D63]">Hotspot Y (%)
            <input type="number" min="0" max="100" step="0.1" name="data[looks][{{ $index }}][hotspot][y]" value="{{ $hotspot['y'] ?? 50 }}" data-look-hotspot-y class="cms-edit w-full bg-white/70 text-sm">
        </label>
    </div>

    <input type="hidden" name="data[looks][{{ $index }}][id]" value="{{ $look['id'] ?? '' }}" data-look-id>
    <input type="hidden" name="data[looks][{{ $index }}][name]" value="{{ $look['name'] ?? '' }}" data-look-name-value>
    <input type="hidden" name="data[looks][{{ $index }}][price]" value="{{ $look['price'] ?? '' }}" data-look-price-value>
    <input type="hidden" name="data[looks][{{ $index }}][details]" value="{{ $look['details'] ?? '' }}" data-look-details-value>
    <input type="hidden" name="data[looks][{{ $index }}][image]" value="{{ $image }}" data-look-image-value>
    <input type="hidden" name="data[looks][{{ $index }}][size]" value="{{ $look['size'] ?? 'short' }}" data-look-size>
    <input type="hidden" name="data[looks][{{ $index }}][side]" value="{{ $look['side'] ?? 'right' }}" data-look-side>
    <button type="button" data-remove-row class="mt-2 text-xs font-semibold text-red-700">Remove look</button>
</div>
