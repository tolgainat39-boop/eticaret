<?php

namespace App\Http\Controllers;

use App\Domain\Cart\Cart;
use App\Domain\Cart\ManageCart;
use App\Domain\Catalog\Variant;
use App\Domain\Store\StoreSettings;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CartController extends Controller
{
    public function show(Request $request, ManageCart $service): Response
    {
        return response()->view('cart.show', $service->withCart(
            $this->customer($request), $request->session(), false, $service->summary(...),
        ) + ['checkoutEnabled' => StoreSettings::current()->checkoutEnabled()])->header('Cache-Control', 'private, no-store');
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
