<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'encounter_id',
    'recorded_by',
    'systolic_pressure',
    'diastolic_pressure',
    'heart_rate',
    'body_temperature',
    'respiratory_rate',
    'oxygen_saturation',
    'weight',
    'height',
    'recorded_at',
])]
class VitalSign extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'systolic_pressure' => 'decimal:2',
            'diastolic_pressure' => 'decimal:2',
            'heart_rate' => 'decimal:2',
            'body_temperature' => 'decimal:2',
            'respiratory_rate' => 'decimal:2',
            'oxygen_saturation' => 'decimal:2',
            'weight' => 'decimal:2',
            'height' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
