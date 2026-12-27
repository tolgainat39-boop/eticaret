<?php

namespace App\Domain\Orders;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['variant_id', 'name', 'option_name', 'sku', 'quantity', 'unit_price_minor', 'discount_minor'])]
class OrderItem extends Model
{
    public $timestamps = false;

    /** @return HasMany<OrderReturn, $this> */
    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }

    public function refundMerchandise(int $quantity): int
    {
        $alreadyRefunded = (int) $this->returns()->where('status', 'refunded')->sum('quantity');
        $extra = $this->discount_minor % $this->quantity;
        $rounding = min($extra, $alreadyRefunded + $quantity) - min($extra, $alreadyRefunded);

        return $quantity * ($this->unit_price_minor - intdiv($this->discount_minor, $this->quantity)) - $rounding;
    }

    public function returnableQuantity(): int
    {
        return max(0, $this->quantity - (int) $this->returns->where('status', '!=', 'rejected')->sum('quantity'));
    }
}
