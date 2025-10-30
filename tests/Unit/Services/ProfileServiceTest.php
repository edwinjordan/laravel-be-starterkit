<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use Tests\Traits\AuthenticatesUsers;
use App\Services\ProfileService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class ProfileServiceTest extends TestCase
{
    use RefreshDatabase, AuthenticatesUsers;

    protected ProfileService $profileService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->profileService = new ProfileService();
        Storage::fake('public');
    }

    /** @test */
    public function it_can_update_user_profile()
    {
        $user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '08123456789'
        ]);

        $updateData = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '08987654321'
        ];

        $updatedUser = $this->profileService->updateProfile($user, $updateData);

        $this->assertEquals('Jane Doe', $updatedUser->name);
        $this->assertEquals('jane@example.com', $updatedUser->email);
        $this->assertEquals('08987654321', $updatedUser->phone);
        
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '08987654321'
        ]);
    }

    /** @test */
    public function it_can_update_user_password()
    {
        $user = User::factory()->create();
        $newPassword = 'newpassword123';

        $updateData = [
            'password' => $newPassword
        ];

        $updatedUser = $this->profileService->updateProfile($user, $updateData);

        $this->assertTrue(Hash::check($newPassword, $updatedUser->password));
    }

    /** @test */
    public function it_can_update_partial_profile_data()
    {
        $user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '08123456789'
        ]);

        $updateData = [
            'name' => 'Jane Doe'
        ];

        $updatedUser = $this->profileService->updateProfile($user, $updateData);

        $this->assertEquals('Jane Doe', $updatedUser->name);
        $this->assertEquals('john@example.com', $updatedUser->email); // unchanged
        $this->assertEquals('08123456789', $updatedUser->phone); // unchanged
    }

    /** @test */
    public function it_can_update_user_avatar()
    {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('avatar.jpg', 200, 200);

        $updatedUser = $this->profileService->updateAvatar($user, $file);

        $this->assertNotNull($updatedUser->avatar);
        $this->assertStringContains('avatars', $updatedUser->avatar);
        
        Storage::disk('public')->assertExists($updatedUser->avatar);
        
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'avatar' => $updatedUser->avatar
        ]);
    }

    /** @test */
    public function it_can_replace_existing_avatar()
    {
        $user = User::factory()->create();
        
        // Upload first avatar
        $firstFile = UploadedFile::fake()->image('avatar1.jpg', 200, 200);
        $userWithFirstAvatar = $this->profileService->updateAvatar($user, $firstFile);
        $firstAvatarPath = $userWithFirstAvatar->avatar;
        
        // Upload second avatar
        $secondFile = UploadedFile::fake()->image('avatar2.jpg', 200, 200);
        $userWithSecondAvatar = $this->profileService->updateAvatar($userWithFirstAvatar, $secondFile);

        // First avatar should be deleted
        Storage::disk('public')->assertMissing($firstAvatarPath);
        
        // Second avatar should exist
        Storage::disk('public')->assertExists($userWithSecondAvatar->avatar);
        
        $this->assertNotEquals($firstAvatarPath, $userWithSecondAvatar->avatar);
    }

    /** @test */
    public function it_can_remove_user_avatar()
    {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('avatar.jpg', 200, 200);
        
        // First upload avatar
        $userWithAvatar = $this->profileService->updateAvatar($user, $file);
        $avatarPath = $userWithAvatar->avatar;
        
        // Then remove it
        $userWithoutAvatar = $this->profileService->removeAvatar($userWithAvatar);

        $this->assertNull($userWithoutAvatar->avatar);
        Storage::disk('public')->assertMissing($avatarPath);
        
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'avatar' => null
        ]);
    }

    /** @test */
    public function it_can_get_avatar_url()
    {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('avatar.jpg', 200, 200);
        
        $userWithAvatar = $this->profileService->updateAvatar($user, $file);
        $avatarUrl = $this->profileService->getAvatarUrl($userWithAvatar);

        $this->assertNotNull($avatarUrl);
        $this->assertStringContains('storage', $avatarUrl);
        $this->assertStringContains('avatars', $avatarUrl);
    }

    /** @test */
    public function it_returns_null_for_user_without_avatar()
    {
        $user = User::factory()->create(['avatar' => null]);
        
        $avatarUrl = $this->profileService->getAvatarUrl($user);

        $this->assertNull($avatarUrl);
    }
}