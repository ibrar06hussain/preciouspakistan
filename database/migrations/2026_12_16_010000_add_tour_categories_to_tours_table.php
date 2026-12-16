<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tours', 'tour_categories')) {
            Schema::table('tours', function (Blueprint $table): void {
                $table->json('tour_categories')->nullable()->after('category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tours', 'tour_categories')) {
            Schema::table('tours', function (Blueprint $table): void {
                $table->dropColumn('tour_categories');
            });
        }
    }
};
