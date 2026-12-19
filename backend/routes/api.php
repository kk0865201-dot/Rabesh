<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogueController;
use App\Http\Controllers\Api\ConsultationController;
use App\Http\Controllers\Api\DriverController;
use App\Http\Controllers\Api\FavouriteController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('cities', [CatalogueController::class, 'cities']);
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:20,1');
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('auth/password/otp', [AuthController::class, 'sendCode'])->middleware('throttle:otp');
    Route::post('auth/password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:otp');

    Route::middleware(['token.active', 'auth:sanctum'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [ProfileController::class, 'show']);
        Route::put('me', [ProfileController::class, 'update']);
        Route::put('me/password', [ProfileController::class, 'password']);
        Route::put('me/device-token', [ProfileController::class, 'deviceToken']);
        Route::delete('me', [ProfileController::class, 'destroy'])->middleware('role:customer,driver');
        Route::get('categories', [CatalogueController::class, 'categories']);

        Route::middleware('role:customer')->group(function () {
            Route::get('vehicles/options', [CatalogueController::class, 'vehicleOptions']);
            Route::get('parts/by-vehicle', [CatalogueController::class, 'byVehicle']);
            Route::get('parts', [CatalogueController::class, 'index']);
            Route::get('parts/{part}', [CatalogueController::class, 'show'])->whereNumber('part');

            Route::get('favourites', [FavouriteController::class, 'index']);
            Route::post('favourites/{part}', [FavouriteController::class, 'store']);
            Route::delete('favourites/{part}', [FavouriteController::class, 'destroy']);

            Route::post('orders/quote', [OrderController::class, 'quote']);
            Route::post('orders', [OrderController::class, 'store']);
            Route::get('orders', [OrderController::class, 'index']);
            Route::get('orders/{order}', [OrderController::class, 'show']);
            Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);
            Route::post('orders/{order}/review', [OrderController::class, 'review']);
        });

        Route::middleware('role:customer,merchant')->group(function () {
            Route::get('consultations', [ConsultationController::class, 'index']);
            Route::post('consultations', [ConsultationController::class, 'store']);
            Route::get('consultations/{consultation}/messages', [ConsultationController::class, 'messages']);
            Route::post('consultations/{consultation}/messages', [ConsultationController::class, 'send']);
        });

        Route::prefix('driver')->middleware('role:driver')->group(function () {
            Route::get('deliveries', [DriverController::class, 'deliveries']);
            Route::post('deliveries/{delivery}/collect', [DriverController::class, 'collect']);
            Route::post('deliveries/{delivery}/deliver', [DriverController::class, 'deliver']);
            Route::post('deliveries/{delivery}/fail', [DriverController::class, 'fail']);
            Route::post('deliveries/{delivery}/return', [DriverController::class, 'returnOrder']);
            Route::put('availability', [DriverController::class, 'availability']);
        });
    });
});
