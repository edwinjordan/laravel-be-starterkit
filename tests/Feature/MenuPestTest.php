<?php

use App\Models\Menu;
use App\Models\User;
use Tests\Traits\AuthenticatesUsers;
use Tests\Traits\CreatesMenus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;

uses(RefreshDatabase::class, AuthenticatesUsers::class, CreatesMenus::class);

beforeEach(function () {
    // Set JWT configuration for testing
    Config::set('jwt.secret', 'testing_jwt_secret_key_for_phpunit_tests');
    Config::set('jwt.ttl', 60);
    Config::set('jwt.refresh_ttl', 20160);
});

test('authenticated user can get all menus', function () {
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
    expect($responseData['data'])->toHaveCount(3);
    
    foreach ($responseData['data'] as $menu) {
        expect($menu['is_active'])->toBeTrue();
    }
});

test('authenticated user can create menu', function () {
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
});

test('user cannot create menu with invalid data', function () {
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
});

test('authenticated user can delete menu', function () {
    $data = $this->createUserWithToken();
    $menu = $this->createParentMenu();

    $response = $this->deleteJson("/api/menus/{$menu->id}", [], $data['headers']);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Menu berhasil dihapus'
        ]);

    $this->assertDatabaseMissing('menus', ['id' => $menu->id]);
});

test('unauthenticated user cannot access menu endpoints', function () {
    $menu = $this->createParentMenu();

    // Test some menu endpoints without authentication
    $endpoints = [
        ['GET', '/api/menus'],
        ['POST', '/api/menus'],
        ['GET', "/api/menus/{$menu->id}"],
        ['DELETE', "/api/menus/{$menu->id}"]
    ];

    foreach ($endpoints as [$method, $endpoint]) {
        $response = $this->json($method, $endpoint);
        expect($response->status())->toBe(401, "Endpoint {$method} {$endpoint} should require authentication");
    }
});