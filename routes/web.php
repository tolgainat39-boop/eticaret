<?php

use App\Domain\Store\StoreSettings;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogAdminController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StoreSettingsController;
use App\Http\Controllers\TeamController;
use App\Http\Middleware\RequireStaffTwoFactor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home', ['store' => StoreSettings::current()]))->name('home');

Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('seo.sitemap');
Route::get('/sitemap/urunler/{page}.xml', [SitemapController::class, 'products'])
    ->where('page', '[1-9][0-9]{0,8}')->name('seo.sitemap.products');
Route::get('/urunler', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/urunler/{slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::middleware('auth.session')->prefix('sepet')->group(function () {
    Route::get('/', [CartController::class, 'show'])->block()->name('cart.show');
    Route::post('/{variant}', [CartController::class, 'add'])->block()->name('cart.add');
    Route::put('/{variant}', [CartController::class, 'update'])->block()->name('cart.update');
    Route::delete('/{variant}', [CartController::class, 'remove'])->block()->name('cart.remove');
});

Route::get('/account', function (Request $request) {
    $user = $request->user();
    abort_unless($user instanceof User, 403);

    return response()->view('auth.account', [
        'user' => $user,
        'hasTwoFactorProof' => $user->hasEnabledTwoFactorAuthentication()
            && $request->session()->get('two_factor_proof') === RequireStaffTwoFactor::proof($user),
    ])
        ->header('Cache-Control', 'no-store');
})->middleware(['auth', 'auth.session'])->name('account');

Route::middleware(['auth', 'auth.session', 'verified', RequireStaffTwoFactor::class])->prefix('admin')->group(function () {
    Route::get('/catalog', [CatalogAdminController::class, 'index'])->middleware('can:view-catalog')->name('admin.catalog');
    Route::middleware('can:manage-catalog')->prefix('catalog')->group(function () {
        Route::get('/categories', [CatalogAdminController::class, 'categories'])->name('admin.catalog.categories');
        Route::post('/categories', [CatalogAdminController::class, 'saveCategory'])->name('admin.catalog.categories.store');
        Route::put('/categories/{category}', [CatalogAdminController::class, 'saveCategory'])->name('admin.catalog.categories.update');
        Route::get('/new', [CatalogAdminController::class, 'edit'])->name('admin.catalog.new');
        Route::get('/{product}', [CatalogAdminController::class, 'edit'])->name('admin.catalog.edit');
        Route::post('/', [CatalogAdminController::class, 'save'])->name('admin.catalog.store');
        Route::put('/{product}', [CatalogAdminController::class, 'save'])->name('admin.catalog.update');
    });
    Route::get('/dashboard', fn () => view('admin.dashboard'))->name('admin.home');
    Route::get('/', [StoreSettingsController::class, 'edit'])
        ->middleware(['can:view-store-settings', 'password.confirm'])->name('admin.settings');
    Route::put('/settings', [StoreSettingsController::class, 'update'])
        ->middleware(['can:update-store-settings', 'password.confirm'])->name('admin.settings.update');
    Route::get('/team', [TeamController::class, 'index'])
        ->middleware(['can:manage-team', 'password.confirm'])->name('admin.team');
    Route::put('/team/{user}', [TeamController::class, 'update'])
        ->middleware(['can:manage-team', 'password.confirm'])->name('admin.team.update');
});
