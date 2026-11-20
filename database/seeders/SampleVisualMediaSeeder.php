<?php

namespace Database\Seeders;

use App\Modules\Destinations\Models\Destination;
use App\Modules\Destinations\Models\Region;
use App\Modules\Fleet\Models\Vehicle;
use App\Modules\Hotels\Models\Hotel;
use App\Modules\Nomads\Models\NomadLocation;
use App\Modules\Tours\Models\Tour;
use Illuminate\Database\Seeder;

class SampleVisualMediaSeeder extends Seeder
{
    public function run(): void
    {
        $regionMedia = [
            'gilgit-baltistan' => 'dest-hunza',
            'azad-jammu-kashmir' => 'dest-neelum',
            'khyber-pakhtunkhwa' => 'dest-swat',
            'punjab' => 'dest-lahore',
            'sindh' => 'dest-karachi',
            'balochistan' => 'dest-gwadar',
            'islamabad-capital-territory' => 'dest-islamabad',
        ];

        foreach ($regionMedia as $slug => $img) {
            Region::query()->where('slug', $slug)->whereNull('hero_image_url')->update([
                'hero_image_url' => "/images/samples/desktop/{$img}.svg",
                'hero_image_mobile_url' => "/images/samples/mobile/{$img}.svg",
            ]);
        }

        Destination::query()->with('region')->whereNull('hero_image_url')->get()->each(function (Destination $dest) use ($regionMedia): void {
            $img = match ($dest->slug) {
                'skardu', 'shigar', 'ghanche', 'kharmang' => 'dest-skardu',
                'hunza', 'gilgit', 'nagar', 'ghizer', 'astore' => 'dest-hunza',
                default => $regionMedia[$dest->region?->slug] ?? 'dest-hunza',
            };
            $dest->forceFill([
                'hero_image_url' => "/images/samples/desktop/{$img}.svg",
                'hero_image_mobile_url' => "/images/samples/mobile/{$img}.svg",
            ])->save();
        });

        Tour::query()->whereNull('hero_image_url')->get()->each(function (Tour $tour): void {
            $img = match (true) {
                str_contains($tour->slug, 'skardu') => 'tour-skardu',
                str_contains($tour->slug, 'swat') || str_contains($tour->slug, 'honeymoon') => 'tour-swat',
                $tour->pricing_model === Tour::PRICING_CUSTOM_QUOTE => 'tour-custom',
                default => 'tour-hunza',
            };
            $tour->forceFill([
                'hero_image_url' => "/images/samples/desktop/{$img}.svg",
                'hero_image_mobile_url' => "/images/samples/mobile/{$img}.svg",
            ])->save();
        });

        Hotel::query()->whereNull('main_photo_url')->get()->each(function (Hotel $hotel, int $idx): void {
            $img = $idx % 2 === 0 ? 'hotel-mountain' : 'hotel-valley';
            $hotel->forceFill([
                'main_photo_url' => "/images/samples/desktop/{$img}.svg",
                'main_photo_mobile_url' => "/images/samples/mobile/{$img}.svg",
            ])->save();
        });

        Vehicle::query()->whereNull('hero_image_url')->get()->each(function (Vehicle $vehicle): void {
            $img = match ($vehicle->vehicle_type) {
                'grand_cabin', 'coaster' => 'car-hiace',
                'sedan' => 'car-sedan',
                default => 'car-prado',
            };
            $vehicle->forceFill([
                'hero_image_url' => "/images/samples/desktop/{$img}.svg",
                'hero_image_mobile_url' => "/images/samples/mobile/{$img}.svg",
            ])->save();
        });

        NomadLocation::query()->whereNull('hero_image_url')->update([
            'hero_image_url' => '/images/samples/desktop/nomad-hub.svg',
            'hero_image_mobile_url' => '/images/samples/mobile/nomad-hub.svg',
        ]);
    }
}
