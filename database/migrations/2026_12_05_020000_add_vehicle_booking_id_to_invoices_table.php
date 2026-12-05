<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            if (! Schema::hasColumn('invoices', 'vehicle_booking_id')) {
                $table->foreignId('vehicle_booking_id')
                    ->nullable()
                    ->after('booking_id')
                    ->constrained('vehicle_bookings')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            if (Schema::hasColumn('invoices', 'vehicle_booking_id')) {
                $table->dropConstrainedForeignId('vehicle_booking_id');
            }
        });
    }
};
