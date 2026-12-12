<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('Registration Staff')
            && $user->hasPermission('encounter', 'read');
    }

    public function view(User $user, Registration $registration): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Registration Staff')
            && $user->hasPermission('encounter', 'create');
    }
}
