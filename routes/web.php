<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogAdminController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CouponAdminController;
use App\Http\Controllers\CouponBatchController;
use App\Http\Controllers\CustomerGroupController;
use App\Http\Controllers\OrderAdminController;
use App\Http\Controllers\OrderReturnAdminController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\StoreSettingsController;
use App\Http\Controllers\TeamController;
use App\Http\Middleware\RequireStaffTwoFactor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/iletisim', [StorefrontController::class, 'contact'])->name('store.contact');
Route::get('/kosullar/{slug}', [StorefrontController::class, 'policy'])->name('store.policy');
Route::get('/magaza-gorsel/{kind}/{key}', [StoreSettingsController::class, 'brand'])
    ->whereIn('kind', ['logo', 'favicon'])->where('key', '[0-9a-z]{26}\.(png|jpg|webp)')->name('store.brand');

Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('seo.sitemap');
Route::get('/sitemap/urunler/{page}.xml', [SitemapController::class, 'products'])
    ->where('page', '[1-9][0-9]{0,8}')->name('seo.sitemap.products');
Route::get('/urunler', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/urun-gorsel/{slug}/{key}', [ProductImageController::class, 'show'])
    ->where('key', '[0-9a-z]{26}\.(png|jpg|webp)')->name('catalog.image');
Route::get('/urunler/{slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::middleware('auth.session')->prefix('sepet')->group(function () {
    Route::get('/', [CartController::class, 'show'])->block()->name('cart.show');
    Route::post('/kupon', [CartController::class, 'applyCoupon'])->middleware('throttle:10,1')->block()->name('cart.coupon.apply');
    Route::delete('/kupon', [CartController::class, 'removeCoupon'])->block()->name('cart.coupon.remove');
    Route::post('/{variant}', [CartController::class, 'add'])->block()->name('cart.add');
    Route::put('/{variant}', [CartController::class, 'update'])->block()->name('cart.update');
    Route::delete('/{variant}', [CartController::class, 'remove'])->block()->name('cart.remove');
});

Route::middleware(['auth.session', 'throttle:30,1'])->prefix('siparis')->group(function () {
    Route::get('/ver', [CheckoutController::class, 'create'])->block()->name('checkout.create');
    Route::post('/ver', [CheckoutController::class, 'store'])->block()->name('checkout.store');
    Route::get('/gecmis', [CheckoutController::class, 'history'])->middleware('auth')->name('checkout.history');
    Route::post('/{order}/iade', [CheckoutController::class, 'requestReturn'])->whereUlid('order')->block()->name('checkout.return');
    Route::get('/{order}', [CheckoutController::class, 'receipt'])->whereUlid('order')->name('checkout.receipt');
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
        Route::get('/brands', [CatalogAdminController::class, 'brands'])->name('admin.catalog.brands');
        Route::post('/brands', [CatalogAdminController::class, 'saveBrand'])->name('admin.catalog.brands.store');
        Route::put('/brands/{brand}', [CatalogAdminController::class, 'saveBrand'])->name('admin.catalog.brands.update');
        Route::get('/new', [CatalogAdminController::class, 'edit'])->name('admin.catalog.new');
        Route::get('/{product}/images', [ProductImageController::class, 'index'])->name('admin.catalog.images');
        Route::post('/{product}/images', [ProductImageController::class, 'store'])->name('admin.catalog.images.store');
        Route::get('/{product}/images/{image}', [ProductImageController::class, 'preview'])->name('admin.catalog.images.preview');
        Route::put('/{product}/images/{image}', [ProductImageController::class, 'update'])->name('admin.catalog.images.update');
        Route::delete('/{product}/images/{image}', [ProductImageController::class, 'destroy'])->name('admin.catalog.images.destroy');
        Route::get('/{product}', [CatalogAdminController::class, 'edit'])->name('admin.catalog.edit');
        Route::post('/', [CatalogAdminController::class, 'save'])->name('admin.catalog.store');
        Route::put('/{product}', [CatalogAdminController::class, 'save'])->name('admin.catalog.update');
    });
    Route::middleware('can:manage-customer-groups')->prefix('customer-groups')->name('admin.customer-groups')->group(function () {
        Route::get('/', [CustomerGroupController::class, 'index']);
        Route::post('/', [CustomerGroupController::class, 'save'])->name('.store');
        Route::get('/{group}', [CustomerGroupController::class, 'edit'])->name('.edit');
        Route::put('/{group}', [CustomerGroupController::class, 'save'])->name('.update');
        Route::post('/{group}/members', [CustomerGroupController::class, 'addMember'])->name('.members.store');
        Route::delete('/{group}/members/{member}', [CustomerGroupController::class, 'removeMember'])->name('.members.destroy');
    });
    Route::middleware('can:manage-coupons')->prefix('coupons')->group(function () {
        Route::get('/', [CouponAdminController::class, 'index'])->name('admin.coupons');
        Route::get('/batches', [CouponBatchController::class, 'index'])->name('admin.coupons.batches');
        Route::get('/batches/{batch}/csv', [CouponBatchController::class, 'export'])->whereUuid('batch')
            ->middleware(['password.confirm', 'throttle:10,1'])->name('admin.coupons.batches.export');
        Route::post('/{coupon}/batches', [CouponBatchController::class, 'store'])
            ->middleware('throttle:10,1')->name('admin.coupons.batches.store');
        Route::post('/stop/review', [CouponAdminController::class, 'reviewStop'])->block()->name('admin.coupons.stop.review');
        Route::put('/stop/selected', [CouponAdminController::class, 'stopSelected'])->block()->name('admin.coupons.stop.selected');
        Route::get('/{coupon}', [CouponAdminController::class, 'edit'])->name('admin.coupons.edit');
        Route::post('/', [CouponAdminController::class, 'save'])->name('admin.coupons.store');
        Route::put('/{coupon}', [CouponAdminController::class, 'save'])->name('admin.coupons.update');
    });
    Route::get('/orders', [OrderAdminController::class, 'index'])->middleware('can:view-orders')->name('admin.orders');
    Route::get('/orders/export', [OrderAdminController::class, 'export'])
        ->middleware(['can:collect-orders', 'password.confirm', 'throttle:10,1'])->name('admin.orders.export');
    Route::get('/orders/{order}', [OrderAdminController::class, 'show'])->whereUlid('order')->middleware('can:view-orders')->name('admin.orders.show');
    Route::put('/orders/{order}', [OrderAdminController::class, 'transition'])
        ->whereUlid('order')->middleware(['can:view-orders', 'password.confirm'])->name('admin.orders.transition');
    Route::middleware(['can:view-orders', 'password.confirm'])->prefix('orders/{order}/returns/{return}')->group(function () {
        Route::post('/receive', [OrderReturnAdminController::class, 'receive'])->name('admin.returns.receive');
        Route::post('/reject', [OrderReturnAdminController::class, 'reject'])->name('admin.returns.reject');
        Route::post('/refund', [OrderReturnAdminController::class, 'refund'])->name('admin.returns.refund');
    });
    Route::get('/checkout', [OrderAdminController::class, 'settings'])
        ->middleware(['can:update-store-settings', 'password.confirm'])->name('admin.checkout');
    Route::put('/checkout', [OrderAdminController::class, 'updateSettings'])
        ->middleware(['can:update-store-settings', 'password.confirm'])->name('admin.checkout.update');
    Route::put('/checkout/bank', [OrderAdminController::class, 'bankSettings'])
        ->middleware(['can:manage-team', 'password.confirm'])->name('admin.checkout.bank');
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
