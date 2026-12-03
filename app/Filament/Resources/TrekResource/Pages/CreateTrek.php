<?php

namespace App\Filament\Resources\TrekResource\Pages;

use App\Filament\Resources\TrekResource;
use App\Models\User;
use App\Modules\Tours\Services\TourCatalogService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTrek extends CreateRecord
{
    protected static string $resource = TrekResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $actor */
        $actor = auth()->user();

        $data['category'] = 'trekking';
        $data['supports_hotel_selection'] = false;

        return app(TourCatalogService::class)->saveTour($actor, null, $data);
    }
}
