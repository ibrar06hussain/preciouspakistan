<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            if (! Schema::hasColumn('vehicles', 'drivetrain')) {
                $table->string('drivetrain', 20)->nullable()->after('transmission');
            }
            if (! Schema::hasColumn('vehicles', 'fuel_type')) {
                $table->string('fuel_type', 20)->nullable()->after('drivetrain');
            }
        });

        DB::table('vehicles')
            ->whereIn('vehicle_type', ['suv_4x4', 'jeep_4x4', 'luxury_suv'])
            ->update([
                'drivetrain' => DB::raw("COALESCE(drivetrain, '4x4')"),
                'fuel_type' => DB::raw("COALESCE(fuel_type, 'diesel')"),
            ]);

        DB::table('vehicles')
            ->whereIn('vehicle_type', ['grand_cabin', 'coaster'])
            ->update([
                'drivetrain' => DB::raw("COALESCE(drivetrain, '2wd')"),
                'fuel_type' => DB::raw("COALESCE(fuel_type, 'diesel')"),
            ]);

        DB::table('vehicles')
            ->whereNull('drivetrain')
            ->orWhereNull('fuel_type')
            ->update([
                'drivetrain' => DB::raw("COALESCE(drivetrain, '2wd')"),
                'fuel_type' => DB::raw("COALESCE(fuel_type, 'petrol')"),
            ]);

        if (! Schema::hasTable('vehicle_bookings')) {
            Schema::create('vehicle_bookings', function (Blueprint $table): void {
                $table->id();
                $table->string('booking_reference', 40)->unique();
                $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('customer_name', 160);
                $table->string('customer_email', 191);
                $table->string('customer_phone', 40);
                $table->string('pickup_city', 120);
                $table->string('route_notes', 255)->nullable();
                $table->date('pickup_date');
                $table->date('dropoff_date');
                $table->unsignedSmallInteger('days_count');
                $table->unsignedSmallInteger('passengers');
                $table->string('fuel_mode', 20)->default('with_fuel');
                $table->string('currency', 3)->default('PKR');
                $table->decimal('daily_rate_pkr', 12, 2)->nullable();
                $table->decimal('estimated_total_pkr', 12, 2)->nullable();
                $table->decimal('daily_rate_usd', 12, 2)->nullable();
                $table->decimal('estimated_total_usd', 12, 2)->nullable();
                $table->string('status', 30)->default('pending');
                $table->text('special_requests')->nullable();
                $table->text('admin_notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_bookings');

        Schema::table('vehicles', function (Blueprint $table): void {
            $cols = array_values(array_filter(
                ['drivetrain', 'fuel_type'],
                fn (string $col): bool => Schema::hasColumn('vehicles', $col)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
