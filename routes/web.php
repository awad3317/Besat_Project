<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdController;
use App\Http\Controllers\Admin\WhatsAppInstanceController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\API\AppSettingController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\FirebaseController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\RequestController;
use App\Http\Controllers\SpecialOrderController;
use App\Http\Controllers\SystemSettingsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\vehiclePricingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::resource('users', UserController::class);
    Route::post('users/{id}/add-balance', [UserController::class, 'addBalance'])->name('users.add-balance');
    Route::resource('drivers', DriverController::class);
    Route::resource('request', RequestController::class);
    Route::get('/ratings', [RatingController::class, 'index'])->name('ratings.index');
    Route::resource('Coupon', CouponController::class);
    Route::resource('Vehicle', VehicleController::class);
    Route::resource('vehiclePricing', vehiclePricingController::class);
    Route::resource('specialOrder', SpecialOrderController::class);
    Route::resource('systems', SystemSettingsController::class);
    Route::resource('notifications', NotificationController::class);
    Route::post('admins/{id}/toggle-ban', [AdminController::class, 'toggleBan'])->name('admins.toggle-ban')->middleware(['superAdmin']);
    Route::post('admins/{id}/change-password', [AdminController::class, 'changePassword'])->name('admins.change-password')->middleware(['superAdmin']);
    Route::resource('admins', AdminController::class)->middleware(['superAdmin']);
    Route::resource('log', ActivityLogController::class)->only(['index']);
    Route::resource('ads', AdController::class);
    Route::resource('Bank', BankController::class)->middleware(['superAdmin']);
    Route::post('/Vehicle/{id}/restore', [VehicleController::class, 'restore'])->name('Vehicle.restore');
    Route::get('/chats', [ChatController::class, 'index'])->name('chats.index');

    Route::post('/calculate-price', [SpecialOrderController::class, 'calculatePrice'])->name('trip.calculatePrice');
    Route::patch('/firebase/token', [FirebaseController::class, 'updateToken'])->name('firebase.token');
    Route::post('/firebase/validate-token', [FirebaseController::class, 'validateToken'])->name('firebase.validate-token');

    // إدارة وإعادة ربط نسخ الواتساب (صفحة مستقلة متاحة لـ admin و superAdmin)
    Route::prefix('whatsapp-instances')->name('whatsapp-instances.')->middleware(['admin'])->group(function () {
        Route::get('/', [WhatsAppInstanceController::class, 'index'])->name('index');
        Route::middleware(['throttle:20,1'])->group(function () {
            Route::post('/{instance}/reconnect', [WhatsAppInstanceController::class, 'reconnect'])->name('reconnect');
            Route::post('/{instance}/qr', [WhatsAppInstanceController::class, 'requestQr'])->name('qr');
            Route::post('/{instance}/pair', [WhatsAppInstanceController::class, 'requestPairingCode'])->name('pair');
            Route::get('/{instance}/status', [WhatsAppInstanceController::class, 'checkStatus'])->name('status');
            Route::post('/{instance}/toggle-active', [WhatsAppInstanceController::class, 'toggleActive'])->name('toggle-active');
            Route::post('/{instance}/logout', [WhatsAppInstanceController::class, 'logout'])->name('logout');
        });
    });

    // سجلات رسائل الواتساب (متاحة لـ superAdmin فقط)
    Route::get('/whatsapp-logs', fn () => view('pages.whatsapp-logs.index'))
        ->name('whatsapp-logs.index')
        ->middleware(['superAdmin']);
});

require __DIR__.'/auth.php';
