<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Authentication routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    
    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

// Profile routes
Route::prefix('profile')->middleware('auth:api')->group(function () {
    Route::get('/', [ProfileController::class, 'show']);
    Route::put('/', [ProfileController::class, 'update']);
    Route::post('avatar', [ProfileController::class, 'uploadAvatar']);
    Route::delete('avatar', [ProfileController::class, 'removeAvatar']);
});

// Menu routes
Route::prefix('menus')->middleware('auth:api')->group(function () {
    Route::get('/', [MenuController::class, 'index']);
    Route::post('/', [MenuController::class, 'store']);
    Route::get('{menu}', [MenuController::class, 'show']);
    Route::put('{menu}', [MenuController::class, 'update']);
    Route::delete('{menu}', [MenuController::class, 'destroy']);
    Route::patch('{menu}/toggle-status', [MenuController::class, 'toggleStatus']);
    Route::put('reorder', [MenuController::class, 'reorder']);
});