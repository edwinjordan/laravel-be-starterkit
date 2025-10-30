<?php

namespace Tests\Unit\Repositories;

use Tests\TestCase;
use Tests\Traits\AuthenticatesUsers;
use App\Repositories\UserRepository;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UserRepositoryTest extends TestCase
{
    use RefreshDatabase, AuthenticatesUsers;

    protected UserRepository $userRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userRepository = new UserRepository(new User());
    }

    /** @test */
    public function it_can_find_user_by_email()
    {
        $user = User::factory()->create(['email' => 'test@example.com']);

        $foundUser = $this->userRepository->findByEmail('test@example.com');

        $this->assertNotNull($foundUser);
        $this->assertEquals($user->id, $foundUser->id);
        $this->assertEquals('test@example.com', $foundUser->email);
    }

    /** @test */
    public function it_returns_null_for_non_existent_email()
    {
        $foundUser = $this->userRepository->findByEmail('nonexistent@example.com');

        $this->assertNull($foundUser);
    }

    /** @test */
    public function it_can_find_user_by_phone()
    {
        $user = User::factory()->create(['phone' => '08123456789']);

        $foundUser = $this->userRepository->findByPhone('08123456789');

        $this->assertNotNull($foundUser);
        $this->assertEquals($user->id, $foundUser->id);
        $this->assertEquals('08123456789', $foundUser->phone);
    }

    /** @test */
    public function it_returns_null_for_non_existent_phone()
    {
        $foundUser = $this->userRepository->findByPhone('08999999999');

        $this->assertNull($foundUser);
    }

    /** @test */
    public function it_can_check_if_email_exists()
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $exists = $this->userRepository->emailExists('existing@example.com');
        $notExists = $this->userRepository->emailExists('nonexistent@example.com');

        $this->assertTrue($exists);
        $this->assertFalse($notExists);
    }

    /** @test */
    public function it_can_check_email_exists_excluding_user()
    {
        $user1 = User::factory()->create(['email' => 'test1@example.com']);
        $user2 = User::factory()->create(['email' => 'test2@example.com']);

        // Should return true because email exists for another user
        $exists = $this->userRepository->emailExists('test2@example.com', $user1->id);
        
        // Should return false because we're excluding the user with this email
        $notExists = $this->userRepository->emailExists('test2@example.com', $user2->id);

        $this->assertTrue($exists);
        $this->assertFalse($notExists);
    }

    /** @test */
    public function it_can_check_if_phone_exists()
    {
        User::factory()->create(['phone' => '08123456789']);

        $exists = $this->userRepository->phoneExists('08123456789');
        $notExists = $this->userRepository->phoneExists('08999999999');

        $this->assertTrue($exists);
        $this->assertFalse($notExists);
    }

    /** @test */
    public function it_can_check_phone_exists_excluding_user()
    {
        $user1 = User::factory()->create(['phone' => '08123456789']);
        $user2 = User::factory()->create(['phone' => '08987654321']);

        $exists = $this->userRepository->phoneExists('08987654321', $user1->id);
        $notExists = $this->userRepository->phoneExists('08987654321', $user2->id);

        $this->assertTrue($exists);
        $this->assertFalse($notExists);
    }

    /** @test */
    public function it_can_get_users_with_avatars()
    {
        User::factory()->create(['avatar' => 'avatars/user1.jpg']);
        User::factory()->create(['avatar' => 'avatars/user2.jpg']);
        User::factory()->create(['avatar' => null]); // User without avatar

        $usersWithAvatars = $this->userRepository->getUsersWithAvatars();

        $this->assertCount(2, $usersWithAvatars);
        $usersWithAvatars->each(function ($user) {
            $this->assertNotNull($user->avatar);
        });
    }

    /** @test */
    public function it_can_search_users_by_name_or_email()
    {
        User::factory()->create(['name' => 'John Doe', 'email' => 'john@example.com']);
        User::factory()->create(['name' => 'Jane Smith', 'email' => 'jane@example.com']);
        User::factory()->create(['name' => 'Bob Johnson', 'email' => 'bob@test.com']);

        // Search by name
        $nameResults = $this->userRepository->search('John');
        $this->assertCount(2, $nameResults); // John Doe and Bob Johnson

        // Search by email
        $emailResults = $this->userRepository->search('example.com');
        $this->assertCount(2, $emailResults); // john@example.com and jane@example.com

        // Search with no matches  
        $noResults = $this->userRepository->search('xyz');
        $this->assertCount(0, $noResults);
    }

    /** @test */
    public function it_can_get_recent_users()
    {
        // Create users with different creation dates
        $oldUser = User::factory()->create(['created_at' => now()->subDays(10)]);
        $recentUser1 = User::factory()->create(['created_at' => now()->subDays(3)]);
        $recentUser2 = User::factory()->create(['created_at' => now()->subDays(1)]);

        $recentUsers = $this->userRepository->getRecentUsers(7);

        $this->assertCount(2, $recentUsers);
        $this->assertTrue($recentUsers->contains($recentUser1));
        $this->assertTrue($recentUsers->contains($recentUser2));
        $this->assertFalse($recentUsers->contains($oldUser));

        // Check if ordered by creation date (newest first)
        $this->assertEquals($recentUser2->id, $recentUsers->first()->id);
    }

    /** @test */
    public function it_can_create_user()
    {
        $userData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'phone' => '08123456789'
        ];

        $user = $this->userRepository->create($userData);

        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals('Test User', $user->name);
        $this->assertEquals('test@example.com', $user->email);
        $this->assertEquals('08123456789', $user->phone);
        
        $this->assertDatabaseHas('users', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '08123456789'
        ]);
    }

    /** @test */
    public function it_can_update_user()
    {
        $user = User::factory()->create(['name' => 'Original Name']);

        $updatedUser = $this->userRepository->update($user, ['name' => 'Updated Name']);

        $this->assertEquals('Updated Name', $updatedUser->name);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name'
        ]);
    }

    /** @test */
    public function it_can_delete_user()
    {
        $user = User::factory()->create();

        $result = $this->userRepository->delete($user);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    /** @test */
    public function it_can_find_user_by_id()
    {
        $user = User::factory()->create();

        $foundUser = $this->userRepository->find($user->id);

        $this->assertNotNull($foundUser);
        $this->assertEquals($user->id, $foundUser->id);
    }

    /** @test */
    public function it_can_paginate_users()
    {
        User::factory()->count(25)->create();

        $paginatedUsers = $this->userRepository->paginate(10);

        $this->assertEquals(10, $paginatedUsers->count());
        $this->assertEquals(25, $paginatedUsers->total());
        $this->assertEquals(3, $paginatedUsers->lastPage());
    }
}