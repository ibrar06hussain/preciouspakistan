<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('geo_regions', function (Blueprint $table): void {
            $table->string('hero_image_mobile_url', 255)->nullable()->after('hero_image_url');
        });

        Schema::table('geo_destinations', function (Blueprint $table): void {
            $table->string('hero_image_mobile_url', 255)->nullable()->after('hero_image_url');
        });

        Schema::table('geo_attractions', function (Blueprint $table): void {
            $table->string('hero_image_url', 255)->nullable()->after('description_html');
            $table->string('hero_image_mobile_url', 255)->nullable()->after('hero_image_url');
        });

        Schema::table('tours', function (Blueprint $table): void {
            $table->string('hero_image_mobile_url', 255)->nullable()->after('hero_image_url');
        });

        Schema::table('hotels', function (Blueprint $table): void {
            $table->string('main_photo_mobile_url', 255)->nullable()->after('main_photo_url');
        });

        Schema::table('vehicles', function (Blueprint $table): void {
            $table->string('hero_image_mobile_url', 255)->nullable()->after('hero_image_url');
        });

        Schema::table('nomad_locations', function (Blueprint $table): void {
            $table->string('hero_image_url', 255)->nullable()->after('description_html');
            $table->string('hero_image_mobile_url', 255)->nullable()->after('hero_image_url');
        });

        Schema::table('media_assets', function (Blueprint $table): void {
            $table->string('desktop_path', 255)->nullable()->after('avif_path');
            $table->string('mobile_path', 255)->nullable()->after('desktop_path');
        });
    }

    public function down(): void
    {
        Schema::table('media_assets', function (Blueprint $table): void {
            $table->dropColumn(['desktop_path', 'mobile_path']);
        });

        Schema::table('nomad_locations', function (Blueprint $table): void {
            $table->dropColumn(['hero_image_url', 'hero_image_mobile_url']);
        });

        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropColumn('hero_image_mobile_url');
        });

        Schema::table('hotels', function (Blueprint $table): void {
            $table->dropColumn('main_photo_mobile_url');
        });

        Schema::table('tours', function (Blueprint $table): void {
            $table->dropColumn('hero_image_mobile_url');
        });

        Schema::table('geo_attractions', function (Blueprint $table): void {
            $table->dropColumn(['hero_image_url', 'hero_image_mobile_url']);
        });

        Schema::table('geo_destinations', function (Blueprint $table): void {
            $table->dropColumn('hero_image_mobile_url');
        });

        Schema::table('geo_regions', function (Blueprint $table): void {
            $table->dropColumn('hero_image_mobile_url');
        });
    }
};
