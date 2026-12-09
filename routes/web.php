<?php

use App\Http\Controllers\Web\ShipmentEtaController;
use App\Http\Controllers\Web\ShipmentWeatherController;
use App\Http\Controllers\Web\TrackingController;
use App\Http\Controllers\Web\ShipmentExceptionController;
use App\Http\Controllers\Web\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Web\Admin\UserController as AdminUserController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CarrierController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LocationController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\ShipmentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->whereNumber('notification')
        ->name('notifications.read');
    // Shipment Exceptions
    Route::get('/exceptions', [ShipmentExceptionController::class, 'all'])
        ->middleware('role:admin,operator')
        ->name('exceptions.index');

    Route::get('/shipments/{shipmentId}/exceptions', [ShipmentExceptionController::class, 'index'])
        ->whereNumber('shipmentId')
        ->name('shipments.exceptions.index');

    Route::post('/shipments/{shipmentId}/exceptions', [ShipmentExceptionController::class, 'store'])
        ->whereNumber('shipmentId')
        ->name('shipments.exceptions.store');

    Route::patch('/exceptions/{exceptionId}', [ShipmentExceptionController::class, 'update'])
        ->whereNumber('exceptionId')
        ->name('shipments.exceptions.update');

    // Shipments

    Route::post('/shipments/{id}/tracking', [TrackingController::class, 'store'])
    ->whereNumber('id')
    ->name('shipments.tracking.store');

    Route::patch('/shipments/{id}/eta', [ShipmentEtaController::class, 'update'])
    ->whereNumber('id')
    ->name('shipments.eta.update');

    Route::get('/shipments/{id}/weather', [ShipmentWeatherController::class, 'show'])
        ->whereNumber('id')
        ->name('shipments.weather');

    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
    Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
    Route::get('/shipments/{id}/edit', [ShipmentController::class, 'edit'])->whereNumber('id')->name('shipments.edit');
    Route::get('/shipments/{id}', [ShipmentController::class, 'show'])->whereNumber('id')->name('shipments.show');
    Route::put('/shipments/{id}', [ShipmentController::class, 'update'])->whereNumber('id')->name('shipments.update');
    Route::delete('/shipments/{id}', [ShipmentController::class, 'destroy'])->whereNumber('id')->name('shipments.destroy');

    // Carrier and location listing (admin and operator)
    Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
    Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');

    // Admin-only management
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');

        Route::get('/carriers/create', [CarrierController::class, 'create'])->name('carriers.create');
        Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store');
        Route::get('/carriers/{carrier}/edit', [CarrierController::class, 'edit'])->name('carriers.edit');
        Route::put('/carriers/{carrier}', [CarrierController::class, 'update'])->name('carriers.update');
        Route::delete('/carriers/{carrier}', [CarrierController::class, 'destroy'])->name('carriers.destroy');

        Route::get('/locations/create', [LocationController::class, 'create'])->name('locations.create');
        Route::get('/locations/geocode', [LocationController::class, 'geocode'])
            ->middleware('throttle:30,1')
            ->name('locations.geocode');
        Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
        Route::get('/locations/{location}/edit', [LocationController::class, 'edit'])->name('locations.edit');
        Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
        Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');
    });
});
