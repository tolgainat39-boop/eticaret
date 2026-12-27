<?php

namespace App\Domain\Catalog;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'parent_id'])]
class Category extends Model {}
