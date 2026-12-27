<?php

namespace App\Domain\Cart;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property list<int>|null $additional_coupon_ids */
#[Fillable(['user_id', 'coupon_id', 'additional_coupon_ids'])]
class Cart extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['additional_coupon_ids' => 'array'];
    }

    /** @return list<int> */
    public function couponIds(): array
    {
        return $this->coupon_id === null ? [] : [$this->coupon_id, ...($this->additional_coupon_ids ?? [])];
    }

    /** @param list<int> $ids */
    public function setCoupons(array $ids): void
    {
        $this->update(['coupon_id' => $ids[0] ?? null, 'additional_coupon_ids' => array_slice($ids, 1) ?: null]);
    }

    /** @return HasMany<CartItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }
}
