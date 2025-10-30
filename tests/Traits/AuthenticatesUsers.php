<?php

namespace Tests\Traits;

use App\Models\User;
use Tymon\JWTAuth\Facades\JWTAuth;

trait AuthenticatesUsers
{
    /**
     * Create and authenticate a user
     */
    protected function authenticateUser($attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $this->actingAs($user, 'api');
        return $user;
    }

    /**
     * Create a user and get JWT token
     */
    protected function createUserWithToken($attributes = []): array
    {
        $user = User::factory()->create($attributes);
        $token = JWTAuth::fromUser($user);
        
        return [
            'user' => $user,
            'token' => $token,
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ]
        ];
    }

    /**
     * Get auth headers for API requests
     */
    protected function getAuthHeaders($token): array
    {
        return [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * Create multiple users
     */
    protected function createUsers($count = 3): \Illuminate\Database\Eloquent\Collection
    {
        return User::factory()->count($count)->create();
    }
}