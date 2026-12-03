<?php

namespace App\Filament\Resources\TrekResource\Pages;

use App\Filament\Resources\TrekResource;
use App\Models\User;
use App\Modules\Tours\Models\Tour;
use App\Modules\Tours\Services\TourCatalogService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class EditTrek extends EditRecord
{
    protected static string $resource = TrekResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view_public')
                ->label('View Public Trek')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->visible(fn (): bool => $this->getRecord()->isPublished())
                ->url(fn (): string => $this->getRecord()->publicUrl())
                ->openUrlInNewTab(),

            Action::make('publish')
                ->label('Publish Trek')
                ->icon('heroicon-o-rocket-launch')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => ! $this->getRecord()->isPublished() && (auth()->user()?->can('publish', $this->getRecord()) ?? false))
                ->action(function (): void {
                    try {
                        /** @var User $actor */
                        $actor = auth()->user();
                        /** @var Tour $trek */
                        $trek = $this->getRecord();
                        app(TourCatalogService::class)->publishTour($actor, $trek);
                        Notification::make()->title('Trek published successfully.')->success()->send();
                        $this->refreshFormData(['status']);
                    } catch (Throwable $exception) {
                        Notification::make()->title($exception->getMessage())->danger()->send();
                    }
                }),

            Action::make('move_draft')
                ->label('Move to Draft')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->getRecord()->status !== Tour::STATUS_DRAFT && (auth()->user()?->can('update', $this->getRecord()) ?? false))
                ->action(function (): void {
                    /** @var User $actor */
                    $actor = auth()->user();
                    /** @var Tour $trek */
                    $trek = $this->getRecord();
                    app(TourCatalogService::class)->moveToDraft($actor, $trek);
                    Notification::make()->title('Trek moved to draft.')->success()->send();
                    $this->refreshFormData(['status']);
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Tour $trek */
        $trek = $this->getRecord();
        $trek->load(['destinations', 'itineraryDays']);

        $data['destination_ids'] = $trek->destinations->pluck('id')->all();
        $data['itinerary_days'] = $trek->itineraryDays->map(fn ($d): array => [
            'day_number' => $d->day_number,
            'title' => $d->title,
            'destination_id' => $d->destination_id,
            'meals_included' => $d->meals_included,
            'altitude_meters' => $d->altitude_meters,
            'travel_distance_km' => $d->travel_distance_km,
            'description_html' => $d->description_html,
        ])->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $actor */
        $actor = auth()->user();
        /** @var Tour $trek */
        $trek = $record;

        $data['category'] = 'trekking';
        $data['supports_hotel_selection'] = false;

        return app(TourCatalogService::class)->saveTour($actor, $trek, $data);
    }
}
