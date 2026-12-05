<?php

namespace App\Filament\Resources\InquiryResource\Pages;

use App\Filament\Resources\BookingResource;
use App\Filament\Resources\InquiryResource;
use App\Modules\Communications\Models\Inquiry;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditInquiry extends EditRecord
{
    protected static string $resource = InquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('convert_to_booking')
                ->label('Convert to Tour / Trek Booking')
                ->icon('heroicon-o-document-plus')
                ->color('warning')
                ->url(function (): string {
                    /** @var Inquiry $inquiry */
                    $inquiry = $this->getRecord();

                    return BookingResource::getUrl('create', ['inquiry_id' => $inquiry->id]);
                }),
        ];
    }
}
