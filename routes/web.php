<?php

use App\Modules\Blog\Http\Controllers\PublicBlogController;
use App\Modules\Booking\Http\Controllers\PublicBookingController;
use App\Modules\Cms\Http\Controllers\PublicPageController;
use App\Modules\Communications\Http\Controllers\PublicReviewController;
use App\Modules\Destinations\Http\Controllers\PublicDestinationController;
use App\Modules\Finance\Http\Controllers\InvoicePublicController;
use App\Modules\Fleet\Http\Controllers\PublicFleetController;
use App\Modules\Hotels\Http\Controllers\PublicHotelInfoController;
use App\Modules\Identity\Http\Controllers\CustomerDashboardController;
use App\Modules\Media\Http\Controllers\JoditMediaController;
use App\Modules\Nomads\Http\Controllers\PublicNomadController;
use App\Modules\Seo\Http\Controllers\SeoPublicController;
use App\Modules\Tours\Http\Controllers\PublicTourController;
use App\Modules\Tours\Http\Controllers\PublicTrekController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home'])->name('home');

Route::get('/destinations', [PublicDestinationController::class, 'index'])->name('destinations.index');
Route::get('/regions/{slug}', [PublicDestinationController::class, 'showRegion'])->name('regions.show');
Route::get('/destinations/{slug}', [PublicDestinationController::class, 'showDestination'])->name('destinations.show');
Route::get('/skardu', [PublicDestinationController::class, 'showRootDestination'])->defaults('rootSlug', 'skardu')->name('destinations.root.skardu');
Route::get('/astore', [PublicDestinationController::class, 'showRootDestination'])->defaults('rootSlug', 'astore')->name('destinations.root.astore');
Route::get('/hunza', [PublicDestinationController::class, 'showRootDestination'])->defaults('rootSlug', 'hunza')->name('destinations.root.hunza');
Route::get('/fairy-meadows', [PublicDestinationController::class, 'showRootDestination'])->defaults('rootSlug', 'fairy-meadows')->name('destinations.root.fairy-meadows');
Route::get('/chitral', [PublicDestinationController::class, 'showRootDestination'])->defaults('rootSlug', 'chitral')->name('destinations.root.chitral');
Route::get('/neelam-valley', [PublicDestinationController::class, 'showRootDestination'])->defaults('rootSlug', 'neelam-valley')->name('destinations.root.neelam-valley');
Route::get('/naran-kaghan', [PublicDestinationController::class, 'showRootDestination'])->defaults('rootSlug', 'naran-kaghan')->name('destinations.root.naran-kaghan');
Route::get('/sawat-valley-kalam', [PublicDestinationController::class, 'showRootDestination'])->defaults('rootSlug', 'sawat-valley-kalam')->name('destinations.root.sawat-valley-kalam');
Route::get('/api/geo/features', [PublicDestinationController::class, 'geoJson'])
    ->middleware('throttle:api')
    ->name('geo.features');

Route::get('/tours', [PublicTourController::class, 'index'])->name('tours.index');
Route::get('/tours/{slug}', [PublicTourController::class, 'show'])->name('tours.show');
Route::get('/family-tour', [PublicTourController::class, 'categoryPage'])->defaults('categorySlug', 'family-tour')->name('tours.category.family');
Route::get('/corporate-tours', [PublicTourController::class, 'categoryPage'])->defaults('categorySlug', 'corporate-tours')->name('tours.category.corporate');
Route::get('/luxury-tours', [PublicTourController::class, 'categoryPage'])->defaults('categorySlug', 'luxury-tours')->name('tours.category.luxury');
Route::get('/religious-tours', [PublicTourController::class, 'categoryPage'])->defaults('categorySlug', 'religious-tours')->name('tours.category.religious');
Route::get('/historical-tours', [PublicTourController::class, 'categoryPage'])->defaults('categorySlug', 'historical-tours')->name('tours.category.historical');
Route::get('/treks', [PublicTrekController::class, 'index'])->name('treks.index');
Route::get('/treks/{slug}', [PublicTrekController::class, 'show'])->name('treks.show');
Route::get('/tours/{slug}/book', [PublicBookingController::class, 'create'])->name('bookings.create');
Route::post('/tours/{slug}/book', [PublicBookingController::class, 'store'])
    ->middleware('throttle:cms-contact')
    ->name('bookings.store');
Route::get('/bookings/{reference}/confirmation', [PublicBookingController::class, 'confirmation'])->name('bookings.confirmation');
Route::get('/bookings/{reference}/itinerary-offline', [PublicBookingController::class, 'offlineItinerary'])->name('bookings.itinerary-offline');
Route::post('/tours/{slug}/booking-entry', [PublicTourController::class, 'submitBookingEntry'])
    ->middleware('throttle:cms-contact')
    ->name('tours.booking-entry');

// Informational-only hotel detail page linking to eligible tours (NO standalone checkout).
Route::get('/hotels/{slug}', [PublicHotelInfoController::class, 'show'])->name('hotels.show');

Route::get('/fleet', [PublicFleetController::class, 'index'])->name('fleet.index');
Route::get('/fleet/bookings/{reference}/confirmation', [PublicFleetController::class, 'confirmation'])->name('fleet.book.confirmation');
Route::get('/fleet/{slug}/book', [PublicFleetController::class, 'createBooking'])->name('fleet.book');
Route::post('/fleet/{slug}/book', [PublicFleetController::class, 'storeBooking'])
    ->middleware('throttle:cms-contact')
    ->name('fleet.book.store');
Route::get('/digital-nomads', [PublicNomadController::class, 'index'])->name('nomads.index');

Route::get('/blogs', [PublicBlogController::class, 'index'])->name('blogs.index');
Route::get('/blogs/{slug}', [PublicBlogController::class, 'show'])->name('blogs.show');

Route::get('/verify/invoice/{token}', [InvoicePublicController::class, 'verify'])->name('invoices.verify');
Route::middleware(['auth', 'active'])
    ->get('/invoices/{invoice}/pdf', [InvoicePublicController::class, 'downloadPdf'])
    ->name('invoices.pdf');

Route::post('/cms/contact', [PublicPageController::class, 'submitContact'])
    ->middleware('throttle:cms-contact')
    ->name('cms.contact.submit');

Route::post('/reviews', [PublicReviewController::class, 'store'])
    ->middleware('throttle:cms-contact')
    ->name('reviews.store');

Route::get('/sitemap.xml', [SeoPublicController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoPublicController::class, 'robots'])->name('seo.robots');

// Fallback static-file handler for /storage/* when public/storage symlink is missing or blocked on shared hosting (e.g. Hostinger).
Route::get('/storage/{path}', function (string $path) {
    if (str_contains($path, '..') || str_contains($path, '\\')) {
        abort(404);
    }

    $baseDir = realpath(storage_path('app/public'));
    $fullPath = $baseDir !== false ? realpath($baseDir.DIRECTORY_SEPARATOR.ltrim($path, '/')) : false;

    if ($baseDir === false || $fullPath === false || ! str_starts_with($fullPath, $baseDir.DIRECTORY_SEPARATOR) || ! is_file($fullPath)) {
        abort(404);
    }

    $headers = [
        'Cache-Control' => 'public, max-age=31536000, immutable',
        'Accept-Ranges' => 'bytes',
    ];

    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    $explicitMime = match ($ext) {
        'mp4', 'm4v' => 'video/mp4',
        'webm' => 'video/webm',
        'mov' => 'video/quicktime',
        'ogg', 'ogv' => 'video/ogg',
        default => null,
    };

    if ($explicitMime !== null) {
        $headers['Content-Type'] = $explicitMime;
    }

    return response()->file($fullPath, $headers);
})->where('path', '.*')->name('storage.fallback');

Route::middleware(['auth', 'active', 'can:cms.view'])
    ->get('/cms/preview/{page}', [PublicPageController::class, 'preview'])
    ->name('cms.pages.preview');

Route::middleware(['auth', 'active'])
    ->prefix('admin/media')
    ->group(function (): void {
        Route::post('/jodit-upload', [JoditMediaController::class, 'upload'])->name('admin.media.jodit-upload');
        Route::get('/jodit-browse', [JoditMediaController::class, 'browse'])->name('admin.media.jodit-browse');
    });

Route::middleware(['auth', 'active', 'verified', 'customer'])
    ->group(function (): void {
        Route::get('/dashboard', CustomerDashboardController::class)->name('customer.dashboard');
    });

// Published dynamic CMS pages (e.g. /about, /contact, /terms, /privacy, /faqs).
// Explicitly excludes reserved application prefixes so domain, auth, admin, and API routes are never shadowed.
Route::get('/{slug}', [PublicPageController::class, 'show'])
    ->where('slug', '^(?!(?:admin|api|dashboard|destinations|regions|skardu|astore|hunza|fairy-meadows|chitral|neelam-valley|naran-kaghan|sawat-valley-kalam|tours|treks|family-tour|corporate-tours|luxury-tours|religious-tours|historical-tours|bookings|hotels|fleet|digital-nomads|blogs|verify|sitemap\.xml|robots\.txt|login|logout|register|forgot-password|reset-password|verify-email|email|cms|livewire|storage|up)(?:/|$))[a-z0-9]+(?:-[a-z0-9]+)*$')
    ->name('cms.pages.show');
