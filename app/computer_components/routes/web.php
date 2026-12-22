<?php

use App\Http\Controllers\BuilderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ManufacturerController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\ProfileController;
use App\Services\Builder\PartPage;
use Illuminate\Support\Facades\Route;

// routes without authentication and without inertia
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/guides', [PageController::class, 'guides'])->name('guides');
Route::get('/support', [PageController::class, 'support'])->name('support');
Route::get('/builder', [BuilderController::class, 'show'])->name('builder');
Route::get('/{kind}', [PartController::class, 'index'])->whereIn('kind', array_keys(PartPage::KINDS))->name('parts');
Route::get('/{kind}/{part}', [PartController::class, 'show'])->whereIn('kind', array_keys(PartPage::KINDS))->where('part', '[0-9]{1,9}(-.*)?')->name('part');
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
