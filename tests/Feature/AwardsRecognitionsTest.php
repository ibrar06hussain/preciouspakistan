<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\AwardRecognitionResource;
use App\Models\User;
use App\Modules\Cms\Models\AwardRecognition;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Rbac\Support\RbacCatalog;
use Database\Seeders\AwardsRecognitionsSeeder;
use Database\Seeders\CmsDefaultPagesSeeder;
use Database\Seeders\HomepageCloneSeeder;
use Database\Seeders\RbacSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AwardsRecognitionsTest extends TestCase
{
    use RefreshDatabase;

    private function makeSuperAdmin(): User
    {
        $user = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'awards-admin@preciouspakistan.com',
            'password' => bcrypt('Secret123!'),
            'account_type' => AccountType::Staff,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole(RbacCatalog::ROLE_SUPER_ADMIN);

        return $user;
    }

    public function test_homepage_displays_registrations_and_recognitions_from_database_and_reflects_admin_crud(): void
    {
        $this->seed([
            RbacSeeder::class,
            CmsDefaultPagesSeeder::class,
            HomepageCloneSeeder::class,
            AwardsRecognitionsSeeder::class,
        ]);

        // Seeder is idempotent.
        $this->seed(AwardsRecognitionsSeeder::class);
        $this->assertSame(6, AwardRecognition::query()->count());

        $this->get('/')
            ->assertOk()
            ->assertSee('Registrations &amp; Recognitions', false)
            ->assertSee('DTS Licensed Operator');

        // Admin adds a new registration with official link.
        $secp = AwardRecognition::query()->create([
            'title' => 'SECP Registered Company',
            'subtitle' => 'Securities & Exchange Commission of Pakistan',
            'icon' => 'shield-check',
            'link_url' => 'https://www.secp.gov.pk',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('SECP Registered Company')
            ->assertSee('https://www.secp.gov.pk', false);

        // Admin edits and then deletes an item; Homepage updates dynamically.
        $secp->update(['title' => 'SECP Verified Tour Operator']);
        $this->get('/')->assertSee('SECP Verified Tour Operator');

        $secp->delete();
        $this->get('/')->assertDontSee('SECP Verified Tour Operator');

        // Admin resource & Global Search work cleanly.
        $admin = $this->makeSuperAdmin();
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertSame('Website & SEO', AwardRecognitionResource::getNavigationGroup());
        $this->assertNotEmpty(AwardRecognitionResource::getGlobalSearchResults('DTS Licensed'));

        $this->get('/admin/award-recognitions')->assertOk()->assertSee('Registrations &amp; Recognitions', false);
        $this->get('/admin/award-recognitions/create')->assertOk();
    }
}
