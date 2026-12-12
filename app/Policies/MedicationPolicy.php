<?php

namespace App\Policies;

use App\Models\Medication;
use App\Models\User;

class MedicationPolicy
{
    public function viewAny(User $user): bool
    {
        return ($user->hasRole('Pharmacist') && $user->hasPermission('medication', 'read'))
            || ($user->hasRole('Doctor') && $user->hasPermission('medication', 'read'));
    }

    public function view(User $user, Medication $medication): bool
    {
        return ($user->hasRole('Pharmacist') && $user->hasPermission('medication', 'read'))
            || ($user->hasRole('Doctor')
                && $user->hasPermission('medication', 'read')
                && $medication->is_active);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Pharmacist')
            && $user->hasPermission('medication', 'create');
    }

    public function update(User $user, Medication $medication): bool
    {
        return $user->hasRole('Pharmacist')
            && $user->hasPermission('medication', 'update');
    }

    public function viewInventory(User $user): bool
    {
        return $user->hasRole('Pharmacist')
            && $user->hasPermission('inventory', 'read');
    }

    public function stockIn(User $user): bool
    {
        return $user->hasRole('Pharmacist')
            && $user->hasPermission('inventory', 'update');
    }

    public function viewStockMovements(User $user): bool
    {
        return $this->viewInventory($user);
    }
}
