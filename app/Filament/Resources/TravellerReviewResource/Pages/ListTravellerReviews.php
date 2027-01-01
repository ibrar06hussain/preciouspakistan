<?php

declare(strict_types=1);

namespace App\Filament\Resources\TravellerReviewResource\Pages;

use App\Filament\Resources\TravellerReviewResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTravellerReviews extends ListRecords
{
    protected static string $resource = TravellerReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add Traveller Review'),
        ];
    }
}
