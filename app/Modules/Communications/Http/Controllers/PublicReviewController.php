<?php

declare(strict_types=1);

namespace App\Modules\Communications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Communications\Models\TravellerReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublicReviewController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Honeypot anti-spam trap.
        if (filled($request->input('website_url'))) {
            return back()->with('review_status', 'Thank you! Your feedback has been received and will appear once approved by our team.');
        }

        $validated = $request->validate([
            'traveler_name' => ['required', 'string', 'min:2', 'max:120'],
            'traveler_email' => ['nullable', 'email', 'max:160'],
            'traveler_origin' => ['nullable', 'string', 'max:120'],
            'trip_name' => ['nullable', 'string', 'max:160'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'feedback' => ['required', 'string', 'min:10', 'max:1200'],
        ]);

        TravellerReview::query()->create([
            'traveler_name' => trim($validated['traveler_name']),
            'traveler_email' => isset($validated['traveler_email']) ? trim((string) $validated['traveler_email']) ?: null : null,
            'traveler_origin' => isset($validated['traveler_origin']) ? trim((string) $validated['traveler_origin']) ?: null : null,
            'trip_name' => isset($validated['trip_name']) ? trim((string) $validated['trip_name']) ?: null : null,
            'rating' => (int) $validated['rating'],
            'feedback' => trim($validated['feedback']),
            'status' => TravellerReview::STATUS_PENDING,
            'is_featured' => false,
            'is_sample_content' => false,
            'reviewed_at' => now(),
        ]);

        return back()->with('review_status', 'Thank you for sharing your experience! Your review is pending quick moderation and will appear live once approved.');
    }
}
