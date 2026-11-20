<?php

namespace App\Modules\Cms\Services;

use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Models\CmsPageSection;
use App\Modules\Cms\Models\CmsPageVersion;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class PageRendererService
{
    public const HOME_CACHE_KEY = 'precious.cms.rendered.home.v2';

    public const SLUG_CACHE_PREFIX = 'precious.cms.rendered.slug.v2.';

    /**
     * @return array{page: CmsPage, version: CmsPageVersion}|null
     */
    public function resolvePublishedHomepage(): ?array
    {
        $payload = Cache::remember(self::HOME_CACHE_KEY, now()->addMinutes(15), function (): ?array {
            if (! Schema::hasTable('cms_pages')) {
                return null;
            }

            $page = CmsPage::query()
                ->where('is_homepage', true)
                ->where('status', CmsPage::STATUS_PUBLISHED)
                ->whereNotNull('published_version_id')
                ->with(['publishedVersion.sections'])
                ->first();

            if ($page === null || $page->publishedVersion === null) {
                return null;
            }

            return $this->dehydrate($page, $page->publishedVersion);
        });

        return is_array($payload) ? $this->hydrate($payload) : null;
    }

    /**
     * @return array{page: CmsPage, version: CmsPageVersion}|null
     */
    public function resolvePublishedBySlug(string $slug): ?array
    {
        $slug = strtolower(trim($slug));

        $payload = Cache::remember(self::SLUG_CACHE_PREFIX.$slug, now()->addMinutes(15), function () use ($slug): ?array {
            if (! Schema::hasTable('cms_pages')) {
                return null;
            }

            $page = CmsPage::query()
                ->where('slug', $slug)
                ->where('status', CmsPage::STATUS_PUBLISHED)
                ->whereNotNull('published_version_id')
                ->with(['publishedVersion.sections'])
                ->first();

            if ($page === null || $page->publishedVersion === null) {
                return null;
            }

            return $this->dehydrate($page, $page->publishedVersion);
        });

        return is_array($payload) ? $this->hydrate($payload) : null;
    }

    /**
     * Uncached draft preview loader (strictly for authenticated CMS staff).
     *
     * @return array{page: CmsPage, version: CmsPageVersion}|null
     */
    public function resolveDraftForPreview(CmsPage $page): ?array
    {
        $page->load(['draftVersion.sections', 'publishedVersion.sections']);
        $version = $page->draftVersion ?? $page->publishedVersion;

        if ($version === null) {
            return null;
        }

        return [
            'page' => $page,
            'version' => $version,
        ];
    }

    public function invalidatePage(CmsPage $page): void
    {
        Cache::forget(self::SLUG_CACHE_PREFIX.strtolower($page->slug));
        if ($page->is_homepage) {
            Cache::forget(self::HOME_CACHE_KEY);
        }
    }

    public function invalidateSlug(string $slug): void
    {
        Cache::forget(self::SLUG_CACHE_PREFIX.strtolower($slug));
    }

    /**
     * Convert Eloquent models to plain scalar/array payload so Laravel 13's
     * `serializable_classes => false` cache hardening never produces `__PHP_Incomplete_Class`.
     *
     * @return array{page: array<string, mixed>, version: array<string, mixed>, sections: list<array<string, mixed>>}
     */
    private function dehydrate(CmsPage $page, CmsPageVersion $version): array
    {
        return [
            'page' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'is_homepage' => (bool) $page->is_homepage,
                'status' => $page->status,
                'published_version_id' => $page->published_version_id,
                'draft_version_id' => $page->draft_version_id,
                'seo_title' => $page->seo_title,
                'seo_description' => $page->seo_description,
                'canonical_url' => $page->canonical_url,
                'og_image_url' => $page->og_image_url,
                'noindex' => (bool) $page->noindex,
            ],
            'version' => [
                'id' => $version->id,
                'page_id' => $version->page_id,
                'version_number' => $version->version_number,
                'status' => $version->status,
                'theme_preset' => $version->theme_preset,
                'meta_snapshot' => is_array($version->meta_snapshot) ? $version->meta_snapshot : [],
            ],
            'sections' => $version->sections->map(fn (CmsPageSection $section): array => [
                'id' => $section->id,
                'page_version_id' => $section->page_version_id,
                'section_key' => $section->section_key,
                'component_type' => $section->component_type,
                'sort_order' => (int) $section->sort_order,
                'is_visible' => (bool) $section->is_visible,
                'device_visibility' => $section->device_visibility,
                'style_preset' => $section->style_preset,
                'config' => is_array($section->config) ? $section->config : [],
            ])->values()->all(),
        ];
    }

    /**
     * @param  array{page: array<string, mixed>, version: array<string, mixed>, sections: list<array<string, mixed>>}  $payload
     * @return array{page: CmsPage, version: CmsPageVersion}
     */
    private function hydrate(array $payload): array
    {
        $page = new CmsPage;
        $page->forceFill($payload['page']);
        $page->exists = true;

        $version = new CmsPageVersion;
        $version->forceFill($payload['version']);
        $version->exists = true;

        $sections = new EloquentCollection(array_map(function (array $sectionData): CmsPageSection {
            $section = new CmsPageSection;
            $section->forceFill($sectionData);
            $section->exists = true;

            return $section;
        }, $payload['sections']));

        $version->setRelation('sections', $sections);
        $page->setRelation('publishedVersion', $version);

        return [
            'page' => $page,
            'version' => $version,
        ];
    }
}
