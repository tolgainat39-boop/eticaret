<?php

namespace App\Domain\Orders;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['quantity', 'reason'])]
#[Hidden(['reason', 'refund_reference'])]
class OrderReturn extends Model
{
    public const STATUSES = [
        'requested' => 'Talep alındı',
        'received' => 'Ürün teslim alındı',
        'rejected' => 'Talep reddedildi',
        'refunded' => 'İade ödemesi kaydedildi',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['reason' => 'encrypted', 'refunded_at' => 'datetime'];
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }
}
