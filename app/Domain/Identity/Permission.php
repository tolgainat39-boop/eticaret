<?php

namespace App\Domain\Identity;

enum Permission: string
{
    case ManageTeam = 'manage-team';
    case ViewStoreSettings = 'view-store-settings';
    case UpdateStoreSettings = 'update-store-settings';
    case ViewCatalog = 'view-catalog';
    case ManageCatalog = 'manage-catalog';
}
