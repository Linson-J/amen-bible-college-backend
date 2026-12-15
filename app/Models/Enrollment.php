<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enrollment extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'student_id', 'course_id', 'start_date', 'expected_end_date', 'status',
        'agreed_fee', 'currency', 'assigned_by', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'expected_end_date' => 'date',
            'status' => EnrollmentStatus::class,
            'agreed_fee' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * What the student owes and has paid for this course.
     * Only payments the student recorded count; `paid` is approved money, `pending` is waiting for an admin.
     * Nothing is owed until an admin has set an agreed fee.
     *
     * @return array{currency:string,agreed:?string,paid:string,pending:string,balance:?string,outstanding:?string,status:string}
     */
    public function feeSummary(): array
    {
        $sum = fn (array $statuses) => (float) $this->payments()->where('origin', 'student')
            ->whereIn('status', $statuses)->sum('amount');

        $paid = $sum([PaymentStatus::Approved->value]);
        $pending = $sum([PaymentStatus::Submitted->value, PaymentStatus::ReceivedByPastor->value]);
        $agreed = $this->agreed_fee === null ? null : (float) $this->agreed_fee;
        $money = fn (?float $v) => $v === null ? null : number_format($v, 2, '.', '');

        $balance = $agreed === null ? null : max($agreed - $paid, 0);
        $status = match (true) {
            $agreed === null => 'not_set',
            $agreed <= 0 => 'no_fee',
            $paid >= $agreed => 'paid',
            $paid > 0 => 'partial',
            default => 'unpaid',
        };

        return [
            'currency' => $this->currency,
            'agreed' => $money($agreed),
            'paid' => $money($paid),
            'pending' => $money($pending),
            'balance' => $money($balance),
            // what can still be submitted: balance minus money already waiting for approval
            'outstanding' => $money($agreed === null ? null : max($agreed - $paid - $pending, 0)),
            'status' => $status,
        ];
    }
}
