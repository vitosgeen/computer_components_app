<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BuilderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ManufacturerController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SavedBuildController;
use App\Http\Controllers\SitemapController;
use App\Services\Builder\PartPage;
use App\Services\Builder\PartSections;
use Illuminate\Support\Facades\Route;

// routes without authentication and without inertia
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/guides', [PageController::class, 'guides'])->name('guides');
Route::get('/guides/gpu-power-supply-and-length', [PageController::class, 'gpuChart'])->name('guides.gpu');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/support', [PageController::class, 'support'])->name('support');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/builder', [BuilderController::class, 'show'])->name('builder');
Route::get('/builds', [SavedBuildController::class, 'index'])->name('builds.index');
Route::get('/builds/new', [SavedBuildController::class, 'create'])->name('builds.create');
Route::post('/builds', [SavedBuildController::class, 'store'])->middleware('throttle:20,60')->name('builds.store');
Route::middleware('auth')->group(function () {
    Route::get('/builds/mine', [SavedBuildController::class, 'mine'])->name('builds.mine');
    Route::get('/builds/{build}/edit', [SavedBuildController::class, 'edit'])->where('build', '[0-9]{1,9}')->name('builds.edit');
    Route::get('/builds/{build}/parts', [SavedBuildController::class, 'parts'])->where('build', '[0-9]{1,9}')->name('builds.parts');
    Route::patch('/builds/{build}', [SavedBuildController::class, 'update'])->where('build', '[0-9]{1,9}')->middleware('throttle:60,60,change')->name('builds.update');
    Route::delete('/builds/{build}', [SavedBuildController::class, 'destroy'])->where('build', '[0-9]{1,9}')->name('builds.destroy');
    Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');
});
Route::get('/builds/{build}/card.png', [SavedBuildController::class, 'card'])->where('build', '[0-9]{1,9}')->middleware('throttle:60,1,card')->name('builds.card');
Route::get('/builds/{build}', [SavedBuildController::class, 'show'])->where('build', '[0-9]{1,9}(-.*)?')->name('builds.show');
Route::get('/{kind}/{part}', [PartController::class, 'show'])->whereIn('kind', array_keys(PartPage::KINDS))->where('part', '[0-9]{1,9}(-.*)?')->name('part');
Route::get('/{kind}/{part}/offers', [OfferController::class, 'ebay'])->whereIn('kind', array_keys(PartPage::KINDS))->where('part', '[0-9]{1,9}')->middleware('throttle:60,1')->name('part.offers');
Route::get('/{kind}/{part}/price', [OfferController::class, 'price'])->whereIn('kind', array_keys(PartPage::KINDS))->where('part', '[0-9]{1,9}')->middleware('throttle:120,1,price')->name('part.price');
Route::get('/{kind}/{section?}', [PartController::class, 'index'])->whereIn('kind', array_keys(PartPage::KINDS))->where('section', PartSections::SLUG)->name('parts');
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/llms.txt', [PageController::class, 'llms']);
Route::get('/robots.txt', [SitemapController::class, 'robots']);
// routes with inertia

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'can:password-account'])
    ->name('dashboard');

Route::middleware(['auth', 'can:password-account'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'can:admin'])->prefix('admin')->group(function () {
    Route::get('/manufacturers', [ManufacturerController::class, 'index'])->name('manufacturers.index');
    Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/backups', [BackupController::class, 'store'])->middleware('throttle:10,60,backups')->name('backups.store');
});

require __DIR__.'/auth.php';
