<?php

namespace App\Domain\GiftCards;

use App\Domain\Orders\Order;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GiftCardLedger
{
    /** @return array{card: GiftCard, code: string} */
    public function issue(User $actor, int $amount, ?Carbon $expiresAt = null): array
    {
        if ($amount < 1 || ($expiresAt !== null && ! $expiresAt->isFuture())) {
            throw ValidationException::withMessages(['gift_card' => 'Tutar pozitif, bitiş tarihi gelecekte olmalıdır.']);
        }

        return DB::transaction(function () use ($actor, $amount, $expiresAt) {
            $code = 'HC-'.strtoupper(bin2hex(random_bytes(24)));
            $card = new GiftCard;
            $card->forceFill([
                'code_digest' => hash('sha256', $code),
                'code_suffix' => substr($code, -6),
                'balance_minor' => $amount,
                'expires_at' => $expiresAt,
            ])->saveOrFail();
            $this->record($card, 'issued', $amount, actor: $actor->id);

            return compact('card', 'code');
        }, 3);
    }

    public function findByCode(string $code): ?GiftCard
    {
        $normalized = strtoupper(trim($code));
        if (preg_match('/^HC-[A-F0-9]{48}$/D', $normalized) !== 1) {
            return null;
        }

        return GiftCard::query()->where('code_digest', hash('sha256', $normalized))->first();
    }

    public function available(GiftCard $card): int
    {
        return $card->expires_at !== null && $card->expires_at <= now() ? 0 : $card->balance_minor;
    }

    public function spend(GiftCard $card, Order $order, int $amount): void
    {
        if ($amount < 1) {
            $this->unavailable();
        }

        DB::transaction(function () use ($card, $order, $amount) {
            $target = Order::query()->lockForUpdate()->findOrFail($order->id);
            $locked = GiftCard::query()->lockForUpdate()->findOrFail($card->id);
            $prior = DB::table('gift_card_movements')->where('order_id', $target->id)->where('kind', 'spent')->lockForUpdate()->first();
            if ($prior !== null && $prior->gift_card_id === $locked->id && $prior->delta_minor === -$amount && $target->status !== 'cancelled') {
                return;
            }
            $charge = $target->subtotal_minor - $target->discount_minor + $target->shipping_minor;
            if ($prior !== null || $target->status !== 'received' || $charge < $amount || $this->available($locked) < $amount) {
                $this->unavailable();
            }

            $locked->forceFill(['balance_minor' => $locked->balance_minor - $amount])->saveOrFail();
            $this->record($locked, 'spent', -$amount, $target->id);
        }, 3);
    }

    public function releaseCancelled(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $target = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($target->status !== 'cancelled') {
                return;
            }

            $movements = DB::table('gift_card_movements')->where('order_id', $target->id)->lockForUpdate()->get()->keyBy('kind');
            $spend = $movements->get('spent');
            if ($spend === null || $movements->has('released')) {
                return;
            }

            $card = GiftCard::query()->lockForUpdate()->findOrFail($spend->gift_card_id);
            $amount = -(int) $spend->delta_minor;
            $card->forceFill(['balance_minor' => $card->balance_minor + $amount])->saveOrFail();
            $this->record($card, 'released', $amount, $target->id);
        }, 3);
    }

    private function record(GiftCard $card, string $kind, int $delta, ?string $order = null, ?int $actor = null): void
    {
        DB::table('gift_card_movements')->insert([
            'gift_card_id' => $card->id, 'order_id' => $order, 'actor_id' => $actor, 'kind' => $kind,
            'delta_minor' => $delta, 'balance_minor' => $card->balance_minor, 'created_at' => now(),
        ]);
    }

    private function unavailable(): never
    {
        throw ValidationException::withMessages(['gift_card' => 'Hediye çeki geçerli değil veya bakiyesi yetersiz.']);
    }
}
