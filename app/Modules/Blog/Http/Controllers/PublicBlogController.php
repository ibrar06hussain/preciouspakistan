<?php

declare(strict_types=1);

namespace App\Modules\Blog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Blog\Models\BlogPost;
use App\Modules\Cms\Services\PageRendererService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicBlogController extends Controller
{
    public function index(Request $request, PageRendererService $renderer): View
    {
        $q = $request->string('q')->trim()->toString() ?: null;
        $category = $request->string('category')->lower()->trim()->toString() ?: null;
        if ($category !== null && ! array_key_exists($category, BlogPost::CATEGORIES)) {
            $category = null;
        }

        $query = BlogPost::query()
            ->published()
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($category !== null) {
            $query->where('category', $category);
        }

        if ($q !== null) {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('title', 'like', $like)
                    ->orWhere('excerpt', 'like', $like)
                    ->orWhere('body_html', 'like', $like)
                    ->orWhere('author_name', 'like', $like);
            });
        }

        $posts = $query->paginate(9)->withQueryString();

        $viewData = [
            'posts' => $posts,
            'filters' => [
                'q' => $q,
                'category' => $category,
            ],
        ];

        $cms = $renderer->resolvePublishedBySlug('blogs');
        if ($cms !== null) {
            return view('cms.page', [
                'page' => $cms['page'],
                'version' => $cms['version'],
                'isPreview' => false,
                'liveCatalogPartial' => 'cms.partials.catalog.blogs_catalog',
                'liveCatalogData' => $viewData,
            ]);
        }

        return view('blogs.index', $viewData);
    }

    public function show(string $slug): View
    {
        $post = BlogPost::query()
            ->published()
            ->where('slug', strtolower(trim($slug)))
            ->firstOrFail();

        $relatedPosts = BlogPost::query()
            ->published()
            ->where('id', '!=', $post->id)
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$post->category])
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('blogs.show', [
            'post' => $post,
            'relatedPosts' => $relatedPosts,
        ]);
    }
}
