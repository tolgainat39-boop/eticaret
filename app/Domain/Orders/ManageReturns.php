<?php

namespace App\Domain\Orders;

use App\Domain\Catalog\Variant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageReturns
{
    public function request(Order $order, int $itemId, int $quantity, string $reason): void
    {
        DB::transaction(function () use ($order, $itemId, $quantity, $reason) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $item = $order->items()->with('returns')->findOrFail($itemId);
            if (! $order->canRequestReturn() || $quantity < 1 || $quantity > $item->returnableQuantity()) {
                throw ValidationException::withMessages(['quantity' => 'Bu adette iade talebi açılamıyor.']);
            }

            $item->returns()->create(['quantity' => $quantity, 'reason' => $reason]);
        }, 3);
    }

    public function receive(Order $order, OrderReturn $return, int $restock, ?int $actor): void
    {
        DB::transaction(function () use ($order, $return, $restock, $actor) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $return = $this->forOrder($locked, $return, 'requested');
            if ($restock < 0 || $restock > $return->quantity) {
                throw ValidationException::withMessages(['restock' => 'Stoklara eklenecek adet, teslim alınan adedi geçemez.']);
            }

            if ($restock > 0) {
                $variant = Variant::query()->lockForUpdate()->findOrFail($return->item->variant_id);
                $previous = $variant->stock;
                $variant->stock += $restock;
                $variant->saveOrFail();
                DB::table('stock_movements')->insert([
                    'variant_id' => $variant->id, 'user_id' => $actor, 'previous_stock' => $previous,
                    'new_stock' => $variant->stock, 'created_at' => now(),
                ]);
            }

            $return->forceFill(['status' => 'received', 'restocked_quantity' => $restock])->saveOrFail();
            $this->audit($locked, $return, 'received', $actor);
        }, 3);
    }

    public function reject(Order $order, OrderReturn $return, ?int $actor): void
    {
        DB::transaction(function () use ($order, $return, $actor) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $return = $this->forOrder($locked, $return, 'requested');
            $return->forceFill(['status' => 'rejected'])->saveOrFail();
            $this->audit($locked, $return, 'rejected', $actor);
        }, 3);
    }

    public function refund(Order $order, OrderReturn $return, int $amount, string $reference, ?int $actor): void
    {
        try {
            DB::transaction(function () use ($order, $return, $amount, $reference, $actor) {
                $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
                $return = $this->forOrder($locked, $return, 'received');
                $refunded = (int) $locked->returns()->where('order_returns.status', 'refunded')->sum('order_returns.refund_minor');
                $itemAmount = $return->item->refundMerchandise($return->quantity);
                $shippingRefunded = (int) $locked->returns()->where('order_returns.status', 'refunded')
                    ->toBase()->selectRaw('COALESCE(SUM(order_returns.refund_minor - COALESCE(order_returns.merchandise_minor, order_returns.quantity * order_items.unit_price_minor)), 0) as shipping_refunded')
                    ->value('shipping_refunded');
                $max = min($locked->total_minor - $refunded, $itemAmount + max(0, $locked->shipping_minor - $shippingRefunded));
                if (! $locked->canRequestReturn() || $amount < $itemAmount || $amount > $max) {
                    throw ValidationException::withMessages(['refund_amount' => 'Tutar ürün bedelini ve varsa kalan iade edilebilir kargo bedelini aşmamalıdır.']);
                }

                $return->forceFill([
                    'status' => 'refunded', 'refund_minor' => $amount, 'merchandise_minor' => $itemAmount,
                    'refund_reference' => $reference, 'refunded_at' => now(),
                ])->saveOrFail();
                $locked->forceFill(['payment_status' => $refunded + $amount === $locked->total_minor ? 'refunded' : 'part_refunded'])->saveOrFail();
                $this->audit($locked, $return, 'refunded', $actor);
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (OrderReturn::query()->where('refund_reference', $reference)->exists()) {
                throw ValidationException::withMessages(['refund_reference' => 'Bu iade işlem numarası daha önce kullanılmış.']);
            }
            throw $exception;
        }
    }

    private function forOrder(Order $order, OrderReturn $return, string $status): OrderReturn
    {
        $return = $order->returns()->with('item')->where('order_returns.id', $return->id)->firstOrFail();
        if ($return->status !== $status) {
            throw ValidationException::withMessages(['return' => 'İade talebinin durumu bu işleme izin vermiyor.']);
        }

        return $return;
    }

    private function audit(Order $order, OrderReturn $return, string $action, ?int $actor): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $actor,
            'event' => 'order.return.'.$action,
            'context' => json_encode(['order_id' => $order->id, 'return_id' => $return->id], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
