<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// API v1 routes
Route::prefix('v1')->group(function () {
    
    // ============ PUBLIC AUTH ROUTES ============
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/generate-handle', [AuthController::class, 'generateHandle']);

    // ============ PROTECTED ROUTES ============
    Route::middleware('auth:api')->group(function () {
        // Auth
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/refresh', [AuthController::class, 'refresh']);
        Route::get('/user', [AuthController::class, 'me']);

        // Posts
        Route::post('/posts', [PostController::class, 'store']);
        Route::get('/posts', [PostController::class, 'index']);
        Route::get('/posts/{post}', [PostController::class, 'show']);
        Route::put('/posts/{post}', [PostController::class, 'update']);
        Route::delete('/posts/{post}', [PostController::class, 'destroy']);
        Route::post('/posts/{post}/like', [PostController::class, 'toggleLike']);
        Route::get('/posts/{post}/comments', [PostController::class, 'comments']);
        Route::post('/posts/{post}/comments', [PostController::class, 'storeComment']);

        // Comments
        Route::post('/comments/{comment}/like', [CommentController::class, 'toggleLike']);
        Route::put('/comments/{comment}', [CommentController::class, 'update']);
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

        // Users
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::put('/user/profile', [UserController::class, 'update']);
        Route::get('/users/{user}/posts', [UserController::class, 'posts']);
        Route::post('/users/{user}/follow', [UserController::class, 'toggleFollow']);
        Route::get('/users/{user}/followers', [UserController::class, 'followers']);
        Route::get('/users/{user}/following', [UserController::class, 'following']);
    });
});
