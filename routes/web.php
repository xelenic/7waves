<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DrawController;
use App\Http\Controllers\Admin\DrawKioskController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\LeadExportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SpinController as AdminSpinController;
use App\Http\Controllers\Admin\SpinHandoverController;
use App\Http\Controllers\Admin\WinnerController;
use App\Http\Controllers\Admin\WinnerReplacementController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\EntryPhotoController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SpinController;
use App\Http\Middleware\EnsureKioskDevice;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureKioskDevice::class)->group(function () {
    Route::get('/', [KioskController::class, 'show'])->name('kiosk');
    Route::get('/wheel', [SpinController::class, 'show'])->name('wheel');

    Route::middleware('throttle:60,1')->group(function () {
        Route::post('/entries', [EntryController::class, 'store'])->name('entries.store');
        Route::post('/entries/{entry:token}/photo', [EntryPhotoController::class, 'store'])->name('entries.photo.store');
        Route::post('/spins', [SpinController::class, 'store'])->name('spins.store');
    });
});

Route::get('/photos/{entry:token}', [PhotoController::class, 'show'])->name('photos.show');
Route::get('/photos/{entry:token}/image', [PhotoController::class, 'image'])->name('photos.image');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
        Route::get('/leads.csv', LeadExportController::class)->name('leads.export');
        Route::delete('/leads/{entry}', [LeadController::class, 'destroy'])->name('leads.destroy');
        Route::get('/draw', [DrawController::class, 'show'])->name('draw.show');
        Route::post('/draw', [DrawController::class, 'store'])->name('draw.store');
        Route::put('/draw', [DrawController::class, 'update'])->name('draw.update');
        Route::get('/draw/kiosk', DrawKioskController::class)->name('draw.kiosk');
        Route::get('/winners', [WinnerController::class, 'index'])->name('winners.index');
        Route::patch('/winners/{winner}', [WinnerController::class, 'update'])->name('winners.update');
        Route::post('/winners/{winner}/replacement', [WinnerReplacementController::class, 'store'])->name('winners.replacement.store');
        Route::get('/spins', [AdminSpinController::class, 'index'])->name('spins.index');
        Route::get('/spins/{spin}/edit', [AdminSpinController::class, 'edit'])->name('spins.edit');
        Route::put('/spins/{spin}', [AdminSpinController::class, 'update'])->name('spins.update');
        Route::delete('/spins/{spin}', [AdminSpinController::class, 'destroy'])->name('spins.destroy');
        Route::patch('/spins/{spin}/handover', [SpinHandoverController::class, 'update'])->name('spins.handover.update');
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
