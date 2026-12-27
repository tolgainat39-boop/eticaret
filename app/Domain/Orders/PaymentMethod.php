<?php

namespace App\Domain\Orders;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cash_on_delivery';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::CashOnDelivery => 'Kapıda ödeme',
            self::BankTransfer => 'Havale / EFT',
        };
    }
}
