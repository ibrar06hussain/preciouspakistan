@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'align' => 'left',
    'icon' => null,
    'iconUrl' => null,
    'dark' => false,
])

<div class="{{ $align === 'center' ? 'mx-auto max-w-3xl text-center' : 'max-w-3xl' }} space-y-3">
    @if (filled($icon) || filled($iconUrl))
        <div class="{{ $align === 'center' ? 'flex justify-center' : '' }}">
            <x-ui.section-icon :name="$icon" :custom-url="$iconUrl" :tone="$dark ? 'dark' : 'amber'" />
        </div>
    @endif

    @if ($eyebrow)
        <p class="text-xs font-bold uppercase tracking-[0.18em] {{ $dark ? 'text-amber-400' : 'text-amber-600' }}">{{ $eyebrow }}</p>
    @endif

    <h2 class="text-2xl font-bold tracking-tight {{ $dark ? 'text-white' : 'text-emerald-950' }} sm:text-3xl lg:text-4xl">
        {{ $title }}
    </h2>

    @if ($subtitle)
        <p class="text-base leading-relaxed {{ $dark ? 'text-emerald-100/85' : 'text-slate-600' }} sm:text-lg">
            {{ $subtitle }}
        </p>
    @endif
</div>
