<?php

use App\Http\Controllers\BuilderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ManufacturerController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// routes without authentication and without inertia
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/guides', [PageController::class, 'guides'])->name('guides');
Route::get('/support', [PageController::class, 'support'])->name('support');
Route::get('/builder', [BuilderController::class, 'show'])->name('builder');
// routes with inertia

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware('can:admin')->prefix('admin')->group(function () {
        Route::get('/manufacturers', [ManufacturerController::class, 'index'])->name('manufacturers.index');
    });
});

require __DIR__.'/auth.php';
