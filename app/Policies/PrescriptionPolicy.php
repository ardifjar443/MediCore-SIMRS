<?php

namespace App\Policies;

use App\Models\Encounter;
use App\Models\Prescription;
use App\Models\User;

class PrescriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return ($user->hasRole('Doctor')
                && $user->hasPermission('prescription', 'read')
                && $user->doctorProfile()->where('is_active', true)->exists())
            || ($user->hasRole('Pharmacist')
                && $user->hasPermission('prescription', 'read'));
    }

    public function view(User $user, Prescription $prescription): bool
    {
        return ($this->assignedDoctor($user, $prescription->encounter)
                && $user->hasPermission('prescription', 'read'))
            || ($user->hasRole('Pharmacist')
                && $user->hasPermission('prescription', 'read')
                && in_array($prescription->status, ['FINALIZED', 'DISPENSED'], true));
    }

    public function update(User $user, Prescription $prescription): bool
    {
        return $this->prescribingDoctor($user, $prescription)
            && $user->hasPermission('prescription', 'update');
    }

    public function finalize(User $user, Prescription $prescription): bool
    {
        return $this->update($user, $prescription);
    }

    public function cancel(User $user, Prescription $prescription): bool
    {
        return $this->prescribingDoctor($user, $prescription)
            && $user->hasPermission('prescription', 'update');
    }

    public function dispense(User $user, Prescription $prescription): bool
    {
        return $user->hasRole('Pharmacist')
            && $user->hasPermission('prescription', 'read')
            && $user->hasPermission('inventory', 'update');
    }

    private function prescribingDoctor(User $user, Prescription $prescription): bool
    {
        return $prescription->prescribed_by === $user->id
            && $this->assignedDoctor($user, $prescription->encounter);
    }

    private function assignedDoctor(User $user, Encounter $encounter): bool
    {
        return $user->hasRole('Doctor')
            && $user->doctorProfile()
                ->whereKey($encounter->doctor_id)
                ->where('is_active', true)
                ->exists();
    }
}
