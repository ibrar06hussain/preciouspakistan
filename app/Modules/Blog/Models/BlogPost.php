<?php

declare(strict_types=1);

namespace App\Modules\Blog\Models;

use App\Models\User;
use App\Modules\Blog\Support\BlogVideoEmbedder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'travel_guide' => 'Travel Guide',
        'seasonal_guide' => 'Seasonal Guide',
        'trekking_peaks' => 'Trekking & Peaks',
        'culture_heritage' => 'Culture & Heritage',
        'road_trips_fleet' => 'Road Trips & Fleet',
        'tips_permits' => 'Tips & Permits',
    ];

    protected $table = 'blog_posts';

    protected $fillable = [
        'title',
        'slug',
        'category',
        'tags',
        'excerpt',
        'body_html',
        'hero_image_url',
        'hero_image_mobile_url',
        'gallery',
        'videos',
        'author_name',
        'read_time_minutes',
        'status',
        'published_at',
        'is_featured',
        'is_sample_content',
        'seo_title',
        'seo_description',
        'og_image_url',
        'noindex',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'gallery' => 'array',
            'videos' => 'array',
            'read_time_minutes' => 'integer',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_sample_content' => 'boolean',
            'noindex' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? Str::headline((string) $this->category);
    }

    public function displayAuthor(): string
    {
        return filled($this->author_name)
            ? (string) $this->author_name
            : ($this->author?->name ?: 'Precious Pakistan Editorial');
    }

    public function publicUrl(): string
    {
        return route('blogs.show', ['slug' => $this->slug]);
    }

    /**
     * @return list<array<string, string|null>>
     */
    public function resolvedVideos(): array
    {
        $items = is_array($this->videos) ? $this->videos : [];
        $resolved = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $parsed = BlogVideoEmbedder::resolveItem($item);
            if ($parsed !== null) {
                $resolved[] = $parsed;
            }
        }

        return $resolved;
    }
}
