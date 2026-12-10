<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DriverApplicationController;
use App\Http\Controllers\ImpactController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RideController;
use App\Http\Controllers\RideLifecycleController;
use App\Http\Controllers\RideRequestController;
use App\Http\Controllers\RideSearchController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ImpactController::class, 'landing'])->name('home');
Route::get('/impact', [ImpactController::class, 'index'])->name('impact');

Route::middleware(['auth', 'verified', 'not-suspended'])->group(function () {
    Route::get('/dashboard', [ImpactController::class, 'dashboard'])->name('dashboard');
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
    Route::post('/rides/{ride}/requests', [RideRequestController::class, 'store'])->middleware('throttle:10,1')->name('requests.store');
    Route::get('/my/requests', [RideRequestController::class, 'mine'])->name('requests.mine');
    Route::post('/requests/{rideRequest}/accept', [RideRequestController::class, 'accept'])->name('requests.accept');
    Route::post('/requests/{rideRequest}/reject', [RideRequestController::class, 'reject'])->name('requests.reject');
    Route::post('/requests/{rideRequest}/cancel', [RideRequestController::class, 'cancel'])->name('requests.cancel');
    Route::post('/rides/{ride}/start', [RideLifecycleController::class, 'start'])->name('rides.start');
    Route::post('/rides/{ride}/complete', [RideLifecycleController::class, 'complete'])->name('rides.complete');
    Route::post('/rides/{ride}/cancel', [RideLifecycleController::class, 'cancel'])->name('rides.cancel');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [ImpactController::class, 'admin'])->name('index');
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
