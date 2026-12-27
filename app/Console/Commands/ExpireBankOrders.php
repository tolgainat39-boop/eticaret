<?php

namespace App\Console\Commands;

use App\Domain\GiftCards\GiftCardLedger;
use App\Domain\Orders\Order;
use App\Domain\Orders\PaymentMethod;
use App\Domain\Orders\ReleaseOrderStock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireBankOrders extends Command
{
    protected $signature = 'orders:expire-bank-transfers';

    protected $description = 'Release stock reserved for unpaid, expired bank transfer orders and restore gift card balances';

    public function handle(ReleaseOrderStock $stock, GiftCardLedger $giftCards): int
    {
        $count = 0;
        Order::query()->where('payment_method', PaymentMethod::BankTransfer->value)
            ->where('payment_status', 'pending')->where('payment_expires_at', '<=', now())
            ->select('id')->chunkById(100, function ($orders) use ($stock, $giftCards, &$count) {
                foreach ($orders as $candidate) {
                    $expired = DB::transaction(function () use ($candidate, $stock, $giftCards) {
                        $order = Order::query()->lockForUpdate()->findOrFail($candidate->id);
                        if (! $order->canCancel() || $order->payment_expires_at === null || $order->payment_expires_at->isFuture()) {
                            return false;
                        }

                        $stock->execute($order);
                        $order->forceFill(['status' => 'cancelled', 'shipping_status' => 'cancelled', 'payment_status' => 'expired'])->saveOrFail();
                        $giftCards->releaseCancelled($order);

                        return true;
                    }, 3);
                    $count += (int) $expired;
                }
            });
        $this->info("Expired bank transfers: {$count}");

        return self::SUCCESS;
    }
}
