<?php

namespace Tests\Feature\Menu;

use Tests\TestCase;
use Tests\Traits\AuthenticatesUsers;
use Tests\Traits\CreatesMenus;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class MenuManagementTest extends TestCase
{
    use RefreshDatabase, AuthenticatesUsers, CreatesMenus;

    /** @test */
    public function authenticated_user_can_get_all_menus()
    {
        $data = $this->createUserWithToken();
        
        Menu::factory()->active()->count(3)->create();
        Menu::factory()->inactive()->count(2)->create();

        $response = $this->getJson('/api/menus', $data['headers']);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => [
                        'id', 'name', 'slug', 'url', 'icon', 'parent_id',
                        'sort_order', 'is_active', 'permissions',
                        'created_at', 'updated_at'
                    ]
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Menu berhasil diambil'
            ]);

        // Should only return active menus
        $responseData = $response->json();
        $this->assertCount(3, $responseData['data']);
        
        foreach ($responseData['data'] as $menu) {
            $this->assertTrue($menu['is_active']);
        }
    }

    /** @test */
    public function authenticated_user_can_get_hierarchical_menus()
    {
        $data = $this->createUserWithToken();
        
        $this->createMenuHierarchy(2); // Parent with 2 children
        $this->createMenuHierarchy(1); // Parent with 1 child

        $response = $this->getJson('/api/menus?hierarchical=true', $data['headers']);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => [
                        'id', 'name', 'slug', 'url', 'icon', 'parent_id',
                        'sort_order', 'is_active', 'permissions',
                        'children' => [
                            '*' => [
                                'id', 'name', 'slug', 'url', 'icon', 'parent_id',
                                'sort_order', 'is_active', 'permissions'
                            ]
                        ],
                        'created_at', 'updated_at'
                    ]
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Menu berhasil diambil'
            ]);

        $responseData = $response->json();
        $this->assertCount(2, $responseData['data']); // 2 parent menus
        
        $firstParent = $responseData['data'][0];
        $secondParent = $responseData['data'][1];
        
        $this->assertCount(2, $firstParent['children']);
        $this->assertCount(1, $secondParent['children']);
    }

    /** @test */
    public function authenticated_user_can_create_menu()
    {
        $data = $this->createUserWithToken();

        $menuData = [
            'name' => 'Test Menu',
            'slug' => 'test-menu',
            'url' => '/test-menu',
            'icon' => 'fas fa-test',
            'sort_order' => 5,
            'is_active' => true,
            'permissions' => ['read_test', 'write_test']
        ];

        $response = $this->postJson('/api/menus', $menuData, $data['headers']);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id', 'name', 'slug', 'url', 'icon', 'parent_id',
                    'sort_order', 'is_active', 'permissions',
                    'created_at', 'updated_at'
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Menu berhasil dibuat',
                'data' => [
                    'name' => 'Test Menu',
                    'slug' => 'test-menu',
                    'url' => '/test-menu',
                    'icon' => 'fas fa-test',
                    'sort_order' => 5,
                    'is_active' => true,
                    'permissions' => ['read_test', 'write_test']
                ]
            ]);

        $this->assertDatabaseHas('menus', [
            'name' => 'Test Menu',
            'slug' => 'test-menu',
            'url' => '/test-menu'
        ]);
    }

    /** @test */
    public function authenticated_user_can_create_child_menu()
    {
        $data = $this->createUserWithToken();
        $parent = $this->createParentMenu();

        $childData = [
            'name' => 'Child Menu',
            'slug' => 'child-menu',
            'url' => '/child-menu',
            'parent_id' => $parent->id,
            'sort_order' => 1,
            'is_active' => true
        ];

        $response = $this->postJson('/api/menus', $childData, $data['headers']);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Menu berhasil dibuat',
                'data' => [
                    'name' => 'Child Menu',
                    'parent_id' => $parent->id
                ]
            ]);

        $this->assertDatabaseHas('menus', [
            'name' => 'Child Menu',
            'parent_id' => $parent->id
        ]);
    }

    /** @test */
    public function user_cannot_create_menu_with_invalid_data()
    {
        $data = $this->createUserWithToken();

        $invalidData = [
            'name' => '', // required
            'slug' => 'invalid slug!', // invalid format
            'parent_id' => 999, // doesn't exist
            'sort_order' => -1 // invalid
        ];

        $response = $this->postJson('/api/menus', $invalidData, $data['headers']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'slug', 'parent_id', 'sort_order']);
    }

    /** @test */
    public function user_cannot_create_menu_with_duplicate_slug()
    {
        $data = $this->createUserWithToken();
        Menu::factory()->create(['slug' => 'existing-slug']);

        $menuData = [
            'name' => 'New Menu',
            'slug' => 'existing-slug'
        ];

        $response = $this->postJson('/api/menus', $menuData, $data['headers']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);
    }

    /** @test */
    public function authenticated_user_can_view_menu_detail()
    {
        $data = $this->createUserWithToken();
        $menu = $this->createParentMenu();

        $response = $this->getJson("/api/menus/{$menu->id}", $data['headers']);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id', 'name', 'slug', 'url', 'icon', 'parent_id',
                    'sort_order', 'is_active', 'permissions',
                    'parent', 'children',
                    'created_at', 'updated_at'
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Menu berhasil diambil',
                'data' => [
                    'id' => $menu->id,
                    'name' => $menu->name,
                    'slug' => $menu->slug
                ]
            ]);
    }

    /** @test */
    public function authenticated_user_can_update_menu()
    {
        $data = $this->createUserWithToken();
        $menu = $this->createParentMenu([
            'name' => 'Original Menu',
            'slug' => 'original-menu'
        ]);

        $updateData = [
            'name' => 'Updated Menu',
            'slug' => 'updated-menu',
            'url' => '/updated-menu',
            'is_active' => false
        ];

        $response = $this->putJson("/api/menus/{$menu->id}", $updateData, $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Menu berhasil diperbarui',
                'data' => [
                    'name' => 'Updated Menu',
                    'slug' => 'updated-menu',
                    'url' => '/updated-menu',
                    'is_active' => false
                ]
            ]);

        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'name' => 'Updated Menu',
            'slug' => 'updated-menu'
        ]);
    }

    /** @test */
    public function user_cannot_update_menu_with_invalid_data()
    {
        $data = $this->createUserWithToken();
        $menu = $this->createParentMenu();

        $invalidData = [
            'name' => '',
            'slug' => 'invalid slug!',
            'sort_order' => -1
        ];

        $response = $this->putJson("/api/menus/{$menu->id}", $invalidData, $data['headers']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'slug', 'sort_order']);
    }

    /** @test */
    public function user_cannot_update_menu_slug_to_existing_slug()
    {
        $data = $this->createUserWithToken();
        
        Menu::factory()->create(['slug' => 'existing-slug']);
        $menu = $this->createParentMenu(['slug' => 'original-slug']);

        $updateData = [
            'name' => 'Updated Menu',
            'slug' => 'existing-slug'
        ];

        $response = $this->putJson("/api/menus/{$menu->id}", $updateData, $data['headers']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);
    }

    /** @test */
    public function user_can_update_menu_with_same_slug()
    {
        $data = $this->createUserWithToken();
        $menu = $this->createParentMenu(['slug' => 'test-slug']);

        $updateData = [
            'name' => 'Updated Menu',
            'slug' => 'test-slug' // same slug
        ];

        $response = $this->putJson("/api/menus/{$menu->id}", $updateData, $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Updated Menu',
                    'slug' => 'test-slug'
                ]
            ]);
    }

    /** @test */
    public function authenticated_user_can_delete_menu()
    {
        $data = $this->createUserWithToken();
        $menu = $this->createParentMenu();

        $response = $this->deleteJson("/api/menus/{$menu->id}", [], $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Menu berhasil dihapus'
            ]);

        $this->assertDatabaseMissing('menus', ['id' => $menu->id]);
    }

    /** @test */
    public function deleting_parent_menu_also_deletes_children()
    {
        $data = $this->createUserWithToken();
        $hierarchy = $this->createMenuHierarchy(3);
        $parent = $hierarchy['parent'];
        $children = $hierarchy['children'];

        $response = $this->deleteJson("/api/menus/{$parent->id}", [], $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Menu berhasil dihapus'
            ]);

        // Parent should be deleted
        $this->assertDatabaseMissing('menus', ['id' => $parent->id]);

        // Children should also be deleted
        $children->each(function ($child) {
            $this->assertDatabaseMissing('menus', ['id' => $child->id]);
        });
    }

    /** @test */
    public function authenticated_user_can_toggle_menu_status()
    {
        $data = $this->createUserWithToken();
        $menu = $this->createParentMenu(['is_active' => true]);

        $response = $this->patchJson("/api/menus/{$menu->id}/toggle-status", [], $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Status menu berhasil diubah',
                'data' => [
                    'is_active' => false
                ]
            ]);

        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'is_active' => false
        ]);
    }

    /** @test */
    public function authenticated_user_can_reorder_menus()
    {
        $data = $this->createUserWithToken();
        
        $menu1 = Menu::factory()->create(['sort_order' => 1]);
        $menu2 = Menu::factory()->create(['sort_order' => 2]);
        $menu3 = Menu::factory()->create(['sort_order' => 3]);

        $newOrder = [$menu3->id, $menu1->id, $menu2->id];

        $response = $this->putJson('/api/menus/reorder', [
            'menu_ids' => $newOrder
        ], $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Urutan menu berhasil diperbarui'
            ]);

        // Verify new sort orders
        $this->assertDatabaseHas('menus', ['id' => $menu3->id, 'sort_order' => 1]);
        $this->assertDatabaseHas('menus', ['id' => $menu1->id, 'sort_order' => 2]);
        $this->assertDatabaseHas('menus', ['id' => $menu2->id, 'sort_order' => 3]);
    }

    /** @test */
    public function user_cannot_reorder_menus_with_invalid_data()
    {
        $data = $this->createUserWithToken();

        $response = $this->putJson('/api/menus/reorder', [
            'menu_ids' => [999, 998] // non-existent menu IDs
        ], $data['headers']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['menu_ids.0', 'menu_ids.1']);
    }

    /** @test */
    public function user_cannot_reorder_menus_with_missing_menu_ids()
    {
        $data = $this->createUserWithToken();

        $response = $this->putJson('/api/menus/reorder', [], $data['headers']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['menu_ids']);
    }

    /** @test */
    public function unauthenticated_user_cannot_access_menu_endpoints()
    {
        $menu = $this->createParentMenu();

        // Test all menu endpoints without authentication
        $endpoints = [
            ['GET', '/api/menus'],
            ['POST', '/api/menus'],
            ['GET', "/api/menus/{$menu->id}"],
            ['PUT', "/api/menus/{$menu->id}"],
            ['DELETE', "/api/menus/{$menu->id}"],
            ['PATCH', "/api/menus/{$menu->id}/toggle-status"],
            ['PUT', '/api/menus/reorder']
        ];

        foreach ($endpoints as [$method, $endpoint]) {
            $response = $this->json($method, $endpoint);
            $response->assertStatus(401, "Endpoint {$method} {$endpoint} should require authentication");
        }
    }

    /** @test */
    public function menu_not_found_returns_404()
    {
        $data = $this->createUserWithToken();

        $response = $this->getJson('/api/menus/999', $data['headers']);

        $response->assertStatus(404);
    }

    /** @test */
    public function updating_non_existent_menu_returns_404()
    {
        $data = $this->createUserWithToken();

        $response = $this->putJson('/api/menus/999', [
            'name' => 'Updated Menu'
        ], $data['headers']);

        $response->assertStatus(404);
    }

    /** @test */
    public function deleting_non_existent_menu_returns_404()
    {
        $data = $this->createUserWithToken();

        $response = $this->deleteJson('/api/menus/999', [], $data['headers']);

        $response->assertStatus(404);
    }

    /** @test */
    public function toggling_status_of_non_existent_menu_returns_404()
    {
        $data = $this->createUserWithToken();

        $response = $this->patchJson('/api/menus/999/toggle-status', [], $data['headers']);

        $response->assertStatus(404);
    }
}