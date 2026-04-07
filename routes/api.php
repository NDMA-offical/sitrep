<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\ApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| These routes are for API access and are protected using Sanctum.
| Make sure you call the /login route first to get the Bearer token.
|
*/

// 🟢 Public route for API login (token-based)
Route::post('login', [RegisterController::class, 'login'])->name('api.login');

// 🔒 Protected routes - require Bearer token
Route::middleware('auth:sanctum')->group(function () {
    // User Info
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // API endpoints
    Route::get('/deaths', [ApiController::class, 'deaths']);
    Route::get('/injuries', [ApiController::class, 'injuries']);
    Route::get('/damages', [ApiController::class, 'damages']);
    Route::get('/flood-activity', [ApiController::class, 'floodActivity']);
    Route::get('/camp-operation', [ApiController::class, 'campOperation']);

    // Optional: logout endpoint to revoke token
    Route::post('/logout', [RegisterController::class, 'logout'])->name('api.logout');
});
