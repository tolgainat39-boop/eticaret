<?php

use App\Domain\Store\StoreSettings;
use App\Http\Controllers\StoreSettingsController;
use App\Http\Middleware\RequireOwnerTwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home', ['store' => StoreSettings::current()]))->name('home');

Route::get('/account', function (Request $request) {
    return response()->view('auth.account', ['user' => $request->user()])
        ->header('Cache-Control', 'no-store');
})->middleware(['auth', 'auth.session'])->name('account');

Route::middleware(['auth', 'auth.session', 'verified', RequireOwnerTwoFactor::class])->prefix('admin')->group(function () {
    Route::get('/', [StoreSettingsController::class, 'edit'])->name('admin.settings');
    Route::put('/settings', [StoreSettingsController::class, 'update'])->middleware('password.confirm')->name('admin.settings.update');
});
