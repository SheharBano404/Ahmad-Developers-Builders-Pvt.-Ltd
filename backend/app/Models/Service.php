<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['slug', 'title', 'description', 'image', 'position', 'published'])]
class Service extends Model
{
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'published' => 'boolean',
        ];
    }
}
