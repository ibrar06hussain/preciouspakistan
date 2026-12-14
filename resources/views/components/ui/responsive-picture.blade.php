@props([
    'desktop' => null,
    'mobile' => null,
    'alt' => 'Precious Pakistan',
    'fallbackDesktop' => '/images/hero/hunza-karakoram.svg',
    'fallbackMobile' => null,
    'class' => 'block w-full h-full overflow-hidden',
    'imgClass' => 'w-full h-full object-cover',
    'eager' => false,
    'focalX' => 50,
    'focalY' => 50,
])

@php
    $desktopUrl = \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($desktop, $fallbackDesktop);
    $mobileFallback = $fallbackMobile ?: $desktopUrl;
    $mobileUrl = \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($mobile, $mobileFallback);
    $objectPosition = sprintf('object-position: %s%% %s%%;', (float) $focalX, (float) $focalY);
@endphp

<picture {{ $attributes->merge(['class' => $class]) }}>
    @if ($mobileUrl)
        <source media="(max-width: 767px)" srcset="{{ $mobileUrl }}">
    @endif
    @if ($desktopUrl)
        <source media="(min-width: 768px)" srcset="{{ $desktopUrl }}">
    @endif
    <img
        src="{{ $desktopUrl }}"
        alt="{{ $alt }}"
        loading="{{ $eager ? 'eager' : 'lazy' }}"
        fetchpriority="{{ $eager ? 'high' : 'low' }}"
        decoding="async"
        style="{{ $objectPosition }}"
        class="{{ $imgClass }}"
    >
</picture>
