<?php

namespace App\Console\Commands;

use App\Domain\Orders\Order;
use App\Domain\Orders\PaymentMethod;
use App\Domain\Orders\ReleaseOrderStock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireBankOrders extends Command
{
    protected $signature = 'orders:expire-bank-transfers';

    protected $description = 'Release stock reserved for unpaid, expired bank transfer orders';

    public function handle(ReleaseOrderStock $stock): int
    {
        $count = 0;
        Order::query()->where('payment_method', PaymentMethod::BankTransfer->value)
            ->where('payment_status', 'pending')->where('payment_expires_at', '<=', now())
            ->select('id')->chunkById(100, function ($orders) use ($stock, &$count) {
                foreach ($orders as $candidate) {
                    $expired = DB::transaction(function () use ($candidate, $stock) {
                        $order = Order::query()->lockForUpdate()->findOrFail($candidate->id);
                        if (! $order->canCancel() || $order->payment_expires_at === null || $order->payment_expires_at->isFuture()) {
                            return false;
                        }

                        $stock->execute($order);
                        $order->forceFill(['status' => 'cancelled', 'shipping_status' => 'cancelled', 'payment_status' => 'expired'])->saveOrFail();

                        return true;
                    }, 3);
                    $count += (int) $expired;
                }
            });
        $this->info("Expired bank transfers: {$count}");

        return self::SUCCESS;
    }
}
