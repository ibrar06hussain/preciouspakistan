<?php

declare(strict_types=1);

namespace App\Filament\Resources\TravellerReviewResource\Pages;

use App\Filament\Resources\TravellerReviewResource;
use App\Modules\Communications\Models\TravellerReview;
use Filament\Resources\Pages\CreateRecord;

class CreateTravellerReview extends CreateRecord
{
    protected static string $resource = TravellerReviewResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['status'] ?? null) === TravellerReview::STATUS_APPROVED) {
            $data['approved_by'] = auth()->id();
        }
        $data['reviewed_at'] ??= now();

        return $data;
    }
}
