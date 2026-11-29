<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'email', 'source', 'property_id', 'project_id', 'budget_pkr', 'assignee_id', 'next_follow_up', 'stage', 'query_status', 'lost_reason'])]
class Lead extends Model
{
    public const STAGES = [
        'new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified',
        'site_visit' => 'Site visit', 'negotiation' => 'Negotiation', 'won' => 'Won', 'lost' => 'Lost',
    ];

    public const SOURCES = [
        'website' => 'Website', 'phone' => 'Phone', 'whatsapp' => 'WhatsApp',
        'walk_in' => 'Walk-in', 'referral' => 'Referral',
    ];

    public const QUERY_STATUSES = [
        'open' => 'Open', 'waiting_on_customer' => 'Waiting on customer', 'resolved' => 'Resolved',
    ];

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->can('manage', self::class)) {
            return $query;
        }

        return $user->can('viewAny', self::class)
            ? $query->where('assignee_id', $user->id)
            : $query->whereRaw('1 = 0');
    }

    public function scopePendingFollowUp(Builder $query): Builder
    {
        return $query->whereNotIn('stage', ['won', 'lost'])->whereNotNull('next_follow_up');
    }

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
