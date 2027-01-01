<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traveller_reviews', function (Blueprint $table): void {
            $table->id();
            $table->string('traveler_name', 120);
            $table->string('traveler_email', 160)->nullable();
            $table->string('traveler_origin', 120)->nullable();
            $table->string('trip_name', 160)->nullable();
            $table->unsignedTinyInteger('rating')->default(5)->index();
            $table->text('feedback');
            $table->string('avatar_url', 255)->nullable();
            $table->string('status', 24)->default('pending')->index(); // pending|approved|rejected
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_sample_content')->default(false);
            $table->timestamp('reviewed_at')->nullable()->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traveller_reviews');
    }
};
