<?php

namespace App\Filament\Resources\CmsPageResource\Pages;

use App\Filament\Forms\Support\CmsSectionSchema;
use App\Filament\Resources\CmsPageResource;
use App\Models\User;
use App\Modules\Cms\Services\PageBuilderService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCmsPage extends CreateRecord
{
    protected static string $resource = CmsPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create_and_publish')
                ->label('Create & Publish Live')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => auth()->user()?->can('cms.publish') ?? false)
                ->action(function (): void {
                    $data = $this->form->getState();
                    /** @var User $actor */
                    $actor = auth()->user();
                    $sections = self::normalizeSectionInputs($data['sections'] ?? []);
                    $page = app(PageBuilderService::class)->createPage($actor, $data, $sections, true);

                    Notification::make()->title('Page created and published live!')->success()->send();
                    $this->redirect(CmsPageResource::getUrl('edit', ['record' => $page]));
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $actor */
        $actor = auth()->user();

        $sections = self::normalizeSectionInputs($data['sections'] ?? []);

        return app(PageBuilderService::class)->createPage($actor, $data, $sections, false);
    }

    /**
     * @param  array<int|string, mixed>  $rawSections
     * @return list<array<string, mixed>>
     */
    public static function normalizeSectionInputs(array $rawSections): array
    {
        $normalized = [];

        foreach (array_values($rawSections) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $normalized[] = CmsSectionSchema::normalizeSectionForSave($item);
        }

        return $normalized;
    }
}
