<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table): void {
            if (! Schema::hasColumn('tours', 'trek_grade')) {
                $table->string('trek_grade', 40)->nullable()->after('difficulty')->index();
            }
            if (! Schema::hasColumn('tours', 'max_altitude')) {
                $table->string('max_altitude', 80)->nullable()->after('trek_grade');
            }
            if (! Schema::hasColumn('tours', 'best_season')) {
                $table->string('best_season', 120)->nullable()->after('max_altitude');
            }
        });

        // Backfill trek_grade for existing trekking records based on difficulty
        DB::table('tours')
            ->where('category', 'trekking')
            ->whereNull('trek_grade')
            ->whereIn('difficulty', ['easy', 'moderate'])
            ->update(['trek_grade' => 'easy_to_moderate']);

        DB::table('tours')
            ->where('category', 'trekking')
            ->whereNull('trek_grade')
            ->where('difficulty', 'challenging')
            ->update(['trek_grade' => 'moderate_to_hard']);

        DB::table('tours')
            ->where('category', 'trekking')
            ->whereNull('trek_grade')
            ->where('difficulty', 'expedition')
            ->update(['trek_grade' => 'hard_to_technical']);
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table): void {
            $cols = array_values(array_filter(
                ['trek_grade', 'max_altitude', 'best_season'],
                fn (string $c): bool => Schema::hasColumn('tours', $c)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
