<?php

namespace App\Domain\Promotions;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'kind', 'value', 'minimum_minor', 'maximum_discount_minor', 'limit_total', 'limit_per_customer', 'customer_id', 'starts_at', 'ends_at', 'enabled'])]
class Coupon extends Model
{
    public const KINDS = ['fixed' => 'Sabit tutar', 'percent' => 'Yüzde', 'shipping' => 'Ücretsiz kargo'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }
}
