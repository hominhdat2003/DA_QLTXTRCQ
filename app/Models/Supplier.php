<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use HasFactory;

    public const TYPE_OPERATIONAL = 'operational';

    public const TYPE_PUBLIC_REFERENCE = 'public_reference';

    public const TYPE_DEMO = 'demo';

    protected $attributes = ['record_type' => self::TYPE_OPERATIONAL];

    protected $fillable = ['name', 'phone', 'email', 'address', 'notes', 'record_type'];

    public function getSourceUrlAttribute(): ?string
    {
        if (! preg_match('~https?://[^\s;]+~', (string) $this->notes, $matches)) {
            return null;
        }

        return rtrim($matches[0], '.,;');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
