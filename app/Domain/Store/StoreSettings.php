<?php

namespace App\Domain\Store;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name', 'contact_email', 'registration_enabled', 'site_title', 'tagline', 'announcement',
    'intro', 'company_name', 'contact_phone', 'company_address', 'tax_office', 'tax_number', 'color_palette',
    'shipping_policy', 'returns_policy', 'privacy_policy', 'sales_policy',
])]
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
        return $this->cash_on_delivery_enabled && $this->hasCheckoutPolicies();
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
        return ['registration_enabled' => 'boolean', 'cash_on_delivery_enabled' => 'boolean'];
    }

    public static function current(): self
    {
        return self::query()->findOrFail(1);
    }
}
