<?php

declare(strict_types=1);

namespace App\Filament\Resources\BlogPostResource\Pages;

use App\Filament\Resources\BlogPostResource;
use App\Modules\Blog\Models\BlogPost;
use App\Modules\Cms\Support\HtmlSanitizerService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Str;

class EditBlogPost extends EditRecord
{
    protected static string $resource = BlogPostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['slug'] = Str::slug((string) ($data['slug'] ?? $data['title'] ?? 'post'));
        $data['body_html'] = app(HtmlSanitizerService::class)->sanitizeRichHtml((string) ($data['body_html'] ?? ''), 'body_html');
        $data['updated_by'] = auth()->id();

        if (($data['status'] ?? BlogPost::STATUS_DRAFT) === BlogPost::STATUS_PUBLISHED && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }
}
