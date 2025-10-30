<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\AuthService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;
use Mockery;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AuthService $authService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authService = new AuthService();
    }

    /** @test */
    public function it_can_register_a_new_user()
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'phone' => '08123456789'
        ];

        $result = $this->authService->register($userData);

        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('token_type', $result);
        $this->assertArrayHasKey('expires_in', $result);
        
        $this->assertEquals('John Doe', $result['user']->name);
        $this->assertEquals('john@example.com', $result['user']->email);
        $this->assertEquals('08123456789', $result['user']->phone);
        $this->assertEquals('bearer', $result['token_type']);
        
        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'name' => 'John Doe',
            'phone' => '08123456789'
        ]);
    }

    /** @test */
    public function it_can_login_with_valid_credentials()
    {
        $user = User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('password123')
        ]);

        $credentials = [
            'email' => 'john@example.com',
            'password' => 'password123'
        ];

        $result = $this->authService->login($credentials);

        $this->assertNotNull($result);
        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('token_type', $result);
        $this->assertArrayHasKey('expires_in', $result);
        
        $this->assertEquals($user->id, $result['user']->id);
        $this->assertEquals('bearer', $result['token_type']);
    }

    /** @test */
    public function it_returns_null_for_invalid_credentials()
    {
        User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('password123')
        ]);

        $credentials = [
            'email' => 'john@example.com',
            'password' => 'wrongpassword'
        ];

        $result = $this->authService->login($credentials);

        $this->assertNull($result);
    }

    /** @test */
    public function it_can_logout_user()
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);
        
        // Mock JWTAuth facade
        JWTAuth::shouldReceive('getToken')->once()->andReturn($token);
        JWTAuth::shouldReceive('invalidate')->once()->with($token)->andReturn(true);

        $result = $this->authService->logout();

        $this->assertTrue($result);
    }

    /** @test */
    public function it_can_refresh_token()
    {
        $user = User::factory()->create();
        $oldToken = JWTAuth::fromUser($user);
        $newToken = 'new_jwt_token';

        // Mock JWTAuth facade
        JWTAuth::shouldReceive('getToken')->once()->andReturn($oldToken);
        JWTAuth::shouldReceive('refresh')->once()->with($oldToken)->andReturn($newToken);

        $result = $this->authService->refresh();

        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('token_type', $result);
        $this->assertArrayHasKey('expires_in', $result);
        $this->assertEquals($newToken, $result['token']);
        $this->assertEquals('bearer', $result['token_type']);
    }

    /** @test */
    public function it_can_get_authenticated_user()
    {
        $user = User::factory()->create();
        
        Auth::shouldReceive('user')->once()->andReturn($user);

        $result = $this->authService->me();

        $this->assertEquals($user->id, $result->id);
        $this->assertEquals($user->email, $result->email);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}