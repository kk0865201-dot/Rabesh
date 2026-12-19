<?php

use App\Http\Controllers\Web\Admin;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\Merchant;
use App\Http\Controllers\Web\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::post('/language/{locale}', [PageController::class, 'language'])->whereIn('locale', ['ar', 'en'])->name('language');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/forgot-password', [AuthController::class, 'forgotForm'])->name('password.forgot');
    Route::post('/forgot-password', [AuthController::class, 'sendCode'])->middleware('throttle:otp')->name('password.code');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:otp')->name('password.reset');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('merchant')->name('merchant.')->middleware(['auth', 'web.role:merchant'])->group(function () {
    Route::get('/', Merchant\DashboardController::class)->name('dashboard');

    Route::get('/inventory', [Merchant\PartController::class, 'index'])->name('inventory');
    Route::get('/parts/create', [Merchant\PartController::class, 'create'])->name('parts.create');
    Route::post('/parts', [Merchant\PartController::class, 'store'])->name('parts.store');
    Route::get('/parts/{part}/edit', [Merchant\PartController::class, 'edit'])->name('parts.edit');
    Route::put('/parts/{part}', [Merchant\PartController::class, 'update'])->name('parts.update');
    Route::post('/parts/{part}/withdraw', [Merchant\PartController::class, 'withdraw'])->name('parts.withdraw');

    Route::get('/orders', [Merchant\OrderController::class, 'index'])->name('orders');
    Route::post('/orders/{order}/accept', [Merchant\OrderController::class, 'accept'])->name('orders.accept');
    Route::post('/orders/{order}/reject', [Merchant\OrderController::class, 'reject'])->name('orders.reject');
    Route::post('/orders/{order}/prepare', [Merchant\OrderController::class, 'prepare'])->name('orders.prepare');

    Route::get('/consultations', [Merchant\ConsultationController::class, 'index'])->name('consultations');
    Route::get('/consultations/{consultation}', [Merchant\ConsultationController::class, 'show'])->name('consultations.show');
    Route::post('/consultations/{consultation}', [Merchant\ConsultationController::class, 'reply'])->name('consultations.reply');

    Route::get('/profile', [Merchant\ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [Merchant\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [Merchant\ProfileController::class, 'password'])->name('profile.password');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'web.role:admin'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users');
    Route::post('/users/{user}/{action}', [Admin\UserController::class, 'act'])
        ->whereIn('action', ['approve', 'reject', 'suspend', 'reinstate'])->name('users.act');

    Route::get('/moderation', [Admin\ModerationController::class, 'index'])->name('moderation');
    Route::post('/listings/{part}/suspend', [Admin\ModerationController::class, 'suspend'])->name('listings.suspend');
    Route::post('/listings/{part}/reinstate', [Admin\ModerationController::class, 'reinstate'])->name('listings.reinstate');
    Route::post('/reviews/{review}/hide', [Admin\ModerationController::class, 'hide'])->name('reviews.hide');

    Route::get('/deliveries', [Admin\DeliveryController::class, 'index'])->name('deliveries');
    Route::post('/deliveries/{order}', [Admin\DeliveryController::class, 'assign'])->name('deliveries.assign');

    Route::get('/reference', [Admin\ReferenceController::class, 'index'])->name('reference');
    Route::post('/categories', [Admin\ReferenceController::class, 'storeCategory'])->name('categories.store');
    Route::put('/categories/{category}', [Admin\ReferenceController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [Admin\ReferenceController::class, 'destroyCategory'])->name('categories.destroy');
    Route::post('/vehicles', [Admin\ReferenceController::class, 'storeVehicle'])->name('vehicles.store');
    Route::put('/vehicles/{vehicle}', [Admin\ReferenceController::class, 'updateVehicle'])->name('vehicles.update');
    Route::delete('/vehicles/{vehicle}', [Admin\ReferenceController::class, 'destroyVehicle'])->name('vehicles.destroy');

    Route::get('/audit', Admin\AuditController::class)->name('audit');
});
