<?php

namespace App\Domain\Orders;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/** @property Carbon|null $payment_expires_at */
#[Fillable(['user_id', 'checkout_key', 'delivery', 'policies', 'coupon_id', 'coupon_code', 'discount_minor', 'subtotal_minor', 'shipping_minor', 'total_minor', 'payment_method', 'payment_details', 'payment_expires_at'])]
#[Hidden(['checkout_key', 'delivery', 'policies', 'payment_details'])]
class Order extends Model
{
    use HasUlids;

    public const STATUSES = ['received' => 'Alındı', 'fulfilled' => 'Tamamlandı', 'cancelled' => 'İptal edildi'];

    public const SHIPPING = ['pending' => 'Hazırlanıyor', 'shipped' => 'Kargoya verildi', 'delivered' => 'Teslim edildi', 'cancelled' => 'İptal edildi'];

    public const PAYMENTS = ['pending' => 'Tahsilat bekliyor', 'paid' => 'Tahsil edildi', 'cancelled' => 'İptal edildi', 'expired' => 'Ödeme süresi doldu', 'part_refunded' => 'Kısmi iade', 'refunded' => 'Tam iade'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['delivery' => 'encrypted:array', 'policies' => 'array', 'payment_details' => 'encrypted:array', 'payment_expires_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function paymentLabel(): string
    {
        return PaymentMethod::from($this->payment_method)->label();
    }

    public function canShip(): bool
    {
        return $this->status === 'received' && $this->shipping_status === 'pending'
            && ($this->payment_method === PaymentMethod::CashOnDelivery->value || $this->payment_status === 'paid');
    }

    public function canCollect(): bool
    {
        return $this->payment_status === 'pending' && match (PaymentMethod::from($this->payment_method)) {
            PaymentMethod::CashOnDelivery => $this->shipping_status === 'delivered',
            PaymentMethod::BankTransfer => $this->status === 'received' && $this->payment_expires_at?->isFuture(),
        };
    }

    public function canCancel(): bool
    {
        return $this->status === 'received' && $this->shipping_status === 'pending' && $this->payment_status === 'pending';
    }

    public function canRequestReturn(): bool
    {
        return $this->shipping_status === 'delivered' && in_array($this->payment_status, ['paid', 'part_refunded'], true);
    }

    /** @return HasManyThrough<OrderReturn, OrderItem, $this> */
    public function returns(): HasManyThrough
    {
        return $this->hasManyThrough(OrderReturn::class, OrderItem::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
