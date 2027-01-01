<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 200)->unique();
            $table->string('category', 60)->default('travel_guide')->index();
            $table->json('tags')->nullable();
            $table->text('excerpt')->nullable();
            $table->longText('body_html')->nullable();
            $table->string('hero_image_url', 255)->nullable();
            $table->string('hero_image_mobile_url', 255)->nullable();
            $table->string('author_name', 120)->nullable();
            $table->unsignedSmallInteger('read_time_minutes')->default(4);
            $table->string('status', 24)->default('draft')->index(); // draft|published
            $table->timestamp('published_at')->nullable()->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_sample_content')->default(false);
            $table->string('seo_title', 190)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('og_image_url', 255)->nullable();
            $table->boolean('noindex')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
