<?php

declare(strict_types=1);

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\FriendRequestController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Public routes with rate limiting
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:forgot-password');
    Route::post('/reset-password', [PasswordResetController::class, 'reset']);

    // Email verification (public, protected by signed URL)
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');

    // Authenticated routes (rate limited)
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::get('/user', [AuthController::class, 'me']);
        Route::get('/user/export', [AccountController::class, 'export']);
        Route::delete('/user', [AccountController::class, 'destroy']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/email/resend', [VerificationController::class, 'resend'])
            ->name('verification.send');

        // Verified user routes
        Route::middleware('verified')->group(function (): void {
            Route::get('/users', [UserController::class, 'index']);

            // Friend requests
            Route::post('/friend-requests', [FriendRequestController::class, 'store']);
            Route::get('/friend-requests', [FriendRequestController::class, 'index']);
            Route::put('/friend-requests/{friendRequest}/accept', [FriendRequestController::class, 'accept']);
            Route::put('/friend-requests/{friendRequest}/decline', [FriendRequestController::class, 'decline']);

            // Friends
            Route::get('/friends', [FriendController::class, 'index']);
            Route::delete('/friends/{user}', [FriendController::class, 'destroy']);

            // Messages
            Route::get('/messages/{user}', [MessageController::class, 'index']);
            Route::post('/messages/{user}', [MessageController::class, 'store']);
        });
    });
});
