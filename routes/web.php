<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DriverApplicationController;
use App\Http\Controllers\ImpactController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RideController;
use App\Http\Controllers\RideLifecycleController;
use App\Http\Controllers\RideRequestController;
use App\Http\Controllers\RideScheduleController;
use App\Http\Controllers\RideSearchController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\VehicleController;
use App\Support\LiveVersion;
use Illuminate\Support\Facades\Route;

Route::get('/', [ImpactController::class, 'landing'])->name('home');
Route::get('/impact', [ImpactController::class, 'index'])->name('impact');

Route::middleware(['auth', 'verified', 'not-suspended'])->group(function () {
    Route::get('/live', fn () => ['v' => LiveVersion::current()])->name('live');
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
        Route::get('/schedules', [RideScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/schedules', [RideScheduleController::class, 'store'])->name('schedules.store');
        Route::post('/schedules/{schedule}/toggle', [RideScheduleController::class, 'toggle'])->name('schedules.toggle');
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

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/my/trips', [TripController::class, 'index'])->name('trips.mine');
    Route::post('/trips/{trip}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::get('/users/{user}/report', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/users/{user}/reports', [ReportController::class, 'store'])->middleware('throttle:10,1')->name('reports.store');
    Route::post('/users/{user}/block', [BlockController::class, 'store'])->name('blocks.store');
    Route::delete('/users/{user}/block', [BlockController::class, 'destroy'])->name('blocks.destroy');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [ImpactController::class, 'admin'])->name('index');
        Route::get('/drivers', [Admin\DriverReviewController::class, 'index'])->name('drivers.index');
        Route::post('/drivers/{profile}/decide', [Admin\DriverReviewController::class, 'decide'])->name('drivers.decide');
        Route::get('/vehicles', [Admin\VehicleReviewController::class, 'index'])->name('vehicles.index');
        Route::post('/vehicles/{vehicle}/decide', [Admin\VehicleReviewController::class, 'decide'])->name('vehicles.decide');
        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::post('/reports/{report}/decide', [Admin\ReportController::class, 'decide'])->name('reports.decide');
        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/suspend', [Admin\UserController::class, 'suspend'])->name('users.suspend');
        Route::post('/users/{user}/unsuspend', [Admin\UserController::class, 'unsuspend'])->name('users.unsuspend');
        Route::post('/users/{user}/gender', [Admin\UserController::class, 'gender'])->name('users.gender');
        Route::get('/faculties', [Admin\FacultyController::class, 'index'])->name('faculties.index');
        Route::post('/faculties', [Admin\FacultyController::class, 'store'])->name('faculties.store');
        Route::patch('/faculties/{faculty}', [Admin\FacultyController::class, 'update'])->name('faculties.update');
    });
});

Route::middleware(['auth', 'not-suspended'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
