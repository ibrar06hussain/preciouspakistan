@php
    $site = $siteSettings ?? [];
    $brandName = $site['site_name'] ?? config('precious.fallback_brand.name');
    $brandLogoUrl = \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($site['brand_logo_url'] ?? null);
    $tagline = $site['site_tagline'] ?? config('precious.fallback_brand.tagline');
    $supportEmail = $site['support_email'] ?? config('precious.fallback_brand.support_email');
    $operatingHours = $site['operating_hours'] ?? config('precious.fallback_brand.operating_hours');
    $announcementEnabled = (bool) ($site['announcement_enabled'] ?? false);
    $announcementText = $site['announcement_text'] ?? null;
    $footerAbout = $site['footer_about'] ?? $tagline;
    $footerCopyright = $site['footer_copyright'] ?? ($brandName.'. All rights reserved.');
    $socialLinks = is_array($site['social_links'] ?? null) ? $site['social_links'] : [];

    $colorPreset = $themeColorPreset ?? \App\Modules\Cms\Support\ThemePresets::resolveColorPreset($site['theme_color_preset'] ?? null);
    $typographyPreset = $themeTypographyPreset ?? \App\Modules\Cms\Support\ThemePresets::resolveTypographyPreset($site['theme_typography_preset'] ?? null);

    $fallbackNav = is_array($site['primary_nav'] ?? null) ? array_map(fn ($i) => [
        'label' => $i['label'] ?? '',
        'url' => $i['href'] ?? '#',
        'target' => '_self',
        'device_visibility' => 'all',
    ], $site['primary_nav']) : [];

    $headerMenu = ! empty($cmsMenus['header']) ? $cmsMenus['header'] : $fallbackNav;
    $mobileMenu = ! empty($cmsMenus['mobile']) ? $cmsMenus['mobile'] : $headerMenu;
    $footerPrimaryMenu = ! empty($cmsMenus['footer_primary']) ? $cmsMenus['footer_primary'] : $headerMenu;
    $footerLegalMenu = ! empty($cmsMenus['footer_legal']) ? $cmsMenus['footer_legal'] : [];
    $isTransparentHeader = trim($__env->yieldContent('transparent_header')) === '1';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $brandName.' — '.$tagline)</title>
    <meta name="description" content="@yield('meta_description', $tagline)">
    <meta name="theme-color" content="#284830">
    <link rel="manifest" href="/manifest.webmanifest">
    @stack('head_meta')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <script>if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('/sw.js').catch(()=>{}));}</script>
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 antialiased pb-16 md:pb-0 {{ $typographyPreset['body_class'] }}">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-amber-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Skip to main content
    </a>

    @if ($isTransparentHeader)
        <div
            x-data="{ scrolled: false }"
            x-init="scrolled = window.scrollY > 40"
            @scroll.window="scrolled = window.scrollY > 40"
            class="fixed inset-x-0 top-0 z-40"
        >
    @endif

    @if ($announcementEnabled && filled($announcementText))
        <div class="{{ $colorPreset['announcement_bg'] }} text-xs sm:text-sm">
            <div class="mx-auto max-w-7xl px-4 py-2 text-center sm:px-6 lg:px-8">
                {{ $announcementText }}
            </div>
        </div>
    @endif

    <header
        @if ($isTransparentHeader)
            :class="scrolled ? 'bg-emerald-950/92 backdrop-blur-md border-b border-white/10 shadow-lg' : 'bg-gradient-to-b from-black/55 via-black/25 to-transparent border-b border-transparent'"
            class="transition-all duration-300"
        @else
            class="sticky top-0 z-40 bg-emerald-950/95 backdrop-blur-md border-b border-amber-600/25 shadow-sm transition-all duration-300"
        @endif
    >
        <div
            @if ($isTransparentHeader)
                :class="scrolled ? 'h-16' : 'h-20'"
                class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8 transition-all duration-300"
            @else
                class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8"
            @endif
        >
            <a href="{{ route('home') }}" class="flex items-center gap-3 group shrink-0">
                @if (filled($brandLogoUrl))
                    <img src="{{ $brandLogoUrl }}" alt="{{ $brandName }} logo" class="h-11 sm:h-12 w-auto max-w-[205px] object-contain drop-shadow-[0_1px_4px_rgba(255,255,255,0.28)]">
                @else
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $colorPreset['primary_bg'] }} text-white font-bold tracking-tight shadow-xs" aria-hidden="true">
                        PP
                    </span>
                    <span class="flex flex-col">
                        <span class="text-base font-bold tracking-tight text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] leading-tight">{{ $brandName }}</span>
                        <span class="hidden sm:block text-[11px] font-medium text-amber-300 drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] leading-tight">{{ $tagline ?: 'Discover Beyond Limits!' }}</span>
                    </span>
                @endif
            </a>

            <nav aria-label="Primary navigation" class="hidden md:flex items-center gap-6">
                @foreach ($headerMenu as $item)
                    @php
                        $children = is_array($item['children'] ?? null) ? $item['children'] : [];
                        $visClass = \App\Modules\Cms\Support\ThemePresets::deviceVisibilityClass($item['device_visibility'] ?? 'all');
                    @endphp
                    @if ($children === [])
                        <a
                            href="{{ $item['url'] ?? '#' }}"
                            target="{{ $item['target'] ?? '_self' }}"
                            @if (($item['target'] ?? '_self') === '_blank') rel="noopener noreferrer" @endif
                            class="font-nav text-[13px] font-semibold uppercase tracking-[0.08em] text-white hover:text-amber-400 drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200 {{ $visClass }}"
                        >
                            {{ $item['label'] ?? '' }}
                        </a>
                    @else
                        <div
                            class="relative {{ $visClass }}"
                            x-data="{ open: false }"
                            @mouseenter="open = true"
                            @mouseleave="open = false"
                        >
                            <div class="inline-flex items-center gap-1">
                                <a
                                    href="{{ $item['url'] ?? '#' }}"
                                    target="{{ $item['target'] ?? '_self' }}"
                                    @if (($item['target'] ?? '_self') === '_blank') rel="noopener noreferrer" @endif
                                    @click="if (($el.getAttribute('href') || '#') === '#') { $event.preventDefault(); open = !open; }"
                                    class="font-nav text-[13px] font-semibold uppercase tracking-[0.08em] text-white hover:text-amber-400 drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200 py-2"
                                >
                                    {{ $item['label'] ?? '' }}
                                </a>
                                <button
                                    type="button"
                                    @click="open = !open"
                                    aria-label="Toggle {{ $item['label'] ?? '' }} submenu"
                                    class="text-white/85 hover:text-amber-400 p-0.5 drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors"
                                >
                                    <svg class="h-3.5 w-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                            </div>

                            @php
                                $hasGrandChildren = collect($children)->contains(fn ($c) => ! empty($c['children']));
                            @endphp
                            <div
                                x-show="open"
                                x-cloak
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 translate-y-0"
                                x-transition:leave-end="opacity-0 translate-y-1"
                                @if ($hasGrandChildren)
                                    x-data="{ activeChild: 0 }"
                                    class="absolute left-1/2 -translate-x-1/2 top-full pt-2 z-50 w-[680px] max-w-[calc(100vw-2rem)]"
                                @else
                                    class="absolute left-0 top-full pt-2 z-50 min-w-[230px]"
                                @endif
                            >
                                @if ($hasGrandChildren)
                                    <div class="grid grid-cols-12 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                                        {{-- Left Column: Level 2 Categories --}}
                                        <div class="col-span-4 border-r border-slate-100 bg-slate-50/80 p-2 space-y-1">
                                            @foreach ($children as $cIdx => $child)
                                                <a
                                                    href="{{ $child['url'] ?? '#' }}"
                                                    target="{{ $child['target'] ?? '_self' }}"
                                                    @if (($child['target'] ?? '_self') === '_blank') rel="noopener noreferrer" @endif
                                                    @mouseenter="activeChild = {{ $cIdx }}"
                                                    @focus="activeChild = {{ $cIdx }}"
                                                    @click="if (($el.getAttribute('href') || '#') === '#') { $event.preventDefault(); activeChild = {{ $cIdx }}; }"
                                                    :class="activeChild === {{ $cIdx }}
                                                        ? 'bg-emerald-800 text-white shadow-xs'
                                                        : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-900'"
                                                    class="flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition-colors"
                                                >
                                                    <span>{{ $child['label'] ?? '' }}</span>
                                                    @if (! empty($child['children']))
                                                        <svg class="h-4 w-4 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                                        </svg>
                                                    @endif
                                                </a>
                                            @endforeach
                                        </div>

                                        {{-- Right Panel: Level 3 Links (Horizontal 2-Column Grid) --}}
                                        <div class="col-span-8 p-4 bg-white">
                                            @foreach ($children as $cIdx => $child)
                                                @php
                                                    $grandChildren = is_array($child['children'] ?? null) ? $child['children'] : [];
                                                @endphp
                                                <div x-show="activeChild === {{ $cIdx }}" class="space-y-3">
                                                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">
                                                            {{ $child['label'] ?? '' }}
                                                        </span>
                                                        @if (($child['url'] ?? '#') !== '#')
                                                            <a href="{{ $child['url'] }}" class="text-xs font-semibold text-amber-600 hover:text-amber-700 hover:underline">
                                                                View All &rarr;
                                                            </a>
                                                        @endif
                                                    </div>

                                                    @if ($grandChildren !== [])
                                                        <div class="grid grid-cols-2 gap-1.5">
                                                            @foreach ($grandChildren as $gc)
                                                                <a
                                                                    href="{{ $gc['url'] ?? '#' }}"
                                                                    target="{{ $gc['target'] ?? '_self' }}"
                                                                    @if (($gc['target'] ?? '_self') === '_blank') rel="noopener noreferrer" @endif
                                                                    class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-900 transition-colors"
                                                                >
                                                                    {{ $gc['label'] ?? '' }}
                                                                </a>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <p class="text-xs text-slate-500 py-4">Select to view {{ $child['label'] ?? '' }}.</p>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <div class="rounded-xl border border-slate-200 bg-white py-2 shadow-xl">
                                        @foreach ($children as $child)
                                            <a
                                                href="{{ $child['url'] ?? '#' }}"
                                                target="{{ $child['target'] ?? '_self' }}"
                                                @if (($child['target'] ?? '_self') === '_blank') rel="noopener noreferrer" @endif
                                                class="block px-4 py-2 text-sm font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-900"
                                            >
                                                {{ $child['label'] ?? '' }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </nav>

            <div class="hidden md:flex items-center gap-3">
                @auth
                    @if (auth()->user()->isStaff() && auth()->user()->hasVerifiedEmail() && auth()->user()->hasStaffRole())
                        <a href="/admin" class="font-nav inline-flex items-center justify-center rounded-lg border-2 border-zinc-700 bg-transparent hover:bg-emerald-800 hover:border-emerald-800 px-4 py-2 text-xs font-bold uppercase tracking-[0.08em] text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200">
                            Admin Portal
                        </a>
                    @elseif (auth()->user()->isCustomer())
                        <a href="{{ route('customer.dashboard') }}" class="font-nav inline-flex items-center justify-center rounded-lg border-2 border-zinc-700 bg-transparent hover:bg-emerald-800 hover:border-emerald-800 px-4 py-2 text-xs font-bold uppercase tracking-[0.08em] text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200">
                            My Dashboard
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="font-nav inline-flex items-center justify-center rounded-lg px-3.5 py-2 text-xs font-semibold uppercase tracking-[0.08em] text-white hover:text-amber-400 drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors cursor-pointer">
                            Sign Out
                        </button>
                    </form>
                @else
                    <a href="{{ route('register') }}" class="font-nav inline-flex items-center justify-center rounded-lg border-2 border-zinc-700 bg-transparent hover:bg-amber-600 hover:border-amber-600 px-4 py-2 text-xs font-bold uppercase tracking-[0.08em] text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200">
                        Plan Your Trip
                    </a>
                @endauth
            </div>

            <button
                type="button"
                data-mobile-nav-toggle
                aria-expanded="false"
                aria-controls="mobile-navigation-drawer"
                aria-label="Toggle navigation menu"
                class="md:hidden inline-flex items-center justify-center rounded-lg border-2 border-zinc-700 bg-transparent hover:bg-emerald-800 hover:border-emerald-800 p-2 text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors"
            >
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>

        <nav
            id="mobile-navigation-drawer"
            aria-label="Mobile navigation"
            class="hidden md:hidden border-t border-white/10 bg-emerald-950/95 backdrop-blur-lg px-4 py-4 space-y-3 shadow-2xl text-white"
        >
            <div class="space-y-1">
                @foreach ($mobileMenu as $item)
                    @php
                        $children = is_array($item['children'] ?? null) ? $item['children'] : [];
                    @endphp
                    @if ($children === [])
                        <a
                            href="{{ $item['url'] ?? '#' }}"
                            target="{{ $item['target'] ?? '_self' }}"
                            @if (($item['target'] ?? '_self') === '_blank') rel="noopener noreferrer" @endif
                            class="font-nav block rounded-lg px-3 py-2.5 text-xs font-semibold uppercase tracking-[0.08em] text-white hover:bg-emerald-800/70 hover:text-amber-300 transition-colors"
                        >
                            {{ $item['label'] ?? '' }}
                        </a>
                    @else
                        <div x-data="{ open: false }" class="rounded-lg">
                            <div class="flex items-center justify-between">
                                <a
                                    href="{{ $item['url'] ?? '#' }}"
                                    target="{{ $item['target'] ?? '_self' }}"
                                    @click="if (($el.getAttribute('href') || '#') === '#') { $event.preventDefault(); open = !open; }"
                                    class="font-nav flex-1 rounded-lg px-3 py-2.5 text-xs font-semibold uppercase tracking-[0.08em] text-white hover:bg-emerald-800/70 hover:text-amber-300 transition-colors"
                                >
                                    {{ $item['label'] ?? '' }}
                                </a>
                                <button type="button" @click="open = !open" class="px-3 py-2 text-emerald-200 hover:text-amber-300">
                                    <span x-text="open ? '−' : '+'">+</span>
                                </button>
                            </div>
                            <div x-show="open" x-cloak class="pl-4 space-y-1 border-l-2 border-emerald-800 ml-3 mb-2">
                                @foreach ($children as $child)
                                    @php
                                        $grandChildren = is_array($child['children'] ?? null) ? $child['children'] : [];
                                    @endphp
                                    @if ($grandChildren === [])
                                        <a
                                            href="{{ $child['url'] ?? '#' }}"
                                            target="{{ $child['target'] ?? '_self' }}"
                                            class="block rounded-lg px-3 py-2 text-sm font-medium text-emerald-100/90 hover:bg-emerald-800/60 hover:text-white transition-colors"
                                        >
                                            {{ $child['label'] ?? '' }}
                                        </a>
                                    @else
                                        <div x-data="{ subOpen: false }">
                                            <div class="flex items-center justify-between">
                                                <a
                                                    href="{{ $child['url'] ?? '#' }}"
                                                    @click="if (($el.getAttribute('href') || '#') === '#') { $event.preventDefault(); subOpen = !subOpen; }"
                                                    class="flex-1 rounded-lg px-3 py-2 text-sm font-medium text-emerald-100/90 hover:bg-emerald-800/60 hover:text-white transition-colors"
                                                >
                                                    {{ $child['label'] ?? '' }}
                                                </a>
                                                <button type="button" @click="subOpen = !subOpen" class="px-3 py-1.5 text-emerald-200 hover:text-amber-300 text-xs">
                                                    <span x-text="subOpen ? '−' : '+'">+</span>
                                                </button>
                                            </div>
                                            <div x-show="subOpen" x-cloak class="pl-4 space-y-1 border-l border-emerald-800 ml-3">
                                                @foreach ($grandChildren as $gc)
                                                    <a
                                                        href="{{ $gc['url'] ?? '#' }}"
                                                        target="{{ $gc['target'] ?? '_self' }}"
                                                        class="block rounded-lg px-3 py-1.5 text-xs font-medium text-emerald-100/80 hover:bg-emerald-800/60 hover:text-white transition-colors"
                                                    >
                                                        {{ $gc['label'] ?? '' }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="border-t border-emerald-800 pt-3 flex flex-col gap-2">
                @auth
                    @if (auth()->user()->isStaff() && auth()->user()->hasVerifiedEmail() && auth()->user()->hasStaffRole())
                        <a href="/admin" class="font-nav w-full inline-flex items-center justify-center rounded-lg border-2 border-zinc-700 bg-transparent hover:bg-emerald-800 hover:border-emerald-800 px-4 py-2.5 text-xs font-bold uppercase tracking-[0.08em] text-white transition-colors">
                            Admin Portal
                        </a>
                    @elseif (auth()->user()->isCustomer())
                        <a href="{{ route('customer.dashboard') }}" class="font-nav w-full inline-flex items-center justify-center rounded-lg border-2 border-zinc-700 bg-transparent hover:bg-emerald-800 hover:border-emerald-800 px-4 py-2.5 text-xs font-bold uppercase tracking-[0.08em] text-white transition-colors">
                            My Dashboard
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="font-nav w-full inline-flex items-center justify-center rounded-lg px-4 py-2.5 text-xs font-semibold uppercase tracking-[0.08em] text-white hover:bg-emerald-800/60 hover:text-amber-300 transition-colors cursor-pointer">
                            Sign Out
                        </button>
                    </form>
                @else
                    <a href="{{ route('register') }}" class="font-nav w-full inline-flex items-center justify-center rounded-lg border-2 border-zinc-700 bg-transparent hover:bg-amber-600 hover:border-amber-600 px-4 py-2.5 text-xs font-bold uppercase tracking-[0.08em] text-white transition-colors">
                        Create Traveler Account
                    </a>
                @endauth
            </div>
        </nav>
    </header>
    @if ($isTransparentHeader)
        </div>
    @endif

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    <footer class="border-t-4 border-amber-600 bg-emerald-950 text-emerald-100/85 mt-16">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 md:grid-cols-4">
                <div class="space-y-4 md:col-span-2">
                    <div class="flex items-center gap-3">
                        @if (filled($brandLogoUrl))
                            <img src="{{ $brandLogoUrl }}" alt="{{ $brandName }} logo" class="h-11 w-auto max-w-[190px] object-contain drop-shadow-[0_1px_4px_rgba(255,255,255,0.22)]">
                        @else
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-600 text-white font-bold text-sm" aria-hidden="true">PP</span>
                            <span class="text-lg font-bold text-white">{{ $brandName }}</span>
                        @endif
                    </div>
                    <p class="max-w-md text-sm leading-relaxed text-emerald-100/75">{{ $footerAbout }}</p>

                    @if (! empty($socialLinks))
                        <div class="flex flex-wrap items-center gap-2 pt-2">
                            @foreach ($socialLinks as $social)
                                <a
                                    href="{{ $social['url'] ?? '#' }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center rounded-lg border border-emerald-800 bg-emerald-900/80 px-3 py-1.5 text-xs font-semibold text-emerald-100 hover:border-amber-500 hover:text-amber-300 transition-colors"
                                >
                                    {{ $social['label'] ?? ucfirst((string) ($social['platform'] ?? 'Social')) }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-amber-400">Explore</h2>
                    <ul class="space-y-2 text-sm">
                        @foreach ($footerPrimaryMenu as $item)
                            <li>
                                <a href="{{ $item['url'] ?? '#' }}" class="hover:text-amber-300 transition-colors">{{ $item['label'] ?? '' }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-amber-400">Operations &amp; Policies</h2>
                    <p class="text-sm text-emerald-100/90">Email: <a href="mailto:{{ $supportEmail }}" class="underline decoration-amber-500/60 hover:text-amber-300">{{ $supportEmail }}</a></p>
                    <p class="text-xs text-emerald-200/70">Hours: {{ $operatingHours }}</p>
                    @if (! empty($footerLegalMenu))
                        <ul class="space-y-1.5 pt-2 text-sm">
                            @foreach ($footerLegalMenu as $item)
                                <li>
                                    <a href="{{ $item['url'] ?? '#' }}" class="hover:text-amber-300 transition-colors">{{ $item['label'] ?? '' }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="pt-2">
                        @guest
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-amber-300 hover:text-amber-200 transition-colors">
                                Sign In
                            </a>
                        @else
                            @if (auth()->user()->isStaff() && auth()->user()->hasVerifiedEmail() && auth()->user()->hasStaffRole())
                                <a href="/admin" class="inline-flex items-center gap-1.5 text-sm font-semibold text-amber-300 hover:text-amber-200 transition-colors">
                                    Admin Portal
                                </a>
                            @elseif (auth()->user()->isCustomer())
                                <a href="{{ route('customer.dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-amber-300 hover:text-amber-200 transition-colors">
                                    My Dashboard
                                </a>
                            @endif
                        @endguest
                    </div>
                </div>
            </div>

            <div class="mt-10 border-t border-emerald-900 pt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between text-xs text-emerald-200/70">
                <p>&copy; {{ now()->year }} {{ $footerCopyright }}</p>
                <p>Display Timezone: {{ \App\Shared\Support\DisplayTimezone::timezone() }} &bull; PKR &amp; USD Transparent Quotations</p>
            </div>
        </div>
    </footer>

    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur px-4 py-2.5 shadow-lg md:hidden">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="truncate text-xs font-bold text-slate-900">{{ $brandName }}</p>
                <p class="truncate text-[11px] text-slate-600">Custom Pakistan Tours &amp; Fleet</p>
            </div>
            @auth
                <x-ui.button href="{{ auth()->user()->isStaff() ? '/admin' : route('customer.dashboard') }}" variant="primary" size="sm">
                    Dashboard
                </x-ui.button>
            @else
                <x-ui.button href="/contact" variant="accent" size="sm">
                    Inquire Now
                </x-ui.button>
            @endauth
        </div>
    </div>

    @livewireScripts
</body>
</html>
