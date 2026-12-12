<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'registration_id',
    'queue_number',
    'queue_date',
    'clinic_id',
    'status',
    'called_at',
    'served_at',
    'skipped_at',
    'reactivated_at',
    'reactivated_by',
    'reactivation_reason',
    'completed_at',
    'managed_by',
])]
class Queue extends Model
{
    protected function casts(): array
    {
        return [
            'queue_date' => 'date',
            'called_at' => 'datetime',
            'served_at' => 'datetime',
            'skipped_at' => 'datetime',
            'reactivated_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function managedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'managed_by');
    }
}
