<?php

namespace App\Domain\Identity;

enum Role: string
{
    case Customer = 'customer';
    case Owner = 'owner';
    case Administrator = 'administrator';
    case Catalog = 'catalog';
    case Orders = 'orders';
    case Finance = 'finance';
    case Support = 'support';
    case Marketing = 'marketing';
    case ReadOnly = 'read_only';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Müşteri',
            self::Owner => 'Sahip',
            self::Administrator => 'Yönetici',
            self::Catalog => 'Katalog',
            self::Orders => 'Sipariş',
            self::Finance => 'Finans',
            self::Support => 'Destek',
            self::Marketing => 'Pazarlama',
            self::ReadOnly => 'Salt okunur',
        };
    }

    public function allows(Permission $permission): bool
    {
        return match ($permission) {
            Permission::ViewOrders => in_array($this, [self::Owner, self::Administrator, self::Orders, self::Finance], true),
            Permission::FulfilOrders => in_array($this, [self::Owner, self::Administrator, self::Orders], true),
            Permission::CollectOrders => in_array($this, [self::Owner, self::Finance], true),
            Permission::ManageTeam => $this === self::Owner,
            Permission::ViewStoreSettings => in_array($this, [self::Owner, self::Administrator, self::ReadOnly], true),
            Permission::UpdateStoreSettings => in_array($this, [self::Owner, self::Administrator], true),
            Permission::ViewCatalog => in_array($this, [self::Owner, self::Administrator, self::Catalog, self::ReadOnly], true),
            Permission::ManageCoupons, Permission::ManageCustomerGroups => in_array($this, [self::Owner, self::Administrator, self::Marketing], true),
            Permission::ManageCatalog => in_array($this, [self::Owner, self::Administrator, self::Catalog], true),
        };
    }

    /** @return list<self> */
    public static function assignable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $role) => $role !== self::Owner));
    }
}
