<?php

namespace App\Domain\Orders;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['variant_id', 'name', 'option_name', 'sku', 'quantity', 'unit_price_minor'])]
class OrderItem extends Model
{
    public $timestamps = false;

    /** @return HasMany<OrderReturn, $this> */
    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }

    public function returnableQuantity(): int
    {
        return max(0, $this->quantity - (int) $this->returns->where('status', '!=', 'rejected')->sum('quantity'));
    }
}
