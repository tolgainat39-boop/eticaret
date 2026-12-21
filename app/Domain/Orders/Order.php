<?php

namespace App\Domain\Orders;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'checkout_key', 'delivery', 'policies', 'subtotal_minor', 'shipping_minor', 'total_minor'])]
#[Hidden(['checkout_key', 'delivery', 'policies'])]
class Order extends Model
{
    use HasUlids;

    public const STATUSES = ['received' => 'Alındı', 'fulfilled' => 'Tamamlandı', 'cancelled' => 'İptal edildi'];

    public const SHIPPING = ['pending' => 'Hazırlanıyor', 'shipped' => 'Kargoya verildi', 'delivered' => 'Teslim edildi', 'cancelled' => 'İptal edildi'];

    public const PAYMENTS = ['pending' => 'Tahsilat bekliyor', 'paid' => 'Tahsil edildi', 'cancelled' => 'İptal edildi'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['delivery' => 'encrypted:array', 'policies' => 'array'];
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
