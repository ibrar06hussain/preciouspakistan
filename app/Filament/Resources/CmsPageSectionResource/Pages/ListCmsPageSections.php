<?php

declare(strict_types=1);

namespace App\Filament\Resources\CmsPageSectionResource\Pages;

use App\Filament\Resources\CmsPageSectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCmsPageSections extends ListRecords
{
    protected static string $resource = CmsPageSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Page Section'),
        ];
    }
}
