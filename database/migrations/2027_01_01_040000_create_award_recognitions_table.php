<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('award_recognitions', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 140);
            $table->string('subtitle', 200)->nullable();
            $table->string('icon', 60)->nullable()->default('badge-check');
            $table->string('logo_image_url', 255)->nullable();
            $table->string('link_url', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('award_recognitions');
    }
};
