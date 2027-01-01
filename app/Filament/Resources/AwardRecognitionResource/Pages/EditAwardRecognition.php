<?php

declare(strict_types=1);

namespace App\Filament\Resources\AwardRecognitionResource\Pages;

use App\Filament\Resources\AwardRecognitionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAwardRecognition extends EditRecord
{
    protected static string $resource = AwardRecognitionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
