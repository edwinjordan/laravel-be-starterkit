<?php

namespace Tests\Unit\Repositories;

use Tests\TestCase;
use Tests\Traits\CreatesMenus;
use App\Repositories\MenuRepository;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;

class MenuRepositoryTest extends TestCase
{
    use RefreshDatabase, CreatesMenus;

    protected MenuRepository $menuRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->menuRepository = new MenuRepository(new Menu());
    }

    /** @test */
    public function it_can_get_active_menus()
    {
        Menu::factory()->active()->count(3)->create();
        Menu::factory()->inactive()->count(2)->create();

        $activeMenus = $this->menuRepository->getActive();

        $this->assertCount(3, $activeMenus);
        $activeMenus->each(function ($menu) {
            $this->assertTrue($menu->is_active);
        });
    }

    /** @test */
    public function it_can_get_parent_menus_only()
    {
        $this->createParentMenus(3);
        $this->createChildMenu();
        $this->createChildMenu();

        $parentMenus = $this->menuRepository->getParents();

        $this->assertCount(4, $parentMenus); // 3 created parents + 1 from createChildMenu calls
        $parentMenus->each(function ($menu) {
            $this->assertNull($menu->parent_id);
        });
    }

    /** @test */
    public function it_can_get_hierarchical_menus()
    {
        $this->createMenuHierarchy(2);
        $this->createMenuHierarchy(1);

        $hierarchicalMenus = $this->menuRepository->getHierarchical();

        $this->assertCount(2, $hierarchicalMenus);
        
        $firstParent = $hierarchicalMenus->first();
        $this->assertCount(2, $firstParent->children);
        
        $secondParent = $hierarchicalMenus->last();
        $this->assertCount(1, $secondParent->children);
    }

    /** @test */
    public function it_can_find_menu_by_slug()
    {
        $menu = Menu::factory()->create(['slug' => 'unique-test-slug']);

        $foundMenu = $this->menuRepository->findBySlug('unique-test-slug');

        $this->assertNotNull($foundMenu);
        $this->assertEquals($menu->id, $foundMenu->id);
        $this->assertEquals('unique-test-slug', $foundMenu->slug);
    }

    /** @test */
    public function it_returns_null_for_non_existent_slug()
    {
        $foundMenu = $this->menuRepository->findBySlug('non-existent-slug');

        $this->assertNull($foundMenu);
    }

    /** @test */
    public function it_can_check_if_slug_exists()
    {
        Menu::factory()->create(['slug' => 'existing-slug']);

        $exists = $this->menuRepository->slugExists('existing-slug');
        $notExists = $this->menuRepository->slugExists('non-existent-slug');

        $this->assertTrue($exists);
        $this->assertFalse($notExists);
    }

    /** @test */
    public function it_can_check_slug_exists_excluding_menu()
    {
        $menu1 = Menu::factory()->create(['slug' => 'slug-1']);
        $menu2 = Menu::factory()->create(['slug' => 'slug-2']);

        $exists = $this->menuRepository->slugExists('slug-2', $menu1->id);
        $notExists = $this->menuRepository->slugExists('slug-2', $menu2->id);

        $this->assertTrue($exists);
        $this->assertFalse($notExists);
    }

    /** @test */
    public function it_can_get_children_of_menu()
    {
        $parent = $this->createParentMenu();
        $child1 = $this->createChildMenu($parent->id, ['sort_order' => 2]);
        $child2 = $this->createChildMenu($parent->id, ['sort_order' => 1]);
        
        // Create child for different parent to ensure filtering
        $otherParent = $this->createParentMenu();
        $this->createChildMenu($otherParent->id);

        $children = $this->menuRepository->getChildren($parent->id);

        $this->assertCount(2, $children);
        
        // Should be ordered by sort_order
        $this->assertEquals($child2->id, $children->first()->id); // sort_order = 1
        $this->assertEquals($child1->id, $children->last()->id);  // sort_order = 2
    }

    /** @test */
    public function it_can_get_menu_with_children()
    {
        $hierarchy = $this->createMenuHierarchy(3);
        $parent = $hierarchy['parent'];

        $menuWithChildren = $this->menuRepository->getWithChildren($parent->id);

        $this->assertNotNull($menuWithChildren);
        $this->assertEquals($parent->id, $menuWithChildren->id);
        $this->assertCount(3, $menuWithChildren->children);
        
        // Ensure children are loaded and active
        $menuWithChildren->children->each(function ($child) {
            $this->assertTrue($child->is_active);
        });
    }

    /** @test */
    public function it_can_update_sort_order_for_multiple_menus()
    {
        $menu1 = Menu::factory()->create(['sort_order' => 1]);
        $menu2 = Menu::factory()->create(['sort_order' => 2]);
        $menu3 = Menu::factory()->create(['sort_order' => 3]);

        $newOrder = [$menu3->id, $menu1->id, $menu2->id];

        $result = $this->menuRepository->updateSortOrder($newOrder);

        $this->assertTrue($result);

        $this->assertDatabaseHas('menus', ['id' => $menu3->id, 'sort_order' => 1]);
        $this->assertDatabaseHas('menus', ['id' => $menu1->id, 'sort_order' => 2]);
        $this->assertDatabaseHas('menus', ['id' => $menu2->id, 'sort_order' => 3]);
    }

    /** @test */
    public function it_can_get_menus_by_permission()
    {
        Menu::factory()->active()->create(['permissions' => ['read_users', 'write_users']]);
        Menu::factory()->active()->create(['permissions' => ['read_reports']]);
        Menu::factory()->active()->create(['permissions' => ['read_users']]);
        Menu::factory()->inactive()->create(['permissions' => ['read_users']]); // Should be excluded

        $menusWithPermission = $this->menuRepository->getByPermission('read_users');

        $this->assertCount(2, $menusWithPermission);
        
        $menusWithPermission->each(function ($menu) {
            $this->assertTrue($menu->is_active);
            $this->assertContains('read_users', $menu->permissions);
        });
    }

    /** @test */
    public function it_can_create_menu()
    {
        $menuData = [
            'name' => 'Test Menu',
            'slug' => 'test-menu',
            'url' => '/test',
            'icon' => 'fas fa-test',
            'sort_order' => 5,
            'is_active' => true,
            'permissions' => ['test_permission']
        ];

        $menu = $this->menuRepository->create($menuData);

        $this->assertInstanceOf(Menu::class, $menu);
        $this->assertEquals('Test Menu', $menu->name);
        $this->assertEquals('test-menu', $menu->slug);
        
        $this->assertDatabaseHas('menus', [
            'name' => 'Test Menu',
            'slug' => 'test-menu'
        ]);
    }

    /** @test */
    public function it_can_update_menu()
    {
        $menu = Menu::factory()->create(['name' => 'Original Name']);

        $updatedMenu = $this->menuRepository->update($menu, ['name' => 'Updated Name']);

        $this->assertEquals('Updated Name', $updatedMenu->name);
        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'name' => 'Updated Name'
        ]);
    }

    /** @test */
    public function it_can_delete_menu()
    {
        $menu = Menu::factory()->create();

        $result = $this->menuRepository->delete($menu);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('menus', ['id' => $menu->id]);
    }

    /** @test */
    public function it_can_find_menu_by_id()
    {
        $menu = Menu::factory()->create();

        $foundMenu = $this->menuRepository->find($menu->id);

        $this->assertNotNull($foundMenu);
        $this->assertEquals($menu->id, $foundMenu->id);
    }

    /** @test */
    public function it_can_paginate_menus()
    {
        Menu::factory()->count(25)->create();

        $paginatedMenus = $this->menuRepository->paginate(10);

        $this->assertEquals(10, $paginatedMenus->count());
        $this->assertEquals(25, $paginatedMenus->total());
        $this->assertEquals(3, $paginatedMenus->lastPage());
    }
}