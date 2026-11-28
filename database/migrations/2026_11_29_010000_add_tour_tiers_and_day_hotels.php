<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table): void {
            $table->json('departure_cities')->nullable()->after('dropoff_location');
            $table->boolean('supports_flight_option')->default(false)->after('supports_nomad_addon');
        });

        Schema::create('tour_package_tiers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $table->string('tier_key', 32); // deluxe | luxury | premium
            $table->string('label', 64);
            $table->string('tagline', 180)->nullable();
            $table->decimal('price_per_person_pkr', 14, 2)->nullable();
            $table->decimal('price_per_person_usd', 14, 2)->nullable();
            $table->decimal('extra_room_supplement_pkr', 14, 2)->default('0.00');
            $table->decimal('extra_room_supplement_usd', 14, 2)->default('0.00');
            $table->decimal('flight_supplement_pkr', 14, 2)->default('0.00');
            $table->decimal('flight_supplement_usd', 14, 2)->default('0.00');
            $table->string('included_vehicle_label', 140)->nullable();
            $table->json('highlights')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['tour_id', 'tier_key'], 'tpt_tour_tier_uq');
        });

        Schema::create('tour_day_hotels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_itinerary_day_id')->constrained('tour_itinerary_days')->cascadeOnDelete();
            $table->string('tier_key', 32)->index(); // deluxe | luxury | premium
            $table->foreignId('hotel_id')->constrained('hotels')->cascadeOnDelete();
            $table->foreignId('room_type_id')->nullable()->constrained('hotel_room_types')->nullOnDelete();
            $table->boolean('is_primary')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['tour_itinerary_day_id', 'tier_key', 'hotel_id'], 'tdh_day_tier_hotel_uq');
        });

        Schema::table('booking_quotes', function (Blueprint $table): void {
            $table->string('package_tier', 32)->nullable()->after('currency');
            $table->unsignedSmallInteger('rooms_count')->nullable()->after('guests_count');
            $table->string('travel_mode', 24)->nullable()->after('rooms_count');
            $table->string('departure_city', 80)->nullable()->after('travel_mode');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('package_tier', 32)->nullable()->after('currency');
            $table->unsignedSmallInteger('rooms_count')->nullable()->after('guests_count');
            $table->string('travel_mode', 24)->nullable()->after('rooms_count');
            $table->string('departure_city', 80)->nullable()->after('travel_mode');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn(['package_tier', 'rooms_count', 'travel_mode', 'departure_city']);
        });

        Schema::table('booking_quotes', function (Blueprint $table): void {
            $table->dropColumn(['package_tier', 'rooms_count', 'travel_mode', 'departure_city']);
        });

        Schema::dropIfExists('tour_day_hotels');
        Schema::dropIfExists('tour_package_tiers');

        Schema::table('tours', function (Blueprint $table): void {
            $table->dropColumn(['departure_cities', 'supports_flight_option']);
        });
    }
};
