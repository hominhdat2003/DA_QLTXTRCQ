<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'trace_code',
        'event_chain_head',
        'product_id',
        'invoice_item_id',
        'origin',
        'harvested_at',
        'expires_at',
        'certification',
        'quantity',
        'remaining_quantity',
    ];

    protected function casts(): array
    {
        return [
            'harvested_at' => 'date',
            'expires_at' => 'date',
            'quantity' => 'decimal:3',
            'remaining_quantity' => 'decimal:3',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(BatchEvent::class)->orderBy('event_at')->orderBy('id');
    }

    public function inventoryAdjustments(): HasMany
    {
        return $this->hasMany(BatchInventoryAdjustment::class)->latest();
    }

    public function salesAllocations(): HasMany
    {
        return $this->hasMany(SalesOrderBatchAllocation::class);
    }
}
