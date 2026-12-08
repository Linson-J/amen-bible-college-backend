<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Insert-only: history rows can never be updated or deleted. */
class PaymentStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['payment_id', 'from_status', 'to_status', 'reason', 'changed_by', 'ip'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Payment status history is immutable.'));
        static::deleting(fn () => throw new \LogicException('Payment status history is immutable.'));
    }

    protected function casts(): array
    {
        return [
            'from_status' => PaymentStatus::class,
            'to_status' => PaymentStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
