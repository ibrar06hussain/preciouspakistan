@php
    $filters = $filters ?? ['q' => null, 'category' => null];
@endphp

<section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 space-y-8">
    {{-- Category Filter Pills --}}
    <div class="flex flex-wrap gap-2">
        <a
            href="{{ route('blogs.index') }}"
            class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ empty($filters['category']) ? 'border-emerald-800 bg-emerald-800 text-white' : 'border-slate-300 bg-white text-slate-800 hover:border-emerald-700' }}"
        >
            All Articles
        </a>
        @foreach (\App\Modules\Blog\Models\BlogPost::CATEGORIES as $catKey => $catLabel)
            <a
                href="{{ route('blogs.index', array_filter(['category' => $catKey, 'q' => $filters['q'] ?? null])) }}"
                class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ ($filters['category'] ?? null) === $catKey ? 'border-emerald-800 bg-emerald-800 text-white' : 'border-slate-300 bg-white text-slate-800 hover:border-emerald-700' }}"
            >
                {{ $catLabel }}
            </a>
        @endforeach
    </div>

    {{-- Search Bar --}}
    <x-ui.card>
        <form method="GET" action="{{ route('blogs.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-12 items-end">
            <div class="sm:col-span-6 space-y-1">
                <label for="blog-q" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Search Articles</label>
                <input
                    id="blog-q"
                    type="search"
                    name="q"
                    value="{{ $filters['q'] ?? '' }}"
                    placeholder="Hunza blossoms, K2 permits, Karakoram road trip..."
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900"
                >
            </div>
            <div class="sm:col-span-3 space-y-1">
                <label for="blog-category" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Category</label>
                <select id="blog-category" name="category" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    <option value="">All Categories</option>
                    @foreach (\App\Modules\Blog\Models\BlogPost::CATEGORIES as $catKey => $catLabel)
                        <option value="{{ $catKey }}" @selected(($filters['category'] ?? null) === $catKey)>{{ $catLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3 flex gap-2">
                <x-ui.button type="submit" variant="primary" class="flex-1">Filter</x-ui.button>
                @if (filled($filters['q'] ?? null) || filled($filters['category'] ?? null))
                    <x-ui.button href="{{ route('blogs.index') }}" variant="outline">Reset</x-ui.button>
                @endif
            </div>
        </form>
    </x-ui.card>

    @if ($posts->isEmpty())
        <x-ui.card class="border-amber-600/30 bg-emerald-50/60 p-8 text-center space-y-3">
            <p class="text-base font-bold text-emerald-950">No blog posts matched your search yet.</p>
            <p class="text-sm text-slate-600">Try clearing your filters or check back soon for fresh Pakistan travel stories and field guides.</p>
            <div class="pt-1">
                <x-ui.button href="{{ route('blogs.index') }}" variant="outline">View All Articles</x-ui.button>
            </div>
        </x-ui.card>
    @else
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts as $post)
                <article class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs hover:border-amber-600/50 hover:shadow-md transition flex flex-col justify-between">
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
                            <span class="absolute top-3 left-3 rounded-full bg-emerald-950/85 backdrop-blur-xs px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-300">
                                {{ $post->categoryLabel() }}
                            </span>
                        </a>
                        <div class="p-5 space-y-2.5">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span>{{ ($post->published_at ?? $post->created_at)?->format('M j, Y') }}</span>
                                <span>&bull;</span>
                                <span>{{ $post->read_time_minutes }} min read</span>
                            </div>
                            <h2 class="text-lg font-bold text-emerald-950 group-hover:text-amber-600 transition-colors leading-snug">
                                <a href="{{ $post->publicUrl() }}">{{ $post->title }}</a>
                            </h2>
                            @if (filled($post->excerpt))
                                <p class="text-sm text-slate-600 leading-relaxed line-clamp-3">{{ $post->excerpt }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="px-5 pb-5 pt-2 flex items-center justify-between border-t border-slate-100">
                        <span class="text-xs font-medium text-slate-500 truncate">{{ $post->displayAuthor() }}</span>
                        <a href="{{ $post->publicUrl() }}" class="text-xs font-bold text-amber-600 hover:text-amber-700 whitespace-nowrap">
                            Read Article &rarr;
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        @if (method_exists($posts, 'hasPages') && $posts->hasPages())
            <div class="pt-4">
                {{ $posts->links() }}
            </div>
        @endif
    @endif
</section>
