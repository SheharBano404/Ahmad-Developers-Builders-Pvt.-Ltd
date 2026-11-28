<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'email', 'source', 'property_id', 'project_id', 'budget_pkr', 'assignee_id', 'next_follow_up', 'stage', 'query_status', 'lost_reason'])]
class Lead extends Model
{
    protected $attributes = ['stage' => 'new', 'query_status' => 'open'];

    protected function casts(): array
    {
        return ['budget_pkr' => 'integer', 'next_follow_up' => 'date'];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(LeadEvent::class);
    }
}
