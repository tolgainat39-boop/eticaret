<?php

namespace App\Domain\Catalog;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['file_key', 'alt', 'position'])]
class ProductImage extends Model
{
    public function url(string $slug): string
    {
        return route('catalog.image', [$slug, $this->file_key]);
    }
}
