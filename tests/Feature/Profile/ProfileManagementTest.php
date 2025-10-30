<?php

namespace Tests\Feature\Profile;

use Tests\TestCase;
use Tests\Traits\AuthenticatesUsers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase, AuthenticatesUsers;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /** @test */
    public function authenticated_user_can_get_profile()
    {
        $data = $this->createUserWithToken([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '08123456789'
        ]);

        $response = $this->getJson('/api/profile', $data['headers']);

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
                'message' => 'Profil berhasil diambil',
                'data' => [
                    'name' => 'John Doe',
                    'email' => 'john@example.com',
                    'phone' => '08123456789'
                ]
            ]);
    }

    /** @test */
    public function unauthenticated_user_cannot_get_profile()
    {
        $response = $this->getJson('/api/profile');

        $response->assertStatus(401);
    }

    /** @test */
    public function authenticated_user_can_update_profile()
    {
        $data = $this->createUserWithToken([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '08123456789'
        ]);

        $updateData = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '08987654321'
        ];

        $response = $this->putJson('/api/profile', $updateData, $data['headers']);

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
                'message' => 'Profil berhasil diperbarui',
                'data' => [
                    'name' => 'Jane Doe',
                    'email' => 'jane@example.com',
                    'phone' => '08987654321'
                ]
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $data['user']->id,
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '08987654321'
        ]);
    }

    /** @test */
    public function authenticated_user_can_update_partial_profile()
    {
        $data = $this->createUserWithToken([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '08123456789'
        ]);

        $updateData = [
            'name' => 'Johnny Doe'
        ];

        $response = $this->putJson('/api/profile', $updateData, $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Johnny Doe',
                    'email' => 'john@example.com', // should remain unchanged
                    'phone' => '08123456789' // should remain unchanged
                ]
            ]);
    }

    /** @test */
    public function authenticated_user_can_update_password()
    {
        $data = $this->createUserWithToken();

        $updateData = [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123'
        ];

        $response = $this->putJson('/api/profile', $updateData, $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Profil berhasil diperbarui'
            ]);

        // Verify password was updated
        $user = User::find($data['user']->id);
        $this->assertTrue(Hash::check('newpassword123', $user->password));
    }

    /** @test */
    public function user_cannot_update_profile_with_invalid_data()
    {
        $data = $this->createUserWithToken();

        $invalidData = [
            'name' => '', // empty name
            'email' => 'invalid-email', // invalid email format
            'phone' => 'invalid-phone'
        ];

        $response = $this->putJson('/api/profile', $invalidData, $data['headers']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email']);
    }

    /** @test */
    public function user_cannot_update_email_to_existing_email()
    {
        // Create another user with existing email
        User::factory()->create(['email' => 'existing@example.com']);

        $data = $this->createUserWithToken();

        $updateData = [
            'email' => 'existing@example.com'
        ];

        $response = $this->putJson('/api/profile', $updateData, $data['headers']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /** @test */
    public function user_cannot_update_phone_to_existing_phone()
    {
        // Create another user with existing phone
        User::factory()->create(['phone' => '08999999999']);

        $data = $this->createUserWithToken();

        $updateData = [
            'phone' => '08999999999'
        ];

        $response = $this->putJson('/api/profile', $updateData, $data['headers']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    /** @test */
    public function user_can_update_to_same_email_and_phone()
    {
        $data = $this->createUserWithToken([
            'email' => 'john@example.com',
            'phone' => '08123456789'
        ]);

        $updateData = [
            'name' => 'Updated Name',
            'email' => 'john@example.com', // same email
            'phone' => '08123456789' // same phone
        ];

        $response = $this->putJson('/api/profile', $updateData, $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Updated Name',
                    'email' => 'john@example.com',
                    'phone' => '08123456789'
                ]
            ]);
    }

    /** @test */
    public function authenticated_user_can_upload_avatar()
    {
        $data = $this->createUserWithToken();
        $file = UploadedFile::fake()->image('avatar.jpg', 200, 200);

        $response = $this->postJson('/api/profile/avatar', [
            'avatar' => $file
        ], $data['headers']);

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
                'message' => 'Avatar berhasil diupload'
            ]);

        $responseData = $response->json();
        $avatarUrl = $responseData['data']['avatar'];
        
        $this->assertNotNull($avatarUrl);
        $this->assertStringContains('storage', $avatarUrl);

        // Verify file was stored
        $user = User::find($data['user']->id);
        $this->assertNotNull($user->avatar);
        Storage::disk('public')->assertExists($user->avatar);
    }

    /** @test */
    public function user_cannot_upload_invalid_avatar_file()
    {
        $data = $this->createUserWithToken();
        $file = UploadedFile::fake()->create('document.txt', 100); // Not an image

        $response = $this->postJson('/api/profile/avatar', [
            'avatar' => $file
        ], $data['headers']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['avatar']);
    }

    /** @test */
    public function user_cannot_upload_oversized_avatar()
    {
        $data = $this->createUserWithToken();
        $file = UploadedFile::fake()->image('avatar.jpg', 1000, 1000)->size(3000); // 3MB

        $response = $this->postJson('/api/profile/avatar', [
            'avatar' => $file
        ], $data['headers']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['avatar']);
    }

    /** @test */
    public function uploading_new_avatar_removes_old_avatar()
    {
        $data = $this->createUserWithToken();
        
        // Upload first avatar
        $firstFile = UploadedFile::fake()->image('avatar1.jpg');
        $this->postJson('/api/profile/avatar', ['avatar' => $firstFile], $data['headers']);
        
        $user = User::find($data['user']->id);
        $firstAvatarPath = $user->avatar;
        
        // Upload second avatar
        $secondFile = UploadedFile::fake()->image('avatar2.jpg');
        $response = $this->postJson('/api/profile/avatar', ['avatar' => $secondFile], $data['headers']);

        $response->assertStatus(200);
        
        // First avatar should be deleted
        Storage::disk('public')->assertMissing($firstAvatarPath);
        
        // New avatar should exist
        $updatedUser = User::find($data['user']->id);
        Storage::disk('public')->assertExists($updatedUser->avatar);
        $this->assertNotEquals($firstAvatarPath, $updatedUser->avatar);
    }

    /** @test */
    public function authenticated_user_can_remove_avatar()
    {
        $data = $this->createUserWithToken();
        
        // First upload an avatar
        $file = UploadedFile::fake()->image('avatar.jpg');
        $this->postJson('/api/profile/avatar', ['avatar' => $file], $data['headers']);
        
        $user = User::find($data['user']->id);
        $avatarPath = $user->avatar;

        // Then remove it
        $response = $this->deleteJson('/api/profile/avatar', [], $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Avatar berhasil dihapus',
                'data' => [
                    'avatar' => null
                ]
            ]);

        // Verify avatar was removed from storage
        Storage::disk('public')->assertMissing($avatarPath);

        // Verify database was updated
        $this->assertDatabaseHas('users', [
            'id' => $data['user']->id,
            'avatar' => null
        ]);
    }

    /** @test */
    public function removing_avatar_when_none_exists_still_succeeds()
    {
        $data = $this->createUserWithToken(['avatar' => null]);

        $response = $this->deleteJson('/api/profile/avatar', [], $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Avatar berhasil dihapus',
                'data' => [
                    'avatar' => null
                ]
            ]);
    }

    /** @test */
    public function unauthenticated_user_cannot_upload_avatar()
    {
        $file = UploadedFile::fake()->image('avatar.jpg');

        $response = $this->postJson('/api/profile/avatar', [
            'avatar' => $file
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function unauthenticated_user_cannot_remove_avatar()
    {
        $response = $this->deleteJson('/api/profile/avatar');

        $response->assertStatus(401);
    }

    /** @test */
    public function profile_update_with_avatar_in_same_request()
    {
        $data = $this->createUserWithToken([
            'name' => 'John Doe'
        ]);

        $file = UploadedFile::fake()->image('avatar.jpg');
        
        $response = $this->putJson('/api/profile', [
            'name' => 'Jane Doe',
            'avatar' => $file
        ], $data['headers']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Profil berhasil diperbarui',
                'data' => [
                    'name' => 'Jane Doe'
                ]
            ]);

        $responseData = $response->json();
        $this->assertNotNull($responseData['data']['avatar']);
        
        // Verify both name and avatar were updated
        $user = User::find($data['user']->id);
        $this->assertEquals('Jane Doe', $user->name);
        $this->assertNotNull($user->avatar);
        Storage::disk('public')->assertExists($user->avatar);
    }
}