<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DriverApplicationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RideController;
use App\Http\Controllers\RideSearchController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified', 'not-suspended'])->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::get('/rides/search', RideSearchController::class)->name('rides.search');

    Route::get('/driver/apply', [DriverApplicationController::class, 'create'])->name('driver.apply');
    Route::post('/driver/apply', [DriverApplicationController::class, 'store']);
    Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
    Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
    Route::get('/documents/{type}/{id}', [DocumentController::class, 'show'])->whereIn('type', ['sim', 'ktm', 'stnk'])->whereNumber('id')->name('documents.show');

    Route::middleware('driver')->group(function () {
        Route::get('/rides/create', [RideController::class, 'create'])->name('rides.create');
        Route::post('/rides', [RideController::class, 'store'])->name('rides.store');
        Route::get('/my/rides', [RideController::class, 'mine'])->name('rides.mine');
    });
    Route::get('/rides/{ride}', [RideController::class, 'show'])->whereNumber('ride')->name('rides.show');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::view('/', 'dashboard')->name('index');
        Route::get('/drivers', [Admin\DriverReviewController::class, 'index'])->name('drivers.index');
        Route::post('/drivers/{profile}/decide', [Admin\DriverReviewController::class, 'decide'])->name('drivers.decide');
        Route::get('/vehicles', [Admin\VehicleReviewController::class, 'index'])->name('vehicles.index');
        Route::post('/vehicles/{vehicle}/decide', [Admin\VehicleReviewController::class, 'decide'])->name('vehicles.decide');
    });
});

Route::middleware(['auth', 'not-suspended'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
