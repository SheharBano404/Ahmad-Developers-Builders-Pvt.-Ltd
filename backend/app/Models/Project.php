<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['slug', 'name', 'tag', 'location', 'short', 'description', 'image', 'images', 'details', 'published', 'position'])]
class Project extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'details' => 'array',
            'published' => 'boolean',
            'position' => 'integer',
        ];
    }
}
