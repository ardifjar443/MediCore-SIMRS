<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('users', 'read');
    }

    public function view(User $user, User $target): bool
    {
        return $user->hasPermission('users', 'read');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('users', 'create');
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasPermission('users', 'update');
    }
}
