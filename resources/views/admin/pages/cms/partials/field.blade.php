{{-- Recursive field renderer: walks a CMS section's `data` JSON and renders the right
     widget per shape (nested fieldset, repeatable list, image preview+upload, or plain
     input) instead of one raw JSON textarea. --}}
@php
    use App\Support\CmsFormHelper;
    use Illuminate\Support\Str;

    $forceImage = $forceImage ?? false;
    $blockId = 'cms_'.md5($name);
@endphp

@if (is_array($value))
    @php
        $isList = CmsFormHelper::isList($value);
    @endphp

    @if ($isList && CmsFormHelper::isProductListPath($sectionKey, $path))
        {{-- Product-list section: repeatable product cards with "paste a URL" auto-fill --}}
        <div class="cms-repeatable mb-3" data-repeatable-id="{{ $blockId }}">
            <label class="small font-weight-bold d-block mb-2">{{ $label }}</label>
            <div id="{{ $blockId }}_rows">
                @foreach ($value as $i => $item)
                    @include('admin.pages.cms.partials.product-row', [
                        'name' => "{$name}[{$i}]",
                        'item' => $item,
                        'sectionKey' => $sectionKey,
                        'page' => $page,
                    ])
                @endforeach
            </div>
            <template id="{{ $blockId }}_template">
                @include('admin.pages.cms.partials.product-row', [
                    'name' => "{$name}[__INDEX__]",
                    'item' => ['name' => '', 'price' => '', 'detail' => '', 'image' => '', 'badge' => ''],
                    'sectionKey' => $sectionKey,
                    'page' => $page,
                ])
            </template>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="{{ $blockId }}">+ Add product</button>
        </div>
    @elseif ($isList && $value !== [] && is_array(reset($value)))
        {{-- List of objects (products/items/steps/groups/links...): repeatable cards --}}
        @php
            $sample = reset($value);
        @endphp
        <div class="cms-repeatable mb-3" data-repeatable-id="{{ $blockId }}">
            <label class="small font-weight-bold d-block mb-2">{{ $label }}</label>
            <div id="{{ $blockId }}_rows">
                @foreach ($value as $i => $item)
                    <div class="cms-row card card-body mb-2" data-row>
                        @foreach ($item as $subKey => $subValue)
                            @include('admin.pages.cms.partials.field', [
                                'name' => "{$name}[{$i}][{$subKey}]",
                                'label' => CmsFormHelper::humanizeKey((string) $subKey),
                                'value' => $subValue,
                                'sectionKey' => $sectionKey,
                                'path' => "{$path}.{$subKey}",
                                'page' => $page,
                                'forceImage' => $forceImage || strtolower((string) $subKey) === 'art',
                            ])
                        @endforeach
                        <button type="button" class="btn btn-sm btn-outline-danger" data-remove-row>Remove</button>
                    </div>
                @endforeach
            </div>
            <template id="{{ $blockId }}_template">
                <div class="cms-row card card-body mb-2" data-row>
                    @foreach ($sample as $subKey => $subValue)
                        @include('admin.pages.cms.partials.field', [
                            'name' => "{$name}[__INDEX__][{$subKey}]",
                            'label' => CmsFormHelper::humanizeKey((string) $subKey),
                            'value' => is_array($subValue) ? [] : '',
                            'sectionKey' => $sectionKey,
                            'path' => "{$path}.{$subKey}",
                            'page' => $page,
                            'forceImage' => $forceImage || strtolower((string) $subKey) === 'art',
                        ])
                    @endforeach
                    <button type="button" class="btn btn-sm btn-outline-danger" data-remove-row>Remove</button>
                </div>
            </template>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="{{ $blockId }}">+ Add item</button>
        </div>
    @elseif ($isList)
        {{-- List of scalars (ideas, tabs, payments, social icons...) --}}
        @php
            $imagey = $forceImage || CmsFormHelper::isImageField(Str::afterLast($path, '.'));
        @endphp
        <div class="cms-repeatable mb-3" data-repeatable-id="{{ $blockId }}">
            <label class="small font-weight-bold d-block mb-2">{{ $label }}</label>
            <div id="{{ $blockId }}_rows">
                @foreach ($value as $i => $item)
                    <div class="mb-1" data-row>
                        @if ($imagey)
                            <div class="d-flex align-items-start" style="gap: 6px;">
                                <div class="flex-grow-1">
                                    @include('admin.pages.cms.partials.image-input', [
                                        'name' => "{$name}[{$i}]",
                                        'value' => $item,
                                        'page' => $page,
                                        'sectionKey' => $sectionKey,
                                    ])
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-remove-row>&times;</button>
                            </div>
                        @else
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" name="{{ $name }}[{{ $i }}]" value="{{ $item ?? '' }}">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-danger" data-remove-row>&times;</button>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            <template id="{{ $blockId }}_template">
                <div class="mb-1" data-row>
                    @if ($imagey)
                        <div class="d-flex align-items-start" style="gap: 6px;">
                            <div class="flex-grow-1">
                                @include('admin.pages.cms.partials.image-input', [
                                    'name' => "{$name}[__INDEX__]",
                                    'value' => '',
                                    'page' => $page,
                                    'sectionKey' => $sectionKey,
                                ])
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-remove-row>&times;</button>
                        </div>
                    @else
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" name="{{ $name }}[__INDEX__]" value="">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-danger" data-remove-row>&times;</button>
                            </div>
                        </div>
                    @endif
                </div>
            </template>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="{{ $blockId }}">+ Add</button>
        </div>
    @else
        {{-- Associative object: bordered group, recurse into each key --}}
        <fieldset class="border rounded p-3 mb-3">
            <legend class="small font-weight-bold w-auto px-2" style="font-size: 13px;">{{ $label }}</legend>
            @foreach ($value as $subKey => $subValue)
                @include('admin.pages.cms.partials.field', [
                    'name' => "{$name}[{$subKey}]",
                    'label' => CmsFormHelper::humanizeKey((string) $subKey),
                    'value' => $subValue,
                    'sectionKey' => $sectionKey,
                    'path' => "{$path}.{$subKey}",
                    'page' => $page,
                    'forceImage' => $forceImage || strtolower((string) $subKey) === 'art',
                ])
            @endforeach
        </fieldset>
    @endif
@elseif ($forceImage || CmsFormHelper::isImageField(Str::afterLast($path, '.')))
    @include('admin.pages.cms.partials.image-input', [
        'name' => $name,
        'label' => $label,
        'value' => $value,
        'page' => $page,
        'sectionKey' => $sectionKey,
    ])
@else
    <div class="form-group">
        <label class="small font-weight-bold d-block">{{ $label }}</label>
        @if (is_string($value) && strlen($value) > 60)
            <textarea class="form-control form-control-sm" name="{{ $name }}" rows="2">{{ $value }}</textarea>
        @else
            <input type="text" class="form-control form-control-sm" name="{{ $name }}" value="{{ $value ?? '' }}">
        @endif
    </div>
@endif
