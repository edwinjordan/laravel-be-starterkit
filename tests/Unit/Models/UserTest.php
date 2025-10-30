<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class UserTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_has_fillable_attributes()
    {
        $fillable = ['name', 'email', 'password', 'phone', 'avatar'];
        $user = new User();

        $this->assertEquals($fillable, $user->getFillable());
    }

    /** @test */
    public function it_has_hidden_attributes()
    {
        $hidden = ['password', 'remember_token'];
        $user = new User();

        $this->assertEquals($hidden, $user->getHidden());
    }

    /** @test */
    public function it_casts_attributes_correctly()
    {
        $user = User::factory()->create([
            'email_verified_at' => '2023-01-01 12:00:00',
            'password' => 'plaintext'
        ]);

        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $user->email_verified_at);
        $this->assertTrue(Hash::check('plaintext', $user->password));
    }

    /** @test */
    public function it_automatically_hashes_password()
    {
        $user = User::factory()->create([
            'password' => 'plaintext-password'
        ]);

        $this->assertNotEquals('plaintext-password', $user->password);
        $this->assertTrue(Hash::check('plaintext-password', $user->password));
    }

    /** @test */
    public function it_implements_jwt_subject_interface()
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(\Tymon\JWTAuth\Contracts\JWTSubject::class, $user);
    }

    /** @test */
    public function it_returns_correct_jwt_identifier()
    {
        $user = User::factory()->create();

        $this->assertEquals($user->getKey(), $user->getJWTIdentifier());
        $this->assertEquals($user->id, $user->getJWTIdentifier());
    }

    /** @test */
    public function it_returns_empty_jwt_custom_claims()
    {
        $user = User::factory()->create();

        $this->assertEquals([], $user->getJWTCustomClaims());
    }

    /** @test */
    public function it_can_create_user_with_all_attributes()
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'phone' => '08123456789',
            'avatar' => 'avatars/john.jpg'
        ];

        $user = User::create($userData);

        $this->assertEquals('John Doe', $user->name);
        $this->assertEquals('john@example.com', $user->email);
        $this->assertEquals('08123456789', $user->phone);
        $this->assertEquals('avatars/john.jpg', $user->avatar);
        $this->assertTrue(Hash::check('password123', $user->password));

        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '08123456789',
            'avatar' => 'avatars/john.jpg'
        ]);
    }

    /** @test */
    public function it_can_create_user_with_minimal_attributes()
    {
        $userData = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password123'
        ];

        $user = User::create($userData);

        $this->assertEquals('Jane Doe', $user->name);
        $this->assertEquals('jane@example.com', $user->email);
        $this->assertNull($user->phone);
        $this->assertNull($user->avatar);
    }

    /** @test */
    public function it_can_update_user_attributes()
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'phone' => '08111111111'
        ]);

        $user->update([
            'name' => 'Updated Name',
            'phone' => '08999999999'
        ]);

        $this->assertEquals('Updated Name', $user->name);
        $this->assertEquals('08999999999', $user->phone);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'phone' => '08999999999'
        ]);
    }

    /** @test */
    public function it_can_update_password()
    {
        $user = User::factory()->create();
        $originalPassword = $user->password;

        $user->update(['password' => 'newpassword123']);

        $this->assertNotEquals($originalPassword, $user->password);
        $this->assertTrue(Hash::check('newpassword123', $user->password));
    }

    /** @test */
    public function user_factory_creates_valid_user()
    {
        $user = User::factory()->create();

        $this->assertNotNull($user->name);
        $this->assertNotNull($user->email);
        $this->assertNotNull($user->password);
        $this->assertStringContains('@', $user->email);
        
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => $user->email
        ]);
    }

    /** @test */
    public function user_factory_can_override_attributes()
    {
        $user = User::factory()->create([
            'name' => 'Custom Name',
            'email' => 'custom@example.com'
        ]);

        $this->assertEquals('Custom Name', $user->name);
        $this->assertEquals('custom@example.com', $user->email);
    }

    /** @test */
    public function it_can_be_soft_deleted_if_configured()
    {
        // This test assumes soft deletes are not configured by default
        // If you add SoftDeletes trait to User model, update this test
        $user = User::factory()->create();
        $userId = $user->id;

        $user->delete();

        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }
}