<?php

declare(strict_types=1);

namespace App\Filament\Resources\CmsPageSectionResource\Pages;

use App\Filament\Forms\Support\CmsSectionSchema;
use App\Filament\Resources\CmsPageSectionResource;
use App\Modules\Cms\Models\CmsPageSection;
use App\Modules\Cms\Services\PageRendererService;
use App\Modules\Cms\Support\ComponentRegistry;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditCmsPageSection extends EditRecord
{
    protected static string $resource = CmsPageSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->after(function (CmsPageSection $record): void {
                    $page = $record->version?->page;
                    if ($page !== null) {
                        app(PageRendererService::class)->invalidatePage($page);
                    }
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var CmsPageSection $section */
        $section = $this->getRecord();
        $section->loadMissing('version.page');

        $rawConfig = is_array($section->config) ? $section->config : [];

        $data['page_id'] = $section->version?->page_id;
        $data['apply_live'] = true;
        $data['config'] = CmsSectionSchema::normalizeConfigForForm($rawConfig);
        $data['config_json'] = json_encode($rawConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var CmsPageSection $section */
        $section = $record;
        $section->loadMissing('version.page');
        $page = $section->version?->page;

        $normalized = CmsSectionSchema::normalizeSectionForSave($data);
        $validatedConfig = app(ComponentRegistry::class)->validateAndSanitize(
            $normalized['component_type'],
            $normalized['config'],
        );

        $applyLive = (bool) ($data['apply_live'] ?? true) && (auth()->user()?->can('cms.publish') ?? false);

        DB::transaction(function () use ($section, $page, $data, $normalized, $validatedConfig, $applyLive): void {
            $updatePayload = [
                'component_type' => $normalized['component_type'],
                'sort_order' => max(0, (int) ($data['sort_order'] ?? $section->sort_order)),
                'is_visible' => $normalized['is_visible'],
                'device_visibility' => $normalized['device_visibility'],
                'style_preset' => $normalized['style_preset'],
                'config' => $validatedConfig,
            ];

            $section->fill($updatePayload)->save();

            // Keep draft or published twin synced by section_key when publishing live
            if ($applyLive && $page !== null) {
                $otherVersionId = $section->page_version_id === $page->published_version_id
                    ? $page->draft_version_id
                    : $page->published_version_id;

                if ($otherVersionId !== null && $otherVersionId !== $section->page_version_id) {
                    CmsPageSection::query()
                        ->where('page_version_id', $otherVersionId)
                        ->where('section_key', $section->section_key)
                        ->update([
                            ...$updatePayload,
                            'config' => json_encode($validatedConfig),
                        ]);
                }
            }
        });

        if ($page !== null) {
            app(PageRendererService::class)->invalidatePage($page->fresh());
        }

        return $section->fresh();
    }
}
