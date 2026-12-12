<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        // shortcut: deny clinician access until encounter assignment checks are implemented.
        return $user->hasRole('Registration Staff')
            && $user->hasPermission('patient_data', 'read');
    }

    public function view(User $user, Patient $patient): bool
    {
        return $user->hasRole('Registration Staff')
            && $user->hasPermission('patient_data', 'read');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Registration Staff')
            && $user->hasPermission('patient_data', 'create');
    }

    public function update(User $user, Patient $patient): bool
    {
        return $user->hasRole('Registration Staff')
            && $user->hasPermission('patient_data', 'update');
    }
}
