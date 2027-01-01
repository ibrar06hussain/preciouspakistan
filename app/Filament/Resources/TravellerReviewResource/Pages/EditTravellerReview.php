<?php

declare(strict_types=1);

namespace App\Filament\Resources\TravellerReviewResource\Pages;

use App\Filament\Resources\TravellerReviewResource;
use App\Modules\Communications\Models\TravellerReview;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTravellerReview extends EditRecord
{
    protected static string $resource = TravellerReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['status'] ?? null) === TravellerReview::STATUS_APPROVED && empty($this->record->approved_by)) {
            $data['approved_by'] = auth()->id();
        }

        return $data;
    }
}
