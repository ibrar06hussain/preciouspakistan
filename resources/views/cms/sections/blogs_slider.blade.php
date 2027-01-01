@php
    $limit = max(4, min(12, (int) ($config['limit'] ?? 10)));
    $liveBlogs = \Illuminate\Support\Facades\Schema::hasTable('blog_posts')
        ? \App\Modules\Blog\Models\BlogPost::query()
            ->published()
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
        : collect();
    $ctaLabel = filled($config['cta_label'] ?? null) ? $config['cta_label'] : 'View All Blogs';
    $ctaHref = filled($config['cta_href'] ?? null) ? $config['cta_href'] : route('blogs.index');
@endphp

<section id="blogs" class="{{ $styleClass }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <x-ui.section-heading
                :eyebrow="$config['eyebrow'] ?? 'Travel Journal'"
                :title="$config['heading'] ?? 'Latest Blogs & Travel Guides'"
                :subtitle="$config['subtitle'] ?? null"
                :icon="$config['icon'] ?? null"
                :icon-url="$config['icon_image_url'] ?? null"
                :dark="$isDarkStyle"
            />
            <div class="flex items-center gap-3">
                <a href="{{ $ctaHref }}" class="text-sm font-bold text-amber-600 hover:text-amber-700 whitespace-nowrap">
                    {{ $ctaLabel }} &rarr;
                </a>
            </div>
        </div>

        @if ($liveBlogs->isNotEmpty())
            <x-ui.horizontal-slider label="Latest Blogs" :interval="4500">
                @foreach ($liveBlogs as $post)
                    <article class="w-[84%] sm:w-[46%] lg:w-[23.5%] shrink-0 snap-start group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs hover:border-amber-600/50 hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <a href="{{ $post->publicUrl() }}" class="block aspect-[16/10] w-full overflow-hidden bg-emerald-950 relative">
                                <x-ui.responsive-picture
                                    :desktop="$post->hero_image_url"
                                    :mobile="$post->hero_image_mobile_url"
                                    :alt="$post->title"
                                    fallback-desktop="/images/samples/desktop/dest-hunza.svg"
                                    fallback-mobile="/images/samples/mobile/dest-hunza.svg"
                                    img-class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                />
                                <span class="absolute top-3 left-3 rounded-full bg-emerald-950/85 backdrop-blur-xs px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-300">
                                    {{ $post->categoryLabel() }}
                                </span>
                            </a>
                            <div class="p-4 space-y-2">
                                <div class="flex items-center gap-2 text-[11px] font-medium text-slate-500">
                                    <span>{{ ($post->published_at ?? $post->created_at)?->format('M j, Y') }}</span>
                                    <span>&bull;</span>
                                    <span>{{ $post->read_time_minutes }} min read</span>
                                </div>
                                <h3 class="text-base font-bold text-emerald-950 group-hover:text-amber-600 transition-colors leading-snug line-clamp-2">
                                    <a href="{{ $post->publicUrl() }}">{{ $post->title }}</a>
                                </h3>
                                @if (filled($post->excerpt))
                                    <p class="text-xs text-slate-600 leading-relaxed line-clamp-2">{{ $post->excerpt }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="px-4 pb-4 pt-2 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-[11px] font-medium text-slate-500 truncate">{{ $post->displayAuthor() }}</span>
                            <a href="{{ $post->publicUrl() }}" class="text-xs font-bold text-amber-600 hover:text-amber-700 whitespace-nowrap">
                                Read Article &rarr;
                            </a>
                        </div>
                    </article>
                @endforeach
            </x-ui.horizontal-slider>
        @else
            <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">
                No blog posts published yet. Publish your first article in Admin &rarr; Website &amp; SEO &rarr; Blog Posts.
            </div>
        @endif
    </div>
</section>
