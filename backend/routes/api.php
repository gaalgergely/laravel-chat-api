<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware('signed');
    Route::post('/email/resend', [VerificationController::class, 'resend']);
});
