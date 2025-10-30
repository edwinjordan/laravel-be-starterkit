<?php

use App\Services\AuthService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Config;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Set JWT configuration for testing
    Config::set('jwt.secret', 'testing_jwt_secret_key_for_phpunit_tests');
    Config::set('jwt.ttl', 60);
    Config::set('jwt.refresh_ttl', 20160);
});

test('auth service can register a new user', function () {
    $authService = new AuthService();
    
    $userData = [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'phone' => '1234567890'
    ];
    
    $result = $authService->register($userData);
    
    expect($result)->toHaveKey('user')
                   ->and($result)->toHaveKey('token')
                   ->and($result['user'])->toBeInstanceOf(User::class)
                   ->and($result['user']->email)->toBe('test@example.com')
                   ->and($result['user']->name)->toBe('Test User')
                   ->and($result['token'])->toBeString();
    
    $this->assertDatabaseHas('users', [
        'email' => 'test@example.com',
        'name' => 'Test User',
        'phone' => '1234567890'
    ]);
});

test('auth service can login user with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123')
    ]);
    
    $authService = new AuthService();
    
    $result = $authService->login([
        'email' => 'test@example.com',
        'password' => 'password123'
    ]);
    
    expect($result)->toHaveKey('user')
                   ->and($result)->toHaveKey('token')
                   ->and($result['user']->id)->toBe($user->id)
                   ->and($result['token'])->toBeString();
});

test('auth service returns null for invalid login credentials', function () {
    User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123')
    ]);
    
    $authService = new AuthService();
    
    $result = $authService->login([
        'email' => 'test@example.com',
        'password' => 'wrongpassword'
    ]);
    
    expect($result)->toBeNull();
});