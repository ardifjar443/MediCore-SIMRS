<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'consultation_fee', 'is_active'])]
class Clinic extends Model
{
    protected function casts(): array
    {
        return [
            'consultation_fee' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function doctorSchedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class);
    }
}
