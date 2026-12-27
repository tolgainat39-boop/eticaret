<?php

namespace App\Domain\Store;

use App\Domain\Orders\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/** @property array{bank: string, beneficiary: string, iban: string}|null $bank_account */
#[Fillable([
    'name', 'contact_email', 'registration_enabled', 'site_title', 'tagline', 'announcement',
    'intro', 'company_name', 'contact_phone', 'company_address', 'tax_office', 'tax_number', 'color_palette',
    'shipping_policy', 'returns_policy', 'privacy_policy', 'sales_policy',
])]
#[Hidden(['bank_account'])]
class StoreSettings extends Model
{
    public const POLICIES = [
        'teslimat' => ['field' => 'shipping_policy', 'title' => 'Teslimat koşulları'],
        'iade' => ['field' => 'returns_policy', 'title' => 'İade koşulları'],
        'satis' => ['field' => 'sales_policy', 'title' => 'Mesafeli satış koşulları'],
        'gizlilik' => ['field' => 'privacy_policy', 'title' => 'Gizlilik bildirimi'],
    ];

    public const PALETTES = [
        'ocean' => 'Okyanus',
        'orchid' => 'Orkide',
        'citrus' => 'Narenciye',
    ];

    public function checkoutEnabled(): bool
    {
        return $this->paymentMethods() !== [];
    }

    /** @return array<string, string> */
    public function paymentMethods(): array
    {
        if (! $this->hasCheckoutPolicies()) {
            return [];
        }
        $methods = [];
        if ($this->cash_on_delivery_enabled) {
            $methods[PaymentMethod::CashOnDelivery->value] = PaymentMethod::CashOnDelivery->label();
        }
        if ($this->bank_transfer_enabled && $this->bank_account !== null) {
            $methods[PaymentMethod::BankTransfer->value] = PaymentMethod::BankTransfer->label();
        }

        return $methods;
    }

    public function shippingForSubtotal(int $subtotal): int
    {
        if ($this->free_shipping_minor !== null && $subtotal >= $this->free_shipping_minor) {
            return 0;
        }

        return $this->shipping_fee_minor;
    }

    public function hasCheckoutPolicies(): bool
    {
        return filled($this->company_name) && filled($this->company_address)
            && filled($this->contact_email) && filled($this->shipping_policy)
            && filled($this->returns_policy) && filled($this->sales_policy) && filled($this->privacy_policy);
    }

    public function pageTitle(string $page): string
    {
        $siteTitle = $this->site_title ?: $this->name;

        return $page === $siteTitle || $page === $this->name ? $siteTitle : "$page | $siteTitle";
    }

    public function logoUrl(): ?string
    {
        return $this->logo_key ? route('store.brand', ['kind' => 'logo', 'key' => $this->logo_key]) : null;
    }

    public function faviconUrl(): ?string
    {
        return $this->favicon_key ? route('store.brand', ['kind' => 'favicon', 'key' => $this->favicon_key]) : null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['registration_enabled' => 'boolean', 'cash_on_delivery_enabled' => 'boolean', 'bank_transfer_enabled' => 'boolean', 'bank_account' => 'encrypted:array'];
    }

    public static function current(): self
    {
        return self::query()->findOrFail(1);
    }
}
