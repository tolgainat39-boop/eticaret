<?php

namespace App\Domain\Promotions;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array{include_skus?: list<int>, exclude_skus?: list<int>, include_categories?: list<int>, exclude_categories?: list<int>}|null $product_rules
 */
#[Fillable(['code', 'kind', 'value', 'minimum_minor', 'maximum_discount_minor', 'limit_total', 'limit_per_customer', 'customer_id', 'starts_at', 'ends_at', 'enabled', 'product_rules', 'maximum_minor', 'minimum_quantity', 'first_purchase_only', 'customer_group_id', 'combinable'])]
class Coupon extends Model
{
    public const KINDS = ['fixed' => 'Sabit tutar', 'percent' => 'Yüzde', 'shipping' => 'Ücretsiz kargo'];

    protected function casts(): array
    {
        return ['product_rules' => 'array', 'enabled' => 'boolean', 'combinable' => 'boolean', 'first_purchase_only' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }
}
