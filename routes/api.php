<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

/*
| REST API  (all URLs start with /api)
|
|  1. POST /api/login with email + password returns a Bearer token (Laravel Sanctum).
|  2. Every other call sends   Authorization: Bearer <token>
|  3. Route -> auth:sanctum -> api.context (DB user for Row-Level Security) -> api.can (token ability)
|     -> role -> Controller -> Model -> PostgreSQL -> JSON resource
*/

// Public: get a token (rate limited)
Route::post('/login', [Api\AuthController::class, 'login'])
    ->middleware(['api.context', 'throttle:10,1'])->name('api.login');

// Protected: a valid, unexpired token is required
Route::middleware(['auth:sanctum', 'api.context', 'throttle:60,1'])->name('api.')->group(function () {
    Route::get('/me', [Api\AuthController::class, 'me'])->name('me');
    Route::post('/logout', [Api\AuthController::class, 'logout'])->name('logout');

    Route::get('/skills', [Api\SkillController::class, 'index'])->middleware('api.can:skills:read')->name('skills');

    Route::get('/workers', [Api\WorkerController::class, 'index'])->middleware(['api.can:workers:read', 'role:customer,admin'])->name('workers.index');
    Route::get('/workers/{id}', [Api\WorkerController::class, 'show'])->whereNumber('id')->middleware(['api.can:workers:read', 'role:customer,admin'])->name('workers.show');

    Route::get('/requests', [Api\JobRequestController::class, 'index'])->middleware('api.can:requests:read')->name('requests.index');
    Route::post('/requests', [Api\JobRequestController::class, 'store'])->middleware(['api.can:requests:create', 'role:customer'])->name('requests.store');
    Route::get('/requests/{id}', [Api\JobRequestController::class, 'show'])->whereNumber('id')->middleware('api.can:requests:read')->name('requests.show');
    Route::patch('/requests/{id}', [Api\JobRequestController::class, 'update'])->whereNumber('id')->middleware(['api.can:requests:respond', 'role:worker'])->name('requests.update');
    Route::patch('/requests/{id}/cancel', [Api\JobRequestController::class, 'cancel'])->whereNumber('id')->middleware(['api.can:requests:create', 'role:customer'])->name('requests.cancel');
});
