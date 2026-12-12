<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('Registration Staff')
            && $user->hasPermission('appointments', 'read');
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Registration Staff')
            && $user->hasPermission('appointments', 'create');
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $user->hasRole('Registration Staff')
            && $user->hasPermission('appointments', 'update');
    }

    public function markNoShow(User $user, Appointment $appointment): bool
    {
        return false;
    }
}
