<?php

namespace App\Domain\Orders;

use App\Domain\Catalog\Variant;
use Illuminate\Support\Facades\DB;

class ReleaseOrderStock
{
    /**
     * Call within the transaction that locks and transitions the order.
     */
    public function execute(Order $order, ?int $actorId = null): void
    {
        foreach ($order->items()->orderBy('variant_id')->get() as $item) {
            $variant = Variant::query()->lockForUpdate()->findOrFail($item->variant_id);
            $previous = $variant->stock;
            $variant->stock += $item->quantity;
            $variant->saveOrFail();
            DB::table('stock_movements')->insert([
                'variant_id' => $variant->id, 'user_id' => $actorId,
                'previous_stock' => $previous, 'new_stock' => $variant->stock, 'created_at' => now(),
            ]);
        }
    }
}
