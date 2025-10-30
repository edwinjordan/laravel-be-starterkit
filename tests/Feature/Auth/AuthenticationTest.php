<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use Tests\Traits\AuthenticatesUsers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase, AuthenticatesUsers;

    /** @test */
    public function user_can_register_with_valid_data()
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '08123456789'
        ];

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id', 'name', 'email', 'phone', 'avatar',
                        'email_verified_at', 'created_at', 'updated_at'
                    ],
                    'token',
                    'token_type',
                    'expires_in'
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'User berhasil didaftarkan',
                'data' => [
                    'token_type' => 'bearer'
                ]
            ]);

        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '08123456789'
        ]);

        // Verify password is hashed
        $user = User::where('email', 'john@example.com')->first();
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    /** @test */
    public function user_cannot_register_with_invalid_data()
    {
        $invalidData = [
            'name' => '',
            'email' => 'invalid-email',
            'password' => '123', // Too short
            'password_confirmation' => 'different',
        ];

        $response = $this->postJson('/api/auth/register', $invalidData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    /** @test */
    public function user_cannot_register_with_duplicate_email()
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $userData = [
            'name' => 'Jane Doe',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ];

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /** @test */
    public function user_cannot_register_with_duplicate_phone()
    {
        User::factory()->create(['phone' => '08123456789']);

        $userData = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '08123456789'
        ];

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    /** @test */
    public function user_can_login_with_valid_credentials()
    {
        $user = User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('password123')
        ]);

        $credentials = [
            'email' => 'john@example.com',
            'password' => 'password123'
        ];

        $response = $this->postJson('/api/auth/login', $credentials);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id', 'name', 'email', 'phone', 'avatar',
                        'email_verified_at', 'created_at', 'updated_at'
                    ],
                    'token',
                    'token_type',
                    'expires_in'
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Login berhasil',
                'data' => [
                    'token_type' => 'bearer'
                ]
            ]);

        $responseData = $response->json();
        $this->assertEquals($user->id, $responseData['data']['user']['id']);
        $this->assertNotNull($responseData['data']['token']);
    }

    /** @test */
    public function user_cannot_login_with_invalid_credentials()
    {
        User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('password123')
        ]);

        $credentials = [
            'email' => 'john@example.com',
            'password' => 'wrongpassword'
        ];

        $response = $this->postJson('/api/auth/login', $credentials);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Email atau password salah'
            ]);
    }

    /** @test */
    public function user_cannot_login_with_invalid_email_format()
    {
        $credentials = [
            'email' => 'invalid-email',
            'password' => 'password123'
        ];

        $response = $this->postJson('/api/auth/login', $credentials);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /** @test */
    public function user_cannot_login_with_missing_credentials()
    {
        $response = $this->postJson('/api/auth/login', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    /** @test */
    public function authenticated_user_can_get_profile()
    {
        $data = $this->createUserWithToken([
            'name' => 'John Doe',
            'email' => 'john@example.com'
        ]);

        $response = $this->getJson('/api/auth/me', $data['headers']);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id', 'name', 'email', 'phone', 'avatar',
                    'email_verified_at', 'created_at', 'updated_at'
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Profil user berhasil diambil',
                'data' => [
                    'name' => 'John Doe',
                    'email' => 'john@example.com'
                ]
            ]);
    }

    /** @test */
    public function unauthenticated_user_cannot_get_profile()
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401);
    }

    /** @test */
    public function authenticated_user_can_logout()
    {
        $data = $this->createUserWithToken();

        $response = $this->postJson('/api/auth/logout', [], $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logout berhasil'
            ]);
    }

    /** @test */
    public function unauthenticated_user_cannot_logout()
    {
        $response = $this->postJson('/api/auth/logout');

        $response->assertStatus(401);
    }

    /** @test */
    public function authenticated_user_can_refresh_token()
    {
        $data = $this->createUserWithToken();
        $originalToken = $data['token'];

        $response = $this->postJson('/api/auth/refresh', [], $data['headers']);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'token_type',
                    'expires_in'
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Token berhasil diperbarui',
                'data' => [
                    'token_type' => 'bearer'
                ]
            ]);

        $responseData = $response->json();
        $newToken = $responseData['data']['token'];
        
        // New token should be different from original
        $this->assertNotEquals($originalToken, $newToken);
        $this->assertNotNull($newToken);
    }

    /** @test */
    public function unauthenticated_user_cannot_refresh_token()
    {
        $response = $this->postJson('/api/auth/refresh');

        $response->assertStatus(401);
    }

    /** @test */
    public function user_cannot_access_protected_routes_with_invalid_token()
    {
        $headers = [
            'Authorization' => 'Bearer invalid-token',
            'Accept' => 'application/json'
        ];

        $response = $this->getJson('/api/auth/me', $headers);

        $response->assertStatus(401);
    }

    /** @test */
    public function jwt_token_contains_correct_user_data()
    {
        $user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com'
        ]);

        $token = JWTAuth::fromUser($user);
        $payload = JWTAuth::setToken($token)->getPayload();

        $this->assertEquals($user->id, $payload->get('sub'));
        $this->assertNotNull($payload->get('iat'));
        $this->assertNotNull($payload->get('exp'));
    }

    /** @test */
    public function registration_returns_working_jwt_token()
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ];

        $response = $this->postJson('/api/auth/register', $userData);
        $responseData = $response->json();
        $token = $responseData['data']['token'];

        // Test that the token works for authenticated routes
        $headers = $this->getAuthHeaders($token);
        $profileResponse = $this->getJson('/api/auth/me', $headers);

        $profileResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'John Doe',
                    'email' => 'john@example.com'
                ]
            ]);
    }

    /** @test */
    public function login_returns_working_jwt_token()
    {
        $user = User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('password123')
        ]);

        $credentials = [
            'email' => 'john@example.com',
            'password' => 'password123'
        ];

        $response = $this->postJson('/api/auth/login', $credentials);
        $responseData = $response->json();
        $token = $responseData['data']['token'];

        // Test that the token works for authenticated routes
        $headers = $this->getAuthHeaders($token);
        $profileResponse = $this->getJson('/api/auth/me', $headers);

        $profileResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'email' => 'john@example.com'
                ]
            ]);
    }
}