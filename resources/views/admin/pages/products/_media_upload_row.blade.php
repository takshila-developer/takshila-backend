@php
    $prefix = $prefix ?? 'product';
    $inputName = $prefix . '_media_input';
    $fileId = $prefix . '_media';
    $chipsId = $prefix . '-media-chips';
    $hintId = $prefix . '-media-hint';
    $radioClass = $prefix . '-media-input-radio';
    $fileClass = $prefix . '-media-files';
    $selected = $selected ?? 'image';
    $existing = $existing ?? [];
    $radioCol = $radioCol ?? 'col-md-4 col-lg-3';
    $fileCol = $fileCol ?? 'col-md-8 col-lg-9';
    $requiredRadios = $requiredRadios ?? false;
    $fieldClass = $fieldClass ?? 'listing-field';
@endphp

<div class="form-group mb-4">
    @if (! empty($sectionLabel))
        <label class="d-block mb-2">{!! $sectionLabel !!}</label>
    @endif

    <div class="row align-items-center">
        <div class="{{ $radioCol }}">
            <div class="d-flex align-items-center flex-wrap">
                @foreach (['image' => 'Image', 'video' => 'Video'] as $val => $radioLabel)
                    <label class="mb-0 mr-3">
                        <input type="radio" name="{{ $inputName }}" value="{{ $val }}"
                               class="{{ $fieldClass }} {{ $radioClass }}"
                               {{ $selected === $val ? 'checked' : '' }}
                               @if ($requiredRadios) required @endif>
                        {{ $radioLabel }}
                    </label>
                @endforeach
            </div>
        </div>
        <div class="{{ $fileCol }}">
            <input type="file" name="{{ $fileId }}[]" id="{{ $fileId }}"
                   class="form-control-file {{ $fieldClass }} {{ $fileClass }} w-100"
                   multiple
                   data-chips-target="{{ $chipsId }}"
                   data-required-on-create="{{ ! empty($fileRequired) ? '1' : '0' }}"
                   @if (! empty($fileRequired)) required @endif>
        </div>
    </div>
    <div id="{{ $chipsId }}" class="media-file-chips d-flex flex-wrap mt-2"></div>
    <small class="text-muted d-block mt-1" id="{{ $hintId }}"></small>
    @if (! empty($existing))
        <div class="d-flex flex-wrap mt-3" style="gap: 0.75rem;">
            @foreach ($existing as $url)
                <img src="{{ $url }}" alt="" class="rounded border" style="width: 72px; height: 72px; object-fit: cover;">
            @endforeach
        </div>
    @endif
</div>
