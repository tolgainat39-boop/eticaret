<?php

namespace App\Domain\Promotions;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['id', 'template_id', 'created_by', 'quantity'])]
class CouponBatch extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    /** @return BelongsTo<Coupon, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** @return HasMany<Coupon, $this> */
    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }
}
