<?php

namespace App\Policies;

use App\Models\Enquiry;
use App\Models\User;

class EnquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->active && $user->hasAnyRole(['super_admin', 'sales_manager']);
    }

    public function view(User $user, Enquiry $enquiry): bool
    {
        return $this->viewAny($user);
    }
}
