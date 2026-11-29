<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->active && $actor->hasRole('super_admin');
    }

    public function view(User $actor, User $record): bool
    {
        return $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, User $record): bool
    {
        return $this->viewAny($actor);
    }
}
