<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class OutpatientAssignments
{
    public function ensureActiveDoctor(?int $doctorId): void
    {
        if ($doctorId === null) {
            return;
        }

        $isValid = Doctor::query()
            ->whereKey($doctorId)
            ->where('is_active', true)
            ->whereHas('user', fn ($query) => $query
                ->where('is_active', true)
                ->whereHas('roles', fn ($roles) => $roles->where('name', 'Doctor')))
            ->exists();

        if (! $isValid) {
            throw ValidationException::withMessages([
                'doctor_id' => 'Dokter harus memiliki profil aktif dan akun aktif ber-role Doctor.',
            ]);
        }
    }

    public function ensureActiveNurse(?int $nurseId): void
    {
        if ($nurseId === null) {
            return;
        }

        $isValid = User::query()
            ->whereKey($nurseId)
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', 'Nurse'))
            ->exists();

        if (! $isValid) {
            throw ValidationException::withMessages([
                'nurse_id' => 'Perawat harus merupakan pengguna aktif ber-role Nurse.',
            ]);
        }
    }
}
