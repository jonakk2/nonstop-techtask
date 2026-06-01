<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactProfileController;
use Illuminate\Support\Facades\Route;

// Guest auth endpoints (session cookie issued on success).
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Authenticated endpoints (Sanctum SPA cookie).
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('contacts', ContactController::class);
    Route::post('contacts/{contact}/extract', [ContactProfileController::class, 'store']);
});
