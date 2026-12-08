<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SalesOrder extends Model
{
    protected $fillable = [
        'order_number',
        'trace_code',
        'customer_id',
        'customer_name',
        'customer_phone',
        'delivery_address',
        'status',
        'total_amount',
        'placed_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'placed_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(SalesInvoice::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(SalesOrderStatusHistory::class)->latest();
    }

    public function maskedCustomerName(): string
    {
        return collect(preg_split('/\s+/u', trim($this->customer_name)) ?: [])
            ->filter()
            ->map(function (string $part): string {
                $characters = preg_split('//u', $part, -1, PREG_SPLIT_NO_EMPTY) ?: [];

                return ($characters[0] ?? '').str_repeat('*', max(count($characters) - 1, 2));
            })
            ->implode(' ');
    }
}
