<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'name', 'title', 'photo', 'gallery', 'message', 'teaser'])]
class CeoProfile extends Model
{
    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'message' => 'array',
        ];
    }
}
