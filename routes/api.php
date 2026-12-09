<?php

use App\Http\Controllers\Api\Admin\UserController as ApiAdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\DashboardController as ApiDashboardController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\ShipmentExceptionController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Authentication Routes
|--------------------------------------------------------------------------
*/

Route::post('/register', [AuthController::class, 'register']);

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    /*
    | Authentication
    */

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', [AuthController::class, 'user']);

    /*
    | Dashboard
    */

    Route::get('/dashboard/summary', [ApiDashboardController::class, 'summary']);

    /*
    | Shipments
    */

    // Tracking
    Route::get('/shipments/{id}/tracking', [TrackingController::class, 'index'])
        ->whereNumber('id');

    Route::post('/shipments/{id}/tracking', [TrackingController::class, 'store'])
        ->whereNumber('id');

    // Shipment Exceptions
    Route::get('/shipments/{shipmentId}/exceptions', [ShipmentExceptionController::class, 'index'])
        ->whereNumber('shipmentId');

    Route::post('/shipments/{shipmentId}/exceptions', [ShipmentExceptionController::class, 'store'])
        ->whereNumber('shipmentId');

    Route::patch('/exceptions/{exceptionId}', [ShipmentExceptionController::class, 'update'])
        ->whereNumber('exceptionId');
    Route::get('/shipments', [ShipmentController::class, 'index']);

    Route::post('/shipments', [ShipmentController::class, 'store']);

    Route::get('/shipments/{id}', [ShipmentController::class, 'show'])
        ->whereNumber('id');

    Route::put('/shipments/{id}', [ShipmentController::class, 'update'])
        ->whereNumber('id');

    Route::patch('/shipments/{id}', [ShipmentController::class, 'update'])
        ->whereNumber('id');

    Route::delete('/shipments/{id}', [ShipmentController::class, 'destroy'])
        ->whereNumber('id');

    /*
    | Carriers
    */

    Route::get('/carriers', [CarrierController::class, 'index']);

    Route::post('/carriers', [CarrierController::class, 'store']);

    /*
    | Locations
    */

    Route::get('/locations', [LocationController::class, 'index']);

    Route::post('/locations', [LocationController::class, 'store']);

    /*
    | Admin
    */

    Route::middleware('role:admin')
        ->prefix('admin')
        ->group(function () {

            Route::get('/users', [
                ApiAdminUserController::class,
                'index',
            ]);

        });

});
