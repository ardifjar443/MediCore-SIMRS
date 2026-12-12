<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['medication_id', 'quantity_on_hand', 'minimum_stock', 'updated_at'])]
class InventoryStock extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'quantity_on_hand' => 'decimal:2',
            'minimum_stock' => 'decimal:2',
            'updated_at' => 'datetime',
        ];
    }

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class);
    }
}
