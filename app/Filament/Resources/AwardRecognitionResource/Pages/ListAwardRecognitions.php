<?php

declare(strict_types=1);

namespace App\Filament\Resources\AwardRecognitionResource\Pages;

use App\Filament\Resources\AwardRecognitionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAwardRecognitions extends ListRecords
{
    protected static string $resource = AwardRecognitionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add Registration / Recognition'),
        ];
    }
}
