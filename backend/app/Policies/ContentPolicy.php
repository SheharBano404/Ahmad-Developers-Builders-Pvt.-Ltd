<?php

namespace App\Policies;

use App\Models\CeoProfile;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->active && $user->hasAnyRole(['super_admin', 'editor']);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->viewAny($user) && ! ($record instanceof CeoProfile || $record instanceof SiteSetting);
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->viewAny($user);
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }
}
