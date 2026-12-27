<?php

namespace App\Domain\GiftCards;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property Carbon|null $expires_at */
#[Hidden(['code_digest'])]
class GiftCard extends Model
{
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
