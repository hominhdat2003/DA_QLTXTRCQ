<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchInventoryAdjustment extends Model
{
    protected $fillable = ['batch_id', 'user_id', 'quantity_delta', 'reason'];

    protected function casts(): array
    {
        return ['quantity_delta' => 'decimal:3'];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
