<?php

namespace App\Domain\Orders;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['variant_id', 'name', 'option_name', 'sku', 'quantity', 'unit_price_minor'])]
class OrderItem extends Model
{
    public $timestamps = false;
}
