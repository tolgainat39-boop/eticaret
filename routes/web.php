<?php

use App\Domain\Store\StoreSettings;
use App\Http\Controllers\StoreSettingsController;
use App\Http\Middleware\RequireOwnerTwoFactor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home', ['store' => StoreSettings::current()]))->name('home');

Route::get('/account', function (Request $request) {
    $user = $request->user();
    abort_unless($user instanceof User, 403);

    return response()->view('auth.account', [
        'user' => $user,
        'hasTwoFactorProof' => $user->hasEnabledTwoFactorAuthentication()
            && $request->session()->get('two_factor_proof') === RequireOwnerTwoFactor::proof($user),
    ])
        ->header('Cache-Control', 'no-store');
})->middleware(['auth', 'auth.session'])->name('account');

Route::middleware(['auth', 'auth.session', 'verified', RequireOwnerTwoFactor::class])->prefix('admin')->group(function () {
    Route::get('/', [StoreSettingsController::class, 'edit'])->middleware('password.confirm')->name('admin.settings');
    Route::put('/settings', [StoreSettingsController::class, 'update'])->middleware('password.confirm')->name('admin.settings.update');
});
