<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use Tests\Traits\CreatesMenus;
use App\Services\MenuService;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;

class MenuServiceTest extends TestCase
{
    use RefreshDatabase, CreatesMenus;

    protected MenuService $menuService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->menuService = new MenuService();
    }

    /** @test */
    public function it_can_get_hierarchical_menus()
    {
        $this->createMenuHierarchy(2);
        $this->createMenuHierarchy(1);

        $menus = $this->menuService->getHierarchical();

        $this->assertCount(2, $menus); // 2 parent menus
        
        $firstParent = $menus->first();
        $this->assertCount(2, $firstParent->children); // First parent has 2 children
        
        $secondParent = $menus->last();
        $this->assertCount(1, $secondParent->children); // Second parent has 1 child
    }

    /** @test */
    public function it_can_get_active_menus_only()
    {
        Menu::factory()->active()->count(3)->create();
        Menu::factory()->inactive()->count(2)->create();

        $activeMenus = $this->menuService->getActive();

        $this->assertCount(3, $activeMenus);
        $activeMenus->each(function ($menu) {
            $this->assertTrue($menu->is_active);
        });
    }

    /** @test */
    public function it_can_create_menu()
    {
        $menuData = [
            'name' => 'Test Menu',
            'slug' => 'test-menu',
            'url' => '/test-menu',
            'icon' => 'fas fa-test',
            'sort_order' => 1,
            'is_active' => true,
            'permissions' => ['read_test']
        ];

        $menu = $this->menuService->create($menuData);

        $this->assertEquals('Test Menu', $menu->name);
        $this->assertEquals('test-menu', $menu->slug);
        $this->assertEquals('/test-menu', $menu->url);
        $this->assertEquals('fas fa-test', $menu->icon);
        $this->assertEquals(1, $menu->sort_order);
        $this->assertTrue($menu->is_active);
        $this->assertEquals(['read_test'], $menu->permissions);
        
        $this->assertDatabaseHas('menus', [
            'name' => 'Test Menu',
            'slug' => 'test-menu'
        ]);
    }

    /** @test */
    public function it_can_update_menu()
    {
        $menu = $this->createParentMenu([
            'name' => 'Original Menu',
            'slug' => 'original-menu'
        ]);

        $updateData = [
            'name' => 'Updated Menu',
            'slug' => 'updated-menu',
            'url' => '/updated',
            'is_active' => false
        ];

        $updatedMenu = $this->menuService->update($menu, $updateData);

        $this->assertEquals('Updated Menu', $updatedMenu->name);
        $this->assertEquals('updated-menu', $updatedMenu->slug);
        $this->assertEquals('/updated', $updatedMenu->url);
        $this->assertFalse($updatedMenu->is_active);
        
        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'name' => 'Updated Menu',
            'slug' => 'updated-menu'
        ]);
    }

    /** @test */
    public function it_can_delete_menu_with_children()
    {
        $hierarchy = $this->createMenuHierarchy(2);
        $parent = $hierarchy['parent'];
        $children = $hierarchy['children'];

        $result = $this->menuService->delete($parent);

        $this->assertTrue($result);
        
        // Parent should be deleted
        $this->assertDatabaseMissing('menus', ['id' => $parent->id]);
        
        // Children should also be deleted
        $children->each(function ($child) {
            $this->assertDatabaseMissing('menus', ['id' => $child->id]);
        });
    }

    /** @test */
    public function it_can_toggle_menu_status()
    {
        $menu = $this->createParentMenu(['is_active' => true]);

        $toggledMenu = $this->menuService->toggleStatus($menu);

        $this->assertFalse($toggledMenu->is_active);
        
        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'is_active' => false
        ]);

        // Toggle again
        $toggledAgain = $this->menuService->toggleStatus($toggledMenu);
        
        $this->assertTrue($toggledAgain->is_active);
    }

    /** @test */
    public function it_can_reorder_menus()
    {
        $menu1 = Menu::factory()->create(['sort_order' => 1]);
        $menu2 = Menu::factory()->create(['sort_order' => 2]);
        $menu3 = Menu::factory()->create(['sort_order' => 3]);

        $newOrder = [$menu3->id, $menu1->id, $menu2->id];

        $result = $this->menuService->reorder($newOrder);

        $this->assertTrue($result);
        
        // Check new sort orders
        $this->assertDatabaseHas('menus', ['id' => $menu3->id, 'sort_order' => 1]);
        $this->assertDatabaseHas('menus', ['id' => $menu1->id, 'sort_order' => 2]);
        $this->assertDatabaseHas('menus', ['id' => $menu2->id, 'sort_order' => 3]);
    }

    /** @test */
    public function it_can_get_menu_by_slug()
    {
        $menu = $this->createParentMenu(['slug' => 'unique-slug']);

        $foundMenu = $this->menuService->getBySlug('unique-slug');

        $this->assertNotNull($foundMenu);
        $this->assertEquals($menu->id, $foundMenu->id);
        $this->assertEquals('unique-slug', $foundMenu->slug);
    }

    /** @test */
    public function it_returns_null_for_non_existent_slug()
    {
        $foundMenu = $this->menuService->getBySlug('non-existent-slug');

        $this->assertNull($foundMenu);
    }
}