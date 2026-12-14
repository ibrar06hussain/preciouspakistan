@props([
    'name' => null,
    'customUrl' => null,
    'size' => 'md',
    'tone' => 'amber',
])

@php
    $resolvedCustomUrl = filled($customUrl)
        ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl((string) $customUrl)
        : null;
    $svgPath = ! $resolvedCustomUrl
        ? \App\Modules\Cms\Support\SectionIconRegistry::svgMarkup(is_string($name) ? $name : null)
        : null;

    $boxSize = match ($size) {
        'sm' => 'h-9 w-9 rounded-lg',
        'lg' => 'h-14 w-14 rounded-2xl',
        default => 'h-11 w-11 rounded-xl',
    };

    $svgSize = match ($size) {
        'sm' => 'h-4 w-4',
        'lg' => 'h-7 w-7',
        default => 'h-5 w-5',
    };

    $imgSize = match ($size) {
        'sm' => 'h-6 w-6',
        'lg' => 'h-10 w-10',
        default => 'h-7 w-7',
    };

    $toneClass = match ($tone) {
        'emerald' => 'bg-emerald-50 border border-emerald-200 text-emerald-800',
        'dark' => 'bg-emerald-900/90 border border-amber-500/40 text-amber-400',
        default => 'bg-amber-50 border border-amber-600/30 text-amber-600',
    };
@endphp

@if (filled($resolvedCustomUrl))
    <span {{ $attributes->merge(['class' => "inline-flex items-center justify-center shrink-0 overflow-hidden {$boxSize} {$toneClass}"]) }}>
        <img src="{{ $resolvedCustomUrl }}" alt="" class="{{ $imgSize }} rounded-lg object-contain" loading="lazy" decoding="async" fetchpriority="low">
    </span>
@elseif (filled($svgPath))
    <span {{ $attributes->merge(['class' => "inline-flex items-center justify-center shrink-0 {$boxSize} {$toneClass}"]) }} aria-hidden="true">
        <svg class="{{ $svgSize }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            {!! $svgPath !!}
        </svg>
    </span>
@endif
