<?php

namespace App\Http\Controllers;

use App\Domain\Cart\Cart;
use App\Domain\Cart\ManageCart;
use App\Domain\Catalog\Variant;
use App\Domain\Promotions\ApplyCoupon;
use App\Domain\Promotions\Coupon;
use App\Domain\Store\StoreSettings;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function show(Request $request, ManageCart $service, ApplyCoupon $coupons): Response
    {
        $store = StoreSettings::current();
        $user = $this->customer($request);
        $data = $service->withCart($user, $request->session(), false, function (?Cart $cart) use ($service, $store, $coupons, $user) {
            $summary = $service->summary($cart);
            $canCheckout = $store->checkoutEnabled()
                && $summary['lines'] !== []
                && ! in_array(false, array_column($summary['lines'], 'available'), true);
            $baseShipping = $store->shippingForSubtotal($summary['total']);
            $ids = $cart?->couponIds() ?? [];
            $invalidCoupon = false;
            try {
                $price = $coupons->price($ids, $user?->id, $summary['total'], $baseShipping, lines: $summary['couponLines']);
            } catch (ValidationException) {
                $price = $coupons->price([], $user?->id, $summary['total'], $baseShipping);
                $invalidCoupon = true;
            }

            return $summary + [
                'canCheckout' => $canCheckout && ! $invalidCoupon,
                'shipping' => $canCheckout ? $price['shipping'] : null,
                'discount' => $price['discount'],
                'couponCodes' => $invalidCoupon ? Coupon::query()->whereKey($ids)->pluck('code', 'id')->all() : array_column($price['coupons'], 'code', 'coupon_id'),
                'invalidCoupon' => $invalidCoupon,
            ];
        });

        return response()->view('cart.show', $data + ['store' => $store])->header('Cache-Control', 'private, no-store');
    }

    public function applyCoupon(Request $request, ManageCart $service, ApplyCoupon $coupons): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{4,32}$/D']]);
        $user = $this->customer($request);
        try {
            $service->withCart($user, $request->session(), false, function (?Cart $cart) use ($service, $coupons, $user, $data) {
                $coupon = Coupon::query()->where('code', strtoupper($data['code']))->first();
                if ($cart === null || $coupon === null) {
                    throw ValidationException::withMessages(['coupon' => 'Kupon bu sepet için geçerli değil.']);
                }
                $summary = $service->summary($cart);
                $ids = array_values(array_unique([...$cart->couponIds(), $coupon->id]));
                $coupons->price($ids, $user?->id, $summary['total'], 0, lines: $summary['couponLines']);
                $cart->setCoupons($ids);
            });
        } catch (ValidationException $error) {
            return to_route('cart.show')->withErrors($error->errors());
        }

        return to_route('cart.show')->with('notice', 'Kupon uygulandı.');
    }

    public function removeCoupon(Request $request, ManageCart $service): RedirectResponse
    {
        $data = $request->validate(['coupon_id' => ['sometimes', 'required', 'integer', 'min:1']]);
        $service->withCart($this->customer($request), $request->session(), false, function (?Cart $cart) use ($data) {
            $cart?->setCoupons(isset($data['coupon_id']) ? array_values(array_diff($cart->couponIds(), [(int) $data['coupon_id']])) : []);
        });

        return to_route('cart.show')->with('notice', 'Kupon kaldırıldı.');
    }

    public function add(Request $request, Variant $variant, ManageCart $service): RedirectResponse
    {
        $quantity = $this->quantity($request);
        $service->withCart($this->customer($request), $request->session(), true, function (?Cart $cart) use ($service, $variant, $quantity) {
            abort_unless($cart !== null, 404);
            $service->update($cart, $variant, $quantity, true);
        });

        return to_route('cart.show')->with('notice', 'Ürün sepete eklendi.');
    }

    public function update(Request $request, Variant $variant, ManageCart $service): RedirectResponse
    {
        $quantity = $this->quantity($request);
        $service->withCart($this->customer($request), $request->session(), false, function (?Cart $cart) use ($service, $variant, $quantity) {
            abort_unless($cart?->items()->where('variant_id', $variant->id)->exists(), 404);
            $service->update($cart, $variant, $quantity, false);
        });

        return to_route('cart.show')->with('notice', 'Sepet güncellendi.');
    }

    public function remove(Request $request, Variant $variant, ManageCart $service): RedirectResponse
    {
        $service->withCart($this->customer($request), $request->session(), false, function (?Cart $cart) use ($variant) {
            $cart?->items()->where('variant_id', $variant->id)->delete();
            $cart?->touch();
        });

        return to_route('cart.show')->with('notice', 'Ürün sepetten çıkarıldı.');
    }

    private function quantity(Request $request): int
    {
        return (int) $request->validate(['quantity' => ['required', 'integer', 'between:1,99']])['quantity'];
    }

    private function customer(Request $request): ?User
    {
        $user = $request->user();

        return $user instanceof User ? $user : null;
    }
}
