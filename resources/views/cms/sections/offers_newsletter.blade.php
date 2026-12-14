<section id="special-offers" class="{{ $styleClass }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div
            x-data="{ email: '', submitted: false }"
            class="overflow-hidden rounded-3xl bg-emerald-950 border border-amber-600/30 shadow-xl grid grid-cols-1 lg:grid-cols-12"
        >
            <div class="lg:col-span-5 relative min-h-[220px] lg:min-h-full overflow-hidden bg-emerald-900">
                <img
                    src="{{ \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($config['image_url'] ?? null, '/images/samples/desktop/dest-hunza.svg') }}"
                    alt="Precious Pakistan Special Offers"
                    loading="lazy"
                    decoding="async"
                    fetchpriority="low"
                    class="absolute inset-0 h-full w-full object-cover opacity-75"
                >
                <div class="absolute inset-0 bg-gradient-to-tr from-emerald-950/85 via-emerald-950/35 to-amber-600/20"></div>
                <div class="relative z-10 flex h-full flex-col justify-end p-8">
                    <x-ui.badge tone="dark">{{ filled($config['badge'] ?? null) ? $config['badge'] : 'Exclusive Traveler Perks' }}</x-ui.badge>
                    <p class="mt-3 text-lg font-bold text-white">{{ filled($config['image_caption'] ?? null) ? $config['image_caption'] : 'Seasonal Blossom, Summer & Autumn Departures' }}</p>
                </div>
            </div>

            <div class="lg:col-span-7 p-8 sm:p-10 lg:p-12 flex flex-col justify-center space-y-5">
                <div class="space-y-2">
                    @if (filled($config['icon'] ?? null) || filled($config['icon_image_url'] ?? null))
                        <div class="pb-1">
                            <x-ui.section-icon
                                :name="$config['icon'] ?? null"
                                :custom-url="$config['icon_image_url'] ?? null"
                                tone="dark"
                            />
                        </div>
                    @endif
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-amber-400">
                        {{ $config['eyebrow'] ?? 'Special Offers & Updates' }}
                    </p>
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
                        {{ $config['heading'] ?? 'Get special offers, and more from Precious Pakistan' }}
                    </h2>
                    <p class="text-sm sm:text-base text-emerald-100/85 leading-relaxed">
                        {{ $config['subtitle'] ?? 'Log in or subscribe to access personalized offers and special discounts!' }}
                    </p>
                </div>

                <form
                    @submit.prevent="if (email.trim().length > 3) { submitted = true; }"
                    class="flex flex-col sm:flex-row gap-3 pt-1"
                >
                    <label for="offers-email" class="sr-only">Email address</label>
                    <input
                        id="offers-email"
                        type="email"
                        required
                        x-model="email"
                        placeholder="Enter your email address..."
                        class="flex-1 rounded-xl border border-emerald-700 bg-emerald-900/70 px-4 py-3 text-sm text-white placeholder:text-emerald-200/60 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/30"
                    >
                    <button
                        type="submit"
                        class="rounded-xl bg-amber-600 hover:bg-amber-700 px-6 py-3 text-sm font-bold text-white shadow-md transition cursor-pointer whitespace-nowrap"
                    >
                        {{ $config['cta_label'] ?? 'Subscribe' }}
                    </button>
                </form>

                <p x-show="submitted" x-cloak class="text-xs font-semibold text-amber-300">
                    Thank you! You are subscribed for seasonal Precious Pakistan offers &amp; discounts.
                </p>

                <div class="flex flex-wrap items-center gap-4 pt-2 text-xs text-emerald-200/80">
                    <a href="{{ route('register') }}" class="font-bold text-amber-400 hover:text-amber-300 underline">
                        Create Traveler Account &rarr;
                    </a>
                    <span>&bull;</span>
                    <a href="/contact" class="font-semibold text-emerald-100 hover:text-amber-300 transition">
                        Request a Custom Quote
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
