<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Cms\Models\CmsMenu;
use App\Modules\Cms\Services\MenuService;
use Database\Seeders\CmsDefaultPagesSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiStepMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_and_render_three_level_nested_navigation_menu(): void
    {
        $this->seed([RbacSeeder::class, CmsDefaultPagesSeeder::class]);

        $admin = User::factory()->create(['account_type' => 'staff', 'is_active' => true]);
        $admin->assignRole('Super Admin');

        $headerMenu = CmsMenu::query()->where('location', CmsMenu::LOCATION_HEADER)->firstOrFail();

        $saved = app(MenuService::class)->saveMenu(
            actor: $admin,
            existing: $headerMenu,
            name: 'Primary Header',
            location: CmsMenu::LOCATION_HEADER,
            isActive: true,
            items: [
                [
                    'label' => 'Treks',
                    'url' => '#',
                    'children' => [
                        [
                            'label' => 'Easy',
                            'url' => '/tours?difficulty=easy',
                            'children' => [
                                ['label' => 'Tour A', 'url' => '/tours/tour-a'],
                                ['label' => 'Tour B', 'url' => '/tours/tour-b'],
                                ['label' => 'Tour C', 'url' => '/tours/tour-c'],
                            ],
                        ],
                        [
                            'label' => 'Moderate',
                            'url' => '/tours?difficulty=moderate',
                            'children' => [
                                ['label' => 'Tour D', 'url' => '/tours/tour-d'],
                                ['label' => 'Tour E', 'url' => '/tours/tour-e'],
                                ['label' => 'Tour F', 'url' => '/tours/tour-f'],
                            ],
                        ],
                        [
                            'label' => 'High Altitude',
                            'url' => '/tours?difficulty=expedition',
                        ],
                    ],
                ],
            ],
        );

        $tree = app(MenuService::class)->getItemsForLocation(CmsMenu::LOCATION_HEADER);
        $this->assertCount(1, $tree);
        $this->assertSame('Treks', $tree[0]['label']);
        $this->assertCount(3, $tree[0]['children']);
        $this->assertSame('Easy', $tree[0]['children'][0]['label']);
        $this->assertCount(3, $tree[0]['children'][0]['children']);
        $this->assertSame('Tour A', $tree[0]['children'][0]['children'][0]['label']);
        $this->assertSame('Tour D', $tree[0]['children'][1]['children'][0]['label']);

        $homeResponse = $this->get('/');
        $homeResponse->assertOk();
        $homeResponse->assertSee('Treks');
        $homeResponse->assertSee('Easy');
        $homeResponse->assertSee('Moderate');
        $homeResponse->assertSee('High Altitude');
        $homeResponse->assertSee('Tour A');
        $homeResponse->assertSee('Tour D');

        $adminResponse = $this->actingAs($admin)->get("/admin/cms-menus/{$saved->id}/edit");
        $adminResponse->assertOk();
        $adminResponse->assertSee('Multi-Step Navigation Builder (Up to 3 Levels)');
    }
}
