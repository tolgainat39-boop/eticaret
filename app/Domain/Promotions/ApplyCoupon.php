<?php

namespace App\Domain\Promotions;

use App\Domain\Catalog\CategoryTree;
use App\Domain\Identity\Role;
use App\Domain\Orders\Order;
use Brick\Math\BigInteger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplyCoupon
{
    /**
     * @param  array<int, array{category_id: int, quantity: int, subtotal: int}>  $lines
     * @return array{coupon_id: int|null, coupon_code: string|null, discount: int, shipping: int, eligible: array<int, int>}
     */
    public function price(?int $couponId, ?int $customer, int $subtotal, int $shipping, bool $lock = false, array $lines = []): array
    {
        if ($couponId === null) {
            return ['coupon_id' => null, 'coupon_code' => null, 'discount' => 0, 'shipping' => $shipping, 'eligible' => []];
        }

        $coupon = Coupon::query()->when($lock, fn ($query) => $query->lockForUpdate())->find($couponId);
        if ($coupon === null || ! $coupon->enabled || ($coupon->starts_at !== null && $coupon->starts_at > now())
            || ($coupon->ends_at !== null && $coupon->ends_at <= now())
            || ($coupon->customer_id !== null && $coupon->customer_id !== $customer)
            || ($coupon->limit_per_customer !== null && $customer === null)
            || $subtotal < $coupon->minimum_minor || ($coupon->maximum_minor !== null && $subtotal > $coupon->maximum_minor) || $subtotal === 0) {
            $this->unavailable();
        }

        if ($coupon->customer_group_id !== null
            && ($customer === null || DB::table('customer_group_members')->join('users', 'users.id', '=', 'customer_group_members.user_id')
                ->where('customer_group_id', $coupon->customer_group_id)->where('user_id', $customer)
                ->where('users.role', Role::Customer->value)->when($lock, fn ($query) => $query->lockForUpdate())
                ->first(['user_id']) === null)) {
            $this->unavailable();
        }

        $rules = $coupon->product_rules ?? [];
        $includeVariants = $rules['include_skus'] ?? [];
        $excludeVariants = $rules['exclude_skus'] ?? [];
        $includeCategories = $rules['include_categories'] ?? [];
        $excludeCategories = $rules['exclude_categories'] ?? [];
        $tree = $includeCategories !== [] || $excludeCategories !== [] ? CategoryTree::load() : null;
        $eligible = [];
        $quantity = 0;
        foreach ($lines as $id => $line) {
            $trail = array_map(fn ($category) => $category->id, $tree?->trail($line['category_id']) ?? []);
            if (in_array($id, $excludeVariants, true) || array_intersect($trail, $excludeCategories) !== []) {
                continue;
            }
            if (($includeVariants !== [] || $includeCategories !== [])
                && ! in_array($id, $includeVariants, true) && array_intersect($trail, $includeCategories) === []) {
                continue;
            }

            $eligible[$id] = $line['subtotal'];
            $quantity += $line['quantity'];
        }
        $eligibleSubtotal = array_sum($eligible);
        if ($eligible === [] || ($eligibleSubtotal === 0 && $coupon->kind !== 'shipping') || $quantity < ($coupon->minimum_quantity ?? 1)) {
            $this->unavailable();
        }

        if ($coupon->first_purchase_only
            && ($customer === null || Order::query()->where('user_id', $customer)->where('status', '!=', 'cancelled')
                ->when($lock, fn ($query) => $query->lockForUpdate())->orderBy('id')->first(['id']) !== null)) {
            throw ValidationException::withMessages([
                'coupon' => 'Bu kupon ilk siparişe özeldir. İptal edilmemiş siparişi bulunmayan bir hesapla giriş yapın.',
            ]);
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
            'percent' => $this->portion($eligibleSubtotal, $coupon->value, 100),
            'shipping' => 0,
            default => $this->unavailable(),
        };

        return [
            'coupon_id' => $coupon->id,
            'coupon_code' => $coupon->code,
            'discount' => min($eligibleSubtotal, $coupon->maximum_discount_minor ?? $eligibleSubtotal, $discount),
            'eligible' => $eligible,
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
