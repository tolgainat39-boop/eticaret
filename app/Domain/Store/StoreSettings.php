<?php

namespace App\Domain\Store;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'contact_email', 'registration_enabled'])]
class StoreSettings extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['registration_enabled' => 'boolean'];
    }

    public static function current(): self
    {
        return self::query()->findOrFail(1);
    }
}
