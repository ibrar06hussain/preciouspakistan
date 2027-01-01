<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\TravellerReviewResource;
use App\Models\User;
use App\Modules\Communications\Models\TravellerReview;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Rbac\Support\RbacCatalog;
use Database\Seeders\BlogSetupSeeder;
use Database\Seeders\CmsDefaultPagesSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\TravellerReviewsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TravellerFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function makeSuperAdmin(): User
    {
        $user = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'reviews-admin@preciouspakistan.com',
            'password' => bcrypt('Secret123!'),
            'account_type' => AccountType::Staff,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole(RbacCatalog::ROLE_SUPER_ADMIN);

        return $user;
    }

    public function test_homepage_renders_traveller_feedback_slider_after_blogs_and_moderates_public_submissions(): void
    {
        $this->seed([
            RbacSeeder::class,
            CmsDefaultPagesSeeder::class,
            BlogSetupSeeder::class,
            TravellerReviewsSeeder::class,
        ]);

        // Re-running seeder is idempotent.
        $this->seed(TravellerReviewsSeeder::class);
        $this->assertSame(6, TravellerReview::query()->count());

        $homeResponse = $this->get('/');
        $homeResponse->assertOk();
        $html = $homeResponse->getContent();

        $blogsPos = strpos($html, 'data-cms-section="blogs_slider"');
        $feedbackPos = strpos($html, 'data-cms-section="traveller_feedback"');
        $this->assertNotFalse($blogsPos);
        $this->assertNotFalse($feedbackPos);
        $this->assertGreaterThan($blogsPos, $feedbackPos, 'Expected traveller_feedback section after blogs_slider on Homepage.');

        $homeResponse->assertSee('Traveller Feedback');
        $homeResponse->assertSee('Share Your Feedback');
        $homeResponse->assertSee('Sarah &amp; James Thornton', false);
        $homeResponse->assertSee('4.8 / 5');

        // Public review submission is saved as pending and hidden from Homepage until approved.
        $this->assertNull(TravellerReviewResource::getNavigationBadge());

        $postResponse = $this->from('/')->post('/reviews', [
            'traveler_name' => 'Omar Farooq',
            'traveler_email' => 'omar@example.com',
            'traveler_origin' => 'Islamabad, Pakistan',
            'trip_name' => '5-Day Swat & Kalam Tour',
            'rating' => 5,
            'feedback' => 'Fantastic mountain itinerary with very helpful staff and clean rooms.',
        ]);

        $postResponse->assertRedirect('/');
        $postResponse->assertSessionHas('review_status');

        $pending = TravellerReview::query()->where('traveler_name', 'Omar Farooq')->first();
        $this->assertNotNull($pending);
        $this->assertSame(TravellerReview::STATUS_PENDING, $pending->status);
        $this->assertSame('1', TravellerReviewResource::getNavigationBadge());

        $this->get('/')->assertDontSee('Omar Farooq');

        // Once approved, it appears live on Homepage and pending badge clears.
        $pending->update(['status' => TravellerReview::STATUS_APPROVED]);
        $this->assertNull(TravellerReviewResource::getNavigationBadge());
        $this->get('/')->assertSee('Omar Farooq');
    }

    public function test_admin_can_manage_traveller_reviews_and_global_search(): void
    {
        $this->seed([RbacSeeder::class, TravellerReviewsSeeder::class]);
        $admin = $this->makeSuperAdmin();
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertSame('Bookings & CRM', TravellerReviewResource::getNavigationGroup());
        $this->assertNotEmpty(TravellerReviewResource::getGlobalSearchResults('Sarah'));

        $this->get('/admin/traveller-reviews')->assertOk()->assertSee('Traveller Reviews');
        $this->get('/admin/traveller-reviews/create')->assertOk();
    }
}
