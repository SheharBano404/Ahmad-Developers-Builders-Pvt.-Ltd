<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['slug', 'title', 'category', 'image', 'gallery', 'text', 'position', 'published'])]
class Insight extends Model
{
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'published' => 'boolean',
            'gallery' => 'array',
        ];
    }
}
