<?php

namespace App\Domain\Identity;

enum Permission: string
{
    case ViewOrders = 'view-orders';
    case FulfilOrders = 'fulfil-orders';
    case CollectOrders = 'collect-orders';
    case ManageTeam = 'manage-team';
    case ViewStoreSettings = 'view-store-settings';
    case UpdateStoreSettings = 'update-store-settings';
    case ViewCatalog = 'view-catalog';
    case ManageCustomerGroups = 'manage-customer-groups';
    case ManageCoupons = 'manage-coupons';
    case ManageCatalog = 'manage-catalog';
}
