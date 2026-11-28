<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Cms\Models\CmsPage;
use Database\Seeders\CmsDefaultPagesSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsPageEditorUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cms_page_editor_renders_tabbed_novice_friendly_ui(): void
    {
        $this->seed([RbacSeeder::class, CmsDefaultPagesSeeder::class]);

        $admin = User::factory()->create(['account_type' => 'staff', 'is_active' => true]);
        $admin->assignRole('Super Admin');

        $home = CmsPage::query()->where('is_homepage', true)->firstOrFail();

        $response = $this->actingAs($admin)->get("/admin/cms-pages/{$home->id}/edit");

        $response->assertOk();
        $response->assertSee('1. Page Sections (Visual Builder)');
        $response->assertSee('2. Page Title & URL');
        $response->assertSee('3. SEO & Search Engines');
        $response->assertSee('Save &amp; Publish Live', false);
        $response->assertSee('Quick Guide:');
    }
}
