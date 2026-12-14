<?php

declare(strict_types=1);

namespace App\Filament\Resources\CmsPageSectionResource\Pages;

use App\Filament\Forms\Support\CmsSectionSchema;
use App\Filament\Resources\CmsPageSectionResource;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Models\CmsPageSection;
use App\Modules\Cms\Models\CmsPageVersion;
use App\Modules\Cms\Services\PageRendererService;
use App\Modules\Cms\Support\ComponentRegistry;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateCmsPageSection extends CreateRecord
{
    protected static string $resource = CmsPageSectionResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var CmsPage $page */
        $page = CmsPage::query()->with(['publishedVersion', 'draftVersion'])->findOrFail((int) $data['page_id']);
        $applyLive = (bool) ($data['apply_live'] ?? true) && (auth()->user()?->can('cms.publish') ?? false);

        $normalized = CmsSectionSchema::normalizeSectionForSave($data);
        $validatedConfig = app(ComponentRegistry::class)->validateAndSanitize(
            $normalized['component_type'],
            $normalized['config'],
        );

        $sectionKey = 'sec_'.Str::lower(Str::random(10));
        $sortOrder = max(0, (int) ($data['sort_order'] ?? 0));

        $section = DB::transaction(function () use ($page, $applyLive, $normalized, $validatedConfig, $sectionKey, $sortOrder): CmsPageSection {
            $targetVersion = $applyLive
                ? ($page->publishedVersion ?? $page->draftVersion)
                : ($page->draftVersion ?? $page->publishedVersion);

            if ($targetVersion === null) {
                $targetVersion = CmsPageVersion::query()->create([
                    'page_id' => $page->id,
                    'version_number' => 1,
                    'label' => $applyLive ? 'Initial published version' : 'Initial draft',
                    'status' => $applyLive ? CmsPage::STATUS_PUBLISHED : CmsPage::STATUS_DRAFT,
                    'created_by' => auth()->id(),
                    'published_by' => $applyLive ? auth()->id() : null,
                    'published_at' => $applyLive ? now() : null,
                ]);
                $page->forceFill([
                    'draft_version_id' => $targetVersion->id,
                    'published_version_id' => $applyLive ? $targetVersion->id : $page->published_version_id,
                    'status' => $applyLive ? CmsPage::STATUS_PUBLISHED : $page->status,
                    'published_at' => $applyLive ? ($page->published_at ?? now()) : $page->published_at,
                ])->save();
            }

            $payload = [
                'section_key' => $sectionKey,
                'component_type' => $normalized['component_type'],
                'sort_order' => $sortOrder,
                'is_visible' => $normalized['is_visible'],
                'device_visibility' => $normalized['device_visibility'],
                'style_preset' => $normalized['style_preset'],
                'config' => $validatedConfig,
            ];

            /** @var CmsPageSection $created */
            $created = $targetVersion->sections()->create($payload);

            // Mirror onto draft version if live and draft versions differ so Visual Builder stays in sync
            if ($applyLive && $page->draftVersion !== null && $page->draftVersion->id !== $targetVersion->id) {
                $page->draftVersion->sections()->create($payload);
            }

            return $created;
        });

        app(PageRendererService::class)->invalidatePage($page->fresh());

        return $section;
    }
}
