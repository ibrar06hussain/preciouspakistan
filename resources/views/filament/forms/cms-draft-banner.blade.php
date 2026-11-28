@php
    $record = $getRecord();
    $isPublished = $record && $record->status === \App\Modules\Cms\Models\CmsPage::STATUS_PUBLISHED;
    $hasUnpublishedDraft = $record && $record->draft_version_id && $record->published_version_id !== $record->draft_version_id;
    $publicUrl = $record ? ($record->is_homepage ? url('/') : url('/'.$record->slug)) : null;
@endphp

@if ($record)
    <div class="rounded-xl border {{ $hasUnpublishedDraft ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-emerald-200 bg-emerald-50 text-emerald-950' }} p-4 flex flex-wrap items-center justify-between gap-3 text-sm">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $hasUnpublishedDraft ? 'bg-amber-200 text-amber-900' : ($isPublished ? 'bg-emerald-200 text-emerald-900' : 'bg-slate-200 text-slate-800') }}">
                    {{ $hasUnpublishedDraft ? 'Unpublished Draft Changes' : ($isPublished ? 'Live & Published' : ucfirst($record->status)) }}
                </span>
                <span class="font-semibold">
                    {{ $record->is_homepage ? 'Site Homepage (/)' : '/'.$record->slug }}
                </span>
            </div>
            <p class="text-xs opacity-85">
                <strong>Quick Guide:</strong>
                1. Click any section below to edit its text, images, or videos.
                2. Click <strong>Save changes</strong> to save a draft, or click <strong>Save &amp; Publish Live</strong> at the top-right to make changes visible to visitors immediately.
            </p>
        </div>

        @if ($isPublished && $publicUrl)
            <a
                href="{{ $publicUrl }}"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 transition"
            >
                View Live Page &rarr;
            </a>
        @endif
    </div>
@endif
