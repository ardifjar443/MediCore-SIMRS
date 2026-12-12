<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'patient_id',
    'appointment_id',
    'registration_number',
    'registration_date',
    'clinic_id',
    'doctor_id',
    'payment_category',
    'registration_status',
    'registered_by',
])]
class Registration extends Model
{
    protected function casts(): array
    {
        return ['registration_date' => 'date'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function queue(): HasOne
    {
        return $this->hasOne(Queue::class);
    }

    public function encounter(): HasOne
    {
        return $this->hasOne(Encounter::class);
    }
}
