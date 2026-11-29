<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->active && $user->hasAnyRole(['super_admin', 'sales_manager', 'sales']);
    }

    public function view(User $user, Lead $lead): bool
    {
        return $this->viewAny($user) && ($this->manage($user) || $lead->assignee_id === $user->id);
    }

    public function update(User $user, Lead $lead): bool
    {
        return $this->view($user, $lead);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function manage(User $user): bool
    {
        return $user->active && $user->hasAnyRole(['super_admin', 'sales_manager']);
    }
}
