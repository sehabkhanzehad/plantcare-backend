<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CommunityPostController;
use App\Http\Controllers\Api\ListingController;
use App\Http\Controllers\Api\ListingImageController;
use App\Http\Controllers\Api\PostCommentController;
use App\Http\Controllers\Api\PostImageController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
    });
});

Route::get('/listings', [ListingController::class, 'index']);
Route::get('/listings/{listing}', [ListingController::class, 'show']);

Route::get('/posts', [CommunityPostController::class, 'index']);
Route::get('/posts/{post}', [CommunityPostController::class, 'show']);
Route::get('/posts/{post}/comments', [PostCommentController::class, 'index']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/listing-images', [ListingImageController::class, 'store']);
    Route::post('/listings', [ListingController::class, 'store']);
    Route::patch('/listings/{listing}', [ListingController::class, 'update']);
    Route::delete('/listings/{listing}', [ListingController::class, 'destroy']);
    Route::post('/listings/{listing}/purchase', [ListingController::class, 'purchase']);
    Route::get('/me/listings', [ListingController::class, 'myListings']);
    Route::get('/me/orders', [ListingController::class, 'myOrders']);
    Route::post('/post-images', [PostImageController::class, 'store']);
    Route::post('/posts', [CommunityPostController::class, 'store']);
    Route::patch('/posts/{post}', [CommunityPostController::class, 'update']);
    Route::delete('/posts/{post}', [CommunityPostController::class, 'destroy']);
    Route::post('/posts/{post}/comments', [PostCommentController::class, 'store']);
    Route::post('/posts/{post}/accept-comment', [CommunityPostController::class, 'acceptComment']);
    Route::post('/posts/{post}/report', [CommunityPostController::class, 'report']);
});
