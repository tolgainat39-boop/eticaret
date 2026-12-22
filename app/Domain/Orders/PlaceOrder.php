<?php

namespace App\Domain\Orders;

use App\Domain\Cart\Cart;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\Variant;
use App\Domain\Store\StoreSettings;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    /**
     * @return array{lines: list<array{variant_id: int, name: string, option_name: string, sku: string, quantity: int, unit_price_minor: int}>, policies: array<string, string>, methods: array<string, string>, subtotal: int, shipping: int, total: int}
     */
    public function quote(?Cart $cart, StoreSettings $store, bool $lock = false): array
    {
        $methods = $store->paymentMethods();
        if ($methods === [] || $cart === null) {
            throw ValidationException::withMessages(['checkout' => 'Ödeme şu anda kullanılamıyor.']);
        }

        $items = $cart->items()->orderBy('variant_id')->get();
        $variantIds = $items->pluck('variant_id');
        $productIds = Variant::query()->whereKey($variantIds)->distinct()->pluck('product_id');
        $products = Product::query()->whereKey($productIds)->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get()->keyBy('id');
        $variants = Variant::query()->whereKey($variantIds)->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get()->keyBy('id');
        $lines = [];
        $subtotal = 0;

        foreach ($items as $item) {
            $variant = $variants->get($item->variant_id);
            $product = $variant ? $products->get($variant->product_id) : null;
            if ($product?->status !== 'published' || $item->quantity > min(99, $variant->stock)) {
                throw ValidationException::withMessages(['checkout' => 'Bazı ürünler artık mevcut değil. Sepetinizi güncelleyin.']);
            }

            $subtotal += $item->quantity * $variant->price_minor;
            $lines[] = [
                'variant_id' => $variant->id,
                'name' => $product->name,
                'option_name' => $variant->name,
                'sku' => $variant->sku,
                'quantity' => $item->quantity,
                'unit_price_minor' => $variant->price_minor,
            ];
        }

        if ($lines === []) {
            throw ValidationException::withMessages(['checkout' => 'Sipariş için sepetinize ürün ekleyin.']);
        }

        $shipping = $store->shippingForSubtotal($subtotal);
        $policies = [];
        foreach (StoreSettings::POLICIES as $key => $policy) {
            $policies[$key] = (string) $store->getAttribute($policy['field']);
        }
        $policies['seller'] = $store->company_name."\n".$store->company_address."\n".$store->contact_email;

        return compact('lines', 'policies', 'methods', 'subtotal', 'shipping') + ['total' => $subtotal + $shipping];
    }

    /**
     * @param  array<string, mixed>  $delivery
     */
    public function place(?Cart $cart, ?User $user, string $key, string $fingerprint, PaymentMethod $method, array $delivery): Order
    {
        $existing = Order::query()->where('checkout_key', $key)->where('user_id', $user?->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        $store = StoreSettings::query()->lockForUpdate()->findOrFail(1);
        $quote = $this->quote($cart, $store, true);
        if (! isset($quote['methods'][$method->value]) || self::fingerprint($quote, $store) !== $fingerprint) {
            throw ValidationException::withMessages(['checkout' => 'Sipariş özeti değişti. Güncel tutarı ve koşulları kontrol edin.']);
        }

        $order = Order::query()->create([
            'payment_method' => $method->value,
            'payment_details' => $method === PaymentMethod::BankTransfer ? $store->bank_account : null,
            'payment_expires_at' => $method === PaymentMethod::BankTransfer ? now()->addHours(48) : null,
            'user_id' => $user?->id, 'checkout_key' => $key, 'delivery' => $delivery, 'policies' => $quote['policies'],
            'subtotal_minor' => $quote['subtotal'], 'shipping_minor' => $quote['shipping'], 'total_minor' => $quote['total'],
        ]);

        foreach ($quote['lines'] as $line) {
            $variant = Variant::query()->lockForUpdate()->findOrFail($line['variant_id']);
            $previous = $variant->stock;
            $variant->stock -= $line['quantity'];
            $variant->saveOrFail();
            DB::table('stock_movements')->insert([
                'variant_id' => $variant->id, 'user_id' => $user?->id, 'previous_stock' => $previous,
                'new_stock' => $variant->stock, 'created_at' => now(),
            ]);
        }

        $order->items()->createMany($quote['lines']);
        $cart?->items()->delete();

        return $order;
    }

    /** @param array<string, mixed> $quote */
    public static function fingerprint(array $quote, StoreSettings $store): string
    {
        return hash('sha256', json_encode([$quote, $store->bank_transfer_enabled ? $store->bank_account : null], JSON_THROW_ON_ERROR));
    }
}
