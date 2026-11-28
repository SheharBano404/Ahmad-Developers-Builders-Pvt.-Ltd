<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;

class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->active && $user->hasRole('super_admin');
    }

    public function view(User $user, Activity $activity): bool
    {
        return $this->viewAny($user);
    }
}
