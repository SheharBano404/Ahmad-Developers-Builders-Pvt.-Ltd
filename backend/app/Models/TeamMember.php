<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['slug', 'name', 'role', 'photo', 'caption', 'position', 'visible'])]
class TeamMember extends Model
{
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'visible' => 'boolean',
        ];
    }
}
