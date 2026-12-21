<?php

namespace App\Domain\Catalog;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sku', 'name', 'price_minor', 'stock'])]
class Variant extends Model
{
    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function sellableQuantity(): int
    {
        return $this->product->status === 'published' ? min(99, $this->stock) : 0;
    }

    public function formattedPrice(): string
    {
        return Money::formatTry($this->price_minor);
    }
}
