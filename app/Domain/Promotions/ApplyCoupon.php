<?php

namespace App\Domain\Promotions;

use App\Domain\Orders\Order;
use Brick\Math\BigInteger;
use Illuminate\Validation\ValidationException;

class ApplyCoupon
{
    /** @return array{coupon_id: int|null, coupon_code: string|null, discount: int, shipping: int} */
    public function price(?int $couponId, ?int $customer, int $subtotal, int $shipping, bool $lock = false): array
    {
        if ($couponId === null) {
            return ['coupon_id' => null, 'coupon_code' => null, 'discount' => 0, 'shipping' => $shipping];
        }

        $coupon = Coupon::query()->when($lock, fn ($query) => $query->lockForUpdate())->find($couponId);
        if ($coupon === null || ! $coupon->enabled || ($coupon->starts_at !== null && $coupon->starts_at > now())
            || ($coupon->ends_at !== null && $coupon->ends_at <= now())
            || ($coupon->customer_id !== null && $coupon->customer_id !== $customer)
            || ($coupon->limit_per_customer !== null && $customer === null)
            || $subtotal < $coupon->minimum_minor || $subtotal === 0) {
            $this->unavailable();
        }

        $used = Order::query()->where('coupon_id', $couponId)->where('status', '!=', 'cancelled');
        if ($coupon->limit_total !== null
            && (clone $used)->when($lock, fn ($query) => $query->lockForUpdate())->orderBy('id')->offset($coupon->limit_total - 1)->first(['id']) !== null) {
            $this->unavailable();
        }
        if ($coupon->limit_per_customer !== null
            && $used->where('user_id', $customer)->when($lock, fn ($query) => $query->lockForUpdate())
                ->orderBy('id')->offset($coupon->limit_per_customer - 1)->first(['id']) !== null) {
            $this->unavailable();
        }

        $discount = match ($coupon->kind) {
            'fixed' => $coupon->value,
            'percent' => $this->portion($subtotal, $coupon->value, 100),
            'shipping' => 0,
            default => $this->unavailable(),
        };

        return [
            'coupon_id' => $coupon->id,
            'coupon_code' => $coupon->code,
            'discount' => min($subtotal, $coupon->maximum_discount_minor ?? $subtotal, $discount),
            'shipping' => $coupon->kind === 'shipping' ? 0 : $shipping,
        ];
    }

    public function portion(int $value, int $numerator, int $denominator): int
    {
        return BigInteger::of($value)->multipliedBy($numerator)->quotient($denominator)->toInt();
    }

    private function unavailable(): never
    {
        throw ValidationException::withMessages(['coupon' => 'Kupon bu sepet için geçerli değil. Kod, kullanım sınırı ve koşulları kontrol edin.']);
    }
}
