<?php

namespace Database\Seeders;

use App\Modules\Hotels\Models\Hotel;
use App\Modules\Tours\Models\Tour;
use App\Modules\Tours\Models\TourDayHotel;
use App\Modules\Tours\Models\TourPackageTier;
use Illuminate\Database\Seeder;

class SampleTourTiersSeeder extends Seeder
{
    public function run(): void
    {
        $hotels = Hotel::query()->with('roomTypes')->get()->keyBy('slug');

        $hunza = Tour::query()->where('slug', 'hunza-attabad-passu-scenic-expedition')->with('itineraryDays')->first();
        if ($hunza !== null) {
            $hunza->forceFill([
                'departure_cities' => ['Islamabad', 'Lahore', 'Karachi'],
                'supports_flight_option' => true,
            ])->save();

            $this->seedTiers($hunza, [
                [
                    'tier_key' => TourPackageTier::TIER_DELUXE,
                    'label' => 'Deluxe',
                    'tagline' => '3–4★ Comfort Stays & Private Sedan',
                    'price_per_person_pkr' => '135000.00',
                    'price_per_person_usd' => '490.00',
                    'extra_room_supplement_pkr' => '22000.00',
                    'extra_room_supplement_usd' => '80.00',
                    'flight_supplement_pkr' => '42000.00',
                    'flight_supplement_usd' => '150.00',
                    'included_vehicle_label' => 'Private AC Sedan / Corolla (Driver Included)',
                    'highlights' => ['3–4★ Standard Rooms', 'Daily Breakfast', 'Private Driver-Included Transport'],
                    'sort_order' => 1,
                ],
                [
                    'tier_key' => TourPackageTier::TIER_LUXURY,
                    'label' => 'Luxury',
                    'tagline' => '4★ Boutique & Riverfront Stays + 4x4 SUV',
                    'price_per_person_pkr' => '178000.00',
                    'price_per_person_usd' => '640.00',
                    'extra_room_supplement_pkr' => '34000.00',
                    'extra_room_supplement_usd' => '122.00',
                    'flight_supplement_pkr' => '42000.00',
                    'flight_supplement_usd' => '150.00',
                    'included_vehicle_label' => '4x4 Prado / Fortuner (Driver Included)',
                    'highlights' => ['Boutique Mountain Stays', 'Dedicated 4x4 SUV', 'Fort & Lake Entry Tickets'],
                    'sort_order' => 2,
                ],
                [
                    'tier_key' => TourPackageTier::TIER_PREMIUM,
                    'label' => 'Premium',
                    'tagline' => 'Signature Heritage Suites & Executive Land Cruiser',
                    'price_per_person_pkr' => '228000.00',
                    'price_per_person_usd' => '820.00',
                    'extra_room_supplement_pkr' => '48000.00',
                    'extra_room_supplement_usd' => '172.00',
                    'flight_supplement_pkr' => '42000.00',
                    'flight_supplement_usd' => '150.00',
                    'included_vehicle_label' => 'Executive 4x4 Land Cruiser (Driver Included)',
                    'highlights' => ['Panorama Heritage Suites', 'Executive Land Cruiser', 'Private Sunset Terrace Dinner'],
                    'sort_order' => 3,
                ],
            ]);

            $this->assignDayHotel($hunza, 1, TourPackageTier::TIER_DELUXE, $hotels->get('gilgit-riverfront-inn-sample'), 'Day 1 gateway check-in');
            $this->assignDayHotel($hunza, 1, TourPackageTier::TIER_LUXURY, $hotels->get('gilgit-riverfront-inn-sample'), 'Executive wing');
            $this->assignDayHotel($hunza, 1, TourPackageTier::TIER_PREMIUM, $hotels->get('gilgit-riverfront-inn-sample'), 'Riverfront suite');

            $this->assignDayHotel($hunza, 2, TourPackageTier::TIER_DELUXE, $hotels->get('karakoram-view-lodge-hunza-sample'), 'Karimabad valley stay');
            $this->assignDayHotel($hunza, 2, TourPackageTier::TIER_LUXURY, $hotels->get('hunza-heritage-palace-retreat-sample'), 'Duikar ridge boutique stay');
            $this->assignDayHotel($hunza, 2, TourPackageTier::TIER_PREMIUM, $hotels->get('hunza-heritage-palace-retreat-sample'), 'Glacier panorama suite');

            $this->assignDayHotel($hunza, 3, TourPackageTier::TIER_DELUXE, $hotels->get('karakoram-view-lodge-hunza-sample'), 'Second night in Hunza');
            $this->assignDayHotel($hunza, 3, TourPackageTier::TIER_LUXURY, $hotels->get('karakoram-view-lodge-hunza-sample'), 'Family valley suite in Karimabad');
            $this->assignDayHotel($hunza, 3, TourPackageTier::TIER_PREMIUM, $hotels->get('hunza-heritage-palace-retreat-sample'), 'Glacier panorama suite');

            $this->assignDayHotel($hunza, 4, TourPackageTier::TIER_DELUXE, $hotels->get('gilgit-riverfront-inn-sample'), 'Return overnight stop');
            $this->assignDayHotel($hunza, 4, TourPackageTier::TIER_LUXURY, $hotels->get('gilgit-riverfront-inn-sample'), 'Return executive stay');
            $this->assignDayHotel($hunza, 4, TourPackageTier::TIER_PREMIUM, $hotels->get('gilgit-riverfront-inn-sample'), 'Return riverfront suite');
        }

        $skardu = Tour::query()->where('slug', 'skardu-shigar-deosai-highland-trek')->with('itineraryDays')->first();
        if ($skardu !== null) {
            $skardu->forceFill([
                'departure_cities' => ['Islamabad', 'Lahore', 'Karachi'],
                'supports_flight_option' => true,
            ])->save();

            $this->seedTiers($skardu, [
                [
                    'tier_key' => TourPackageTier::TIER_DELUXE,
                    'label' => 'Deluxe',
                    'tagline' => 'Comfort Mountain Chalets & 4x4 Transport',
                    'price_per_person_pkr' => '165000.00',
                    'price_per_person_usd' => '595.00',
                    'extra_room_supplement_pkr' => '25000.00',
                    'extra_room_supplement_usd' => '90.00',
                    'flight_supplement_pkr' => '45000.00',
                    'flight_supplement_usd' => '162.00',
                    'included_vehicle_label' => '4x4 Mountain Jeep / Prado (Driver Included)',
                    'highlights' => ['3–4★ Baltistan Chalets', 'Deosai 4x4 Excursion'],
                    'sort_order' => 1,
                ],
                [
                    'tier_key' => TourPackageTier::TIER_LUXURY,
                    'label' => 'Luxury',
                    'tagline' => 'Lake-View Resorts & Upgraded 4x4 Prado',
                    'price_per_person_pkr' => '209000.00',
                    'price_per_person_usd' => '750.00',
                    'extra_room_supplement_pkr' => '36000.00',
                    'extra_room_supplement_usd' => '130.00',
                    'flight_supplement_pkr' => '45000.00',
                    'flight_supplement_usd' => '162.00',
                    'included_vehicle_label' => 'Late-Model 4x4 Prado (Driver Included)',
                    'highlights' => ['Kachura & Shigar Boutique Stays', 'Private Trekking Guide'],
                    'sort_order' => 2,
                ],
                [
                    'tier_key' => TourPackageTier::TIER_PREMIUM,
                    'label' => 'Premium',
                    'tagline' => 'Signature Heritage Forts & Land Cruiser',
                    'price_per_person_pkr' => '258000.00',
                    'price_per_person_usd' => '925.00',
                    'extra_room_supplement_pkr' => '50000.00',
                    'extra_room_supplement_usd' => '180.00',
                    'flight_supplement_pkr' => '45000.00',
                    'flight_supplement_usd' => '162.00',
                    'included_vehicle_label' => 'Executive 4x4 Land Cruiser (Driver Included)',
                    'highlights' => ['Premium Suites Every Night', 'All Meals & Permits Included'],
                    'sort_order' => 3,
                ],
            ]);

            foreach ([1, 2, 3] as $dayNum) {
                foreach ([TourPackageTier::TIER_DELUXE, TourPackageTier::TIER_LUXURY, TourPackageTier::TIER_PREMIUM] as $tk) {
                    $this->assignDayHotel($skardu, $dayNum, $tk, $hotels->get('skardu-indus-vista-chalet-sample'), "Night {$dayNum} Skardu / Shigar stay");
                }
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $tiers
     */
    private function seedTiers(Tour $tour, array $tiers): void
    {
        foreach ($tiers as $tier) {
            TourPackageTier::query()->updateOrCreate(
                ['tour_id' => $tour->id, 'tier_key' => $tier['tier_key']],
                $tier
            );
        }
    }

    private function assignDayHotel(Tour $tour, int $dayNumber, string $tierKey, ?Hotel $hotel, string $notes): void
    {
        if ($hotel === null) {
            return;
        }

        $day = $tour->itineraryDays->firstWhere('day_number', $dayNumber);
        if ($day === null) {
            return;
        }

        $roomTypeId = $hotel->roomTypes->first()?->id;

        TourDayHotel::query()->updateOrCreate(
            [
                'tour_itinerary_day_id' => $day->id,
                'tier_key' => $tierKey,
                'hotel_id' => $hotel->id,
            ],
            [
                'room_type_id' => $roomTypeId,
                'is_primary' => true,
                'sort_order' => 1,
                'notes' => $notes,
            ]
        );
    }
}
