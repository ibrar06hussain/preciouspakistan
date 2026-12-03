@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 font-semibold rounded-lg transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer';

    $variants = [
        'primary' => 'bg-emerald-800 text-white hover:bg-emerald-900 shadow-sm',
        'accent' => 'bg-amber-600 text-white hover:bg-amber-700 shadow-sm',
        'secondary' => 'bg-emerald-950 text-white hover:bg-emerald-900 shadow-sm',
        'outline' => 'border border-emerald-800/25 bg-white text-emerald-950 hover:border-amber-600/60 hover:bg-amber-50/50',
        'outline-light' => 'border border-amber-400/50 bg-white/10 text-white hover:bg-amber-600 hover:border-amber-600',
        'ghost' => 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-900',
    ];

    $sizes = [
        'sm' => 'px-3 py-2 text-sm',
        'md' => 'px-4 py-2.5 text-sm',
        'lg' => 'px-6 py-3.5 text-base',
    ];

    $classes = trim($base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
