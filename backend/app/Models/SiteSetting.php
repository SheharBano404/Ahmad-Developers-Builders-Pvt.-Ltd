<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'content'])]
class SiteSetting extends Model
{
    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }
}
