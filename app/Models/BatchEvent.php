<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchEvent extends Model
{
    public const STAGES = [
        'harvest' => 'Thu hoạch',
        'quality_check' => 'Kiểm tra chất lượng',
        'packaging' => 'Đóng gói',
        'dispatch' => 'Xuất vận chuyển',
        'receiving' => 'Tiếp nhận tại cửa hàng',
        'other' => 'Cập nhật hành trình',
    ];

    protected $fillable = [
        'batch_id',
        'user_id',
        'event_type',
        'event_at',
        'location',
        'details',
        'reference_code',
        'is_public',
        'previous_hash',
        'event_hash',
    ];

    protected function casts(): array
    {
        return [
            'event_at' => 'datetime',
            'is_public' => 'boolean',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stageLabel(): string
    {
        return self::STAGES[$this->event_type] ?? self::STAGES['other'];
    }
}
