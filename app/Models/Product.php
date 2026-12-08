<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['sku', 'name', 'category', 'unit', 'sale_price', 'description', 'image_path', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sale_price' => 'decimal:2',
        ];
    }

    public function getIllustrationKeyAttribute(): string
    {
        $name = Str::ascii(Str::lower($this->name));

        foreach ([
            'onion' => ['hanh tay'],
            'potato' => ['khoai tay'],
            'carrot' => ['ca rot'],
            'cucumber' => ['dua leo'],
            'broccoli' => ['bong cai xanh'],
            'lettuce' => ['xa lach'],
            'sweet-potato' => ['khoai lang'],
            'bell-pepper' => ['ot chuong'],
            'garlic' => ['toi'],
            'banana' => ['chuoi'],
            'orange' => ['cam'],
            'mango' => ['xoai'],
            'apple' => ['tao'],
            'tomato' => ['ca chua'],
            'strawberry' => ['dau tay'],
        ] as $illustration => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($name, $keyword)) {
                    return $illustration;
                }
            }
        }

        return $this->category === 'Trái cây' ? 'apple' : 'lettuce';
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function availableBatches(): HasMany
    {
        return $this->batches()
            ->where('remaining_quantity', '>', 0)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhereDate('expires_at', '>=', today()));
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function salesOrderItems(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    public function getStockAttribute(): float
    {
        return (float) $this->batches()->sum('remaining_quantity');
    }
}
