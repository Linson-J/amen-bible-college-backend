<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRoute;
use App\Enums\PaymentStatus;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'student_id', 'enrollment_id', 'pastor_name', 'origin', 'route', 'amount', 'currency', 'method',
        'reference', 'upi_id', 'bank_name', 'account_holder', 'account_last4', 'paid_on', 'student_note', 'status', 'rejection_reason', 'admin_note',
        'status_changed_by', 'status_changed_at', 'resubmission_of_id', 'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'route' => PaymentRoute::class,
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'paid_on' => 'date',
            'status_changed_at' => 'datetime',
        ];
    }

    /** True for the course-fee row created automatically when an admin assigns a course. */
    public function isCourseFee(): bool
    {
        return $this->origin === 'enrollment';
    }

    public function routeTone(): string
    {
        return $this->isCourseFee() ? '' : ($this->route?->tone() ?? '');
    }

    public function routeLabel(): string
    {
        if ($this->isCourseFee()) {
            return 'Course fee';
        }

        $label = $this->route?->label() ?? '—';

        return $this->route === PaymentRoute::Pastor && $this->pastor_name
            ? $label.' · '.$this->pastor_name
            : $label;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PaymentStatusHistory::class)->orderBy('id');
    }
}
