<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use Tests\Traits\CreatesMenus;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;

class MenuTest extends TestCase
{
    use RefreshDatabase, CreatesMenus;

    /** @test */
    public function it_has_fillable_attributes()
    {
        $fillable = [
            'name', 'slug', 'url', 'icon', 'parent_id', 
            'sort_order', 'is_active', 'permissions'
        ];
        $menu = new Menu();

        $this->assertEquals($fillable, $menu->getFillable());
    }

    /** @test */
    public function it_casts_attributes_correctly()
    {
        $menu = Menu::factory()->create([
            'permissions' => ['read', 'write'],
            'is_active' => 1
        ]);

        $this->assertIsArray($menu->permissions);
        $this->assertIsBool($menu->is_active);
        $this->assertEquals(['read', 'write'], $menu->permissions);
        $this->assertTrue($menu->is_active);
    }

    /** @test */
    public function it_has_parent_relationship()
    {
        $parent = $this->createParentMenu();
        $child = $this->createChildMenu($parent->id);

        $this->assertInstanceOf(Menu::class, $child->parent);
        $this->assertEquals($parent->id, $child->parent->id);
    }

    /** @test */
    public function it_has_children_relationship()
    {
        $hierarchy = $this->createMenuHierarchy(3);
        $parent = $hierarchy['parent'];

        $this->assertCount(3, $parent->children);
        $parent->children->each(function ($child) use ($parent) {
            $this->assertInstanceOf(Menu::class, $child);
            $this->assertEquals($parent->id, $child->parent_id);
        });
    }

    /** @test */
    public function children_are_ordered_by_sort_order()
    {
        $parent = $this->createParentMenu();
        $child1 = $this->createChildMenu($parent->id, ['sort_order' => 3]);
        $child2 = $this->createChildMenu($parent->id, ['sort_order' => 1]);
        $child3 = $this->createChildMenu($parent->id, ['sort_order' => 2]);

        $children = $parent->fresh()->children;

        $this->assertEquals($child2->id, $children[0]->id); // sort_order = 1
        $this->assertEquals($child3->id, $children[1]->id); // sort_order = 2
        $this->assertEquals($child1->id, $children[2]->id); // sort_order = 3
    }

    /** @test */
    public function it_has_active_scope()
    {
        Menu::factory()->active()->count(3)->create();
        Menu::factory()->inactive()->count(2)->create();

        $activeMenus = Menu::active()->get();

        $this->assertCount(3, $activeMenus);
        $activeMenus->each(function ($menu) {
            $this->assertTrue($menu->is_active);
        });
    }

    /** @test */
    public function it_has_parents_scope()
    {
        $this->createParentMenus(3);
        $this->createChildMenu();
        $this->createChildMenu();

        $parentMenus = Menu::parents()->get();

        $this->assertCount(4, $parentMenus); // 3 parents + 1 from createChildMenu auto-creation
        $parentMenus->each(function ($menu) {
            $this->assertNull($menu->parent_id);
        });
    }

    /** @test */
    public function it_can_get_hierarchical_menu_structure()
    {
        $this->createMenuHierarchy(2);  // Parent with 2 children
        $this->createMenuHierarchy(1);  // Parent with 1 child
        Menu::factory()->inactive()->create(); // Inactive parent (should be excluded)

        $hierarchical = Menu::getHierarchical();

        $this->assertCount(2, $hierarchical); // Only active parents
        
        $firstParent = $hierarchical->first();
        $this->assertCount(2, $firstParent->children);
        
        $secondParent = $hierarchical->last();
        $this->assertCount(1, $secondParent->children);

        // Ensure all are active and properly ordered
        $hierarchical->each(function ($parent) {
            $this->assertTrue($parent->is_active);
            $parent->children->each(function ($child) {
                $this->assertTrue($child->is_active);
            });
        });
    }

    /** @test */
    public function it_can_create_menu_with_all_attributes()
    {
        $menuData = [
            'name' => 'Test Menu',
            'slug' => 'test-menu',
            'url' => '/test-menu',
            'icon' => 'fas fa-test',
            'parent_id' => null,
            'sort_order' => 5,
            'is_active' => true,
            'permissions' => ['read_test', 'write_test']
        ];

        $menu = Menu::create($menuData);

        $this->assertEquals('Test Menu', $menu->name);
        $this->assertEquals('test-menu', $menu->slug);
        $this->assertEquals('/test-menu', $menu->url);
        $this->assertEquals('fas fa-test', $menu->icon);
        $this->assertNull($menu->parent_id);
        $this->assertEquals(5, $menu->sort_order);
        $this->assertTrue($menu->is_active);
        $this->assertEquals(['read_test', 'write_test'], $menu->permissions);

        $this->assertDatabaseHas('menus', [
            'name' => 'Test Menu',
            'slug' => 'test-menu'
        ]);
    }

    /** @test */
    public function it_can_create_child_menu()
    {
        $parent = $this->createParentMenu();

        $childData = [
            'name' => 'Child Menu',
            'slug' => 'child-menu',
            'url' => '/child-menu',
            'parent_id' => $parent->id,
            'sort_order' => 1,
            'is_active' => true
        ];

        $child = Menu::create($childData);

        $this->assertEquals($parent->id, $child->parent_id);
        $this->assertInstanceOf(Menu::class, $child->parent);
        $this->assertEquals($parent->id, $child->parent->id);
    }

    /** @test */
    public function it_can_update_menu_attributes()
    {
        $menu = Menu::factory()->create([
            'name' => 'Original Name',
            'is_active' => true
        ]);

        $menu->update([
            'name' => 'Updated Name',
            'is_active' => false
        ]);

        $this->assertEquals('Updated Name', $menu->name);
        $this->assertFalse($menu->is_active);

        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'name' => 'Updated Name',
            'is_active' => false
        ]);
    }

    /** @test */
    public function menu_factory_creates_valid_menu()
    {
        $menu = Menu::factory()->create();

        $this->assertNotNull($menu->name);
        $this->assertNotNull($menu->slug);
        $this->assertIsInt($menu->sort_order);
        $this->assertIsBool($menu->is_active);
        
        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'slug' => $menu->slug
        ]);
    }

    /** @test */
    public function menu_factory_can_create_parent_menu()
    {
        $parent = Menu::factory()->parent()->create();

        $this->assertNull($parent->parent_id);
    }

    /** @test */
    public function menu_factory_can_create_child_menu()
    {
        $parent = $this->createParentMenu();
        $child = Menu::factory()->child($parent->id)->create();

        $this->assertEquals($parent->id, $child->parent_id);
    }

    /** @test */
    public function menu_factory_can_create_active_menu()
    {
        $menu = Menu::factory()->active()->create();

        $this->assertTrue($menu->is_active);
    }

    /** @test */
    public function menu_factory_can_create_inactive_menu()
    {
        $menu = Menu::factory()->inactive()->create();

        $this->assertFalse($menu->is_active);
    }

    /** @test */
    public function it_can_delete_menu_with_children()
    {
        $hierarchy = $this->createMenuHierarchy(2);
        $parent = $hierarchy['parent'];
        $children = $hierarchy['children'];

        $parent->delete();

        // Parent should be deleted
        $this->assertDatabaseMissing('menus', ['id' => $parent->id]);

        // Children should still exist (no cascade delete by default)
        // If you implement cascade delete, update this test
        $children->each(function ($child) {
            $this->assertDatabaseHas('menus', ['id' => $child->id]);
        });
    }
}