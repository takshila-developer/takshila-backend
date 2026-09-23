@php
    $trackingValue = trim((string) ($trackingValue ?? ''));
    $label = $label ?? 'Tracking ID/Link';
    $wrapperClass = $wrapperClass ?? 'mb-3 text-dark';
    $isLink = (bool) preg_match('/^(https?:\/\/|www\.)/i', $trackingValue);
    $href = $isLink
        ? (preg_match('/^https?:\/\//i', $trackingValue) ? $trackingValue : 'https://'.$trackingValue)
        : null;
@endphp
@if ($trackingValue !== '')
    <p class="{{ $wrapperClass }}">
        <strong>{{ $label }}:</strong>
        @if ($href)
            <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-underline break-all">
                {{ $trackingValue }}
            </a>
        @else
            <span class="break-all">{{ $trackingValue }}</span>
        @endif
    </p>
@endif
