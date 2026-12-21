<?php

use App\Http\Controllers\BuilderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MotherboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// routes without authentication and without inertia
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/builder', [BuilderController::class, 'show'])->name('builder');
// routes with inertia

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::prefix('motherboards')->group(function () {
    Route::get('/', [MotherboardController::class, 'index'])->name('motherboards.index');
    Route::get('/{slug}', [MotherboardController::class, 'show'])->name('motherboards.show');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Manufacturer routes for admin users to manage manufacturers (url: admin/manufacturers)
    Route::middleware('can:admin')->prefix('admin')->group(function () {
        Route::resource('manufacturers', \App\Http\Controllers\ManufacturerController::class);
    });
});

require __DIR__.'/auth.php';
