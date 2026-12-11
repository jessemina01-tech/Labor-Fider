<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Customer;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\WorkerDirectoryController;
use App\Http\Controllers\Worker;
use App\Models\Skill;
use App\Models\WorkerProfile;
use Illuminate\Support\Facades\Route;

/*
| Request flow:  Route -> Middleware (auth, active, role) -> Controller -> Model -> DB -> View
| No business logic lives in this file.
*/

// ---- Public -----------------------------------------------------------------
Route::get('/', fn () => view('landing', [
    'skills' => Skill::orderBy('skill_name')->limit(12)->get(),
    'workerCount' => WorkerProfile::count(),
]))->name('home');

// English / Tagalog switch (everyone, also visitors who are not signed in)
Route::get('/lang/{locale}', LanguageController::class)->whereIn('locale', ['en', 'tl'])->name('lang.switch');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---- Any signed-in, active user -----------------------------------------------
Route::middleware(['auth', 'active'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile pictures + "My account" (every role)
    Route::get('/photos/{user}', [PhotoController::class, 'show'])->name('photos.show');
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::post('/account/photo', [AccountController::class, 'storePhoto'])->middleware('throttle:10,1')->name('account.photo.store');
    Route::delete('/account/photo', [AccountController::class, 'destroyPhoto'])->name('account.photo.destroy');

    // Customer + Admin: browse the directory
    Route::middleware('role:customer,admin')->group(function () {
        Route::get('/workers', [WorkerDirectoryController::class, 'index'])->name('workers.index');
        Route::get('/workers/{worker}', [WorkerDirectoryController::class, 'show'])->name('workers.show');
    });

    // ---- Customer ---------------------------------------------------------------
    Route::middleware('role:customer')->prefix('customer')->name('customer.')->group(function () {
        Route::get('/profile', [Customer\ProfileController::class, 'show'])->name('profile.show');
        Route::get('/requests', [Customer\JobRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/create', [Customer\JobRequestController::class, 'create'])->name('requests.create');
        Route::post('/requests', [Customer\JobRequestController::class, 'store'])->name('requests.store');
        Route::get('/requests/{jobRequest}', [Customer\JobRequestController::class, 'show'])->name('requests.show');
        Route::patch('/requests/{jobRequest}/cancel', [Customer\JobRequestController::class, 'cancel'])->name('requests.cancel');

        Route::get('/requests/{jobRequest}/review', [Customer\ReviewController::class, 'create'])->name('reviews.create');
        Route::post('/requests/{jobRequest}/review', [Customer\ReviewController::class, 'store'])->name('reviews.store');
    });

    // ---- Worker -----------------------------------------------------------------
    Route::middleware('role:worker')->prefix('worker')->name('worker.')->group(function () {
        Route::get('/profile', [Worker\ProfileController::class, 'show'])->name('profile.show');
        Route::get('/profile/edit', [Worker\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [Worker\ProfileController::class, 'update'])->name('profile.update');
        Route::get('/requests', [Worker\JobRequestController::class, 'index'])->name('requests.index');
        Route::patch('/requests/{jobRequest}', [Worker\JobRequestController::class, 'update'])->name('requests.update');
        Route::get('/reviews', [Worker\ReviewController::class, 'index'])->name('reviews.index');
    });

    // ---- Administrator ------------------------------------------------------------
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', Admin\UserController::class)->only(['index', 'edit', 'update', 'destroy']);
        Route::patch('/users/{user}/toggle', [Admin\UserController::class, 'toggle'])->name('users.toggle');

        Route::resource('workers', Admin\WorkerController::class)->only(['index', 'edit', 'update', 'destroy']);
        Route::resource('skills', Admin\SkillController::class)->except(['show']);

        Route::get('/requests', [Admin\JobRequestController::class, 'index'])->name('requests.index');
        Route::patch('/requests/{jobRequest}', [Admin\JobRequestController::class, 'update'])->name('requests.update');
        Route::delete('/requests/{jobRequest}', [Admin\JobRequestController::class, 'destroy'])->name('requests.destroy');

        Route::get('/reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::delete('/reviews/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');
    });
});
