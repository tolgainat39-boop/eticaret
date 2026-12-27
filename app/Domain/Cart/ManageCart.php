<?php

namespace App\Domain\Cart;

use App\Domain\Catalog\Variant;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageCart
{
    /**
     * Run an action against the current cart. A guest cart can only be located
     * by its server-side session key, never by a request parameter.
     *
     * @template T
     *
     * @param  callable(?Cart): T  $operation
     * @return T
     */
    public function withCart(?User $user, Session $session, bool $create, callable $operation): mixed
    {
        $guestId = $session->get('guest_cart_id');

        [$result, $currentGuestId] = DB::transaction(function () use ($user, $guestId, $create, $operation) {
            if ($user !== null) {
                User::query()->lockForUpdate()->findOrFail($user->id);
            }

            $guest = is_string($guestId) ? Cart::query()->whereNull('user_id')->lockForUpdate()->find($guestId) : null;
            if ($user === null) {
                $cart = $guest ?? ($create ? Cart::query()->create() : null);

                return [$operation($cart), $cart?->id];
            }

            $cart = Cart::query()->where('user_id', $user->id)->lockForUpdate()->first();
            if ($guest !== null && $cart === null) {
                $guest->update(['user_id' => $user->id]);
                $cart = $guest;
            } elseif ($guest !== null) {
                foreach ($guest->items()->get() as $guestItem) {
                    $item = $cart->items()->firstOrNew(['variant_id' => $guestItem->variant_id]);
                    $item->quantity = (int) $item->quantity + $guestItem->quantity;
                    $item->saveOrFail();
                }
                if ($cart->coupon_id === null && $guest->coupon_id !== null) {
                    $cart->update(['coupon_id' => $guest->coupon_id]);
                }
                $guest->delete();
            }

            $cart ??= $create ? Cart::query()->create(['user_id' => $user->id]) : null;

            return [$operation($cart), null];
        }, 3);

        if ($user === null && $currentGuestId !== null) {
            $session->put('guest_cart_id', $currentGuestId);
        } elseif ($guestId !== null) {
            $session->forget('guest_cart_id');
        }

        return $result;
    }

    public function quantity(?Authenticatable $user, Session $session): int
    {
        $guest = $session->get('guest_cart_id');
        if ($user === null && ! is_string($guest)) {
            return 0;
        }

        return (int) CartItem::query()->whereHas('cart', function (Builder $carts) use ($user, $guest) {
            $carts->where(function (Builder $scope) use ($user, $guest) {
                if ($user !== null) {
                    $scope->where('user_id', $user->getAuthIdentifier());
                }

                if (is_string($guest)) {
                    $scope->orWhere(fn (Builder $anonymous) => $anonymous->whereNull('user_id')->whereKey($guest));
                }
            });
        })->sum('quantity');
    }

    public function update(Cart $cart, Variant $variant, int $quantity, bool $increment): void
    {
        $variant->load('product');
        abort_if($increment && $variant->product->status !== 'published', 404);
        $item = $cart->items()->firstOrNew(['variant_id' => $variant->id]);
        $desired = $quantity + ($increment ? (int) $item->quantity : 0);
        if ($desired > $variant->sellableQuantity()) {
            throw ValidationException::withMessages(['quantity' => 'İstenen adet için stok yok veya ürün satışa kapalı.']);
        }

        $item->quantity = $desired;
        $item->saveOrFail();
        $cart->touch();
    }

    /** @return array{couponLines: array<int, array{category_id: int, quantity: int, subtotal: int}>, lines: list<array{item: CartItem, available: bool, subtotal: int}>, total: int} */
    public function summary(?Cart $cart): array
    {
        $lines = [];
        $couponLines = [];
        $total = 0;
        foreach ($cart?->items()->with('variant.product.coverImage')->orderBy('id')->get() ?? [] as $item) {
            $available = $item->variant->sellableQuantity() >= $item->quantity;
            $subtotal = $available ? $item->quantity * $item->variant->price_minor : 0;
            $total += $subtotal;
            if ($available) {
                $couponLines[$item->variant_id] = [
                    'category_id' => $item->variant->product->category_id,
                    'quantity' => $item->quantity,
                    'subtotal' => $subtotal,
                ];
            }
            $lines[] = ['item' => $item, 'available' => $available, 'subtotal' => $subtotal];
        }

        return compact('lines', 'total', 'couponLines');
    }
}
