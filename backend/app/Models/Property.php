<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['slug', 'ref', 'name', 'location', 'category', 'status', 'description', 'project_id', 'price_pkr', 'featured', 'is_sample', 'published', 'position', 'specs', 'images', 'videos'])]
class Property extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'price_pkr' => 'integer',
            'featured' => 'boolean',
            'is_sample' => 'boolean',
            'published' => 'boolean',
            'position' => 'integer',
            'specs' => 'array',
            'images' => 'array',
            'videos' => 'array',
        ];
    }

    public function project(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
