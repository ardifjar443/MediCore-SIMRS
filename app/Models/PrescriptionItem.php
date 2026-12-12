<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'prescription_id',
    'medication_id',
    'quantity',
    'dosage_instruction',
    'frequency',
    'duration_days',
    'notes',
])]
class PrescriptionItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'duration_days' => 'integer',
        ];
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class);
    }
}
