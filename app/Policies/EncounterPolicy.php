<?php

namespace App\Policies;

use App\Models\Encounter;
use App\Models\User;

class EncounterPolicy
{
    public function viewAny(User $user): bool
    {
        return ($user->hasRole('Registration Staff') && $user->hasPermission('encounter', 'read'))
            || ($user->hasRole('Nurse') && $user->hasPermission('encounter', 'read'))
            || ($user->hasRole('Doctor')
                && $user->hasPermission('encounter', 'read')
                && $user->doctorProfile()->where('is_active', true)->exists());
    }

    public function view(User $user, Encounter $encounter): bool
    {
        return ($user->hasRole('Registration Staff') && $user->hasPermission('encounter', 'read'))
            || $this->assignedDoctor($user, $encounter)
            || $this->activeAssignedNurse($user, $encounter);
    }

    public function viewVitalSigns(User $user, Encounter $encounter): bool
    {
        return ($this->assignedDoctor($user, $encounter) && $user->hasPermission('vital_signs', 'read'))
            || ($this->activeAssignedNurse($user, $encounter) && $user->hasPermission('vital_signs', 'read'));
    }

    public function viewNursingNotes(User $user, Encounter $encounter): bool
    {
        return ($this->assignedDoctor($user, $encounter) && $user->hasPermission('nursing_notes', 'read'))
            || ($this->activeAssignedNurse($user, $encounter) && $user->hasPermission('nursing_notes', 'read'));
    }

    public function recordVitalSigns(User $user, Encounter $encounter): bool
    {
        return $user->hasRole('Nurse')
            && $user->hasPermission('vital_signs', 'create')
            && $encounter->nurse_id === $user->id;
    }

    public function recordNursingNote(User $user, Encounter $encounter): bool
    {
        return $user->hasRole('Nurse')
            && $user->hasPermission('nursing_notes', 'create')
            && $encounter->nurse_id === $user->id;
    }

    public function createPrescription(User $user, Encounter $encounter): bool
    {
        return $user->hasRole('Doctor')
            && $user->hasPermission('prescription', 'create')
            && $this->assignedDoctor($user, $encounter);
    }

    private function assignedDoctor(User $user, Encounter $encounter): bool
    {
        return $user->hasRole('Doctor')
            && $user->hasPermission('encounter', 'read')
            && $user->doctorProfile()
                ->whereKey($encounter->doctor_id)
                ->where('is_active', true)
                ->exists();
    }

    private function activeAssignedNurse(User $user, Encounter $encounter): bool
    {
        return $user->hasRole('Nurse')
            && $user->hasPermission('encounter', 'read')
            && $encounter->nurse_id === $user->id
            && $encounter->status !== 'COMPLETED';
    }
}
