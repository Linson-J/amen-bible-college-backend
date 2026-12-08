<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    protected $fillable = [
        'user_id', 'student_code', 'date_of_birth', 'gender', 'address', 'city', 'country',
        'church_name', 'photo_path', 'admin_notes',
    ];

    protected $hidden = ['admin_notes'];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** Every payment row, including auto-created course-fee rows (admin side). */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Only payments the student recorded themselves (what the student app may show). */
    public function submittedPayments(): HasMany
    {
        return $this->hasMany(Payment::class)->where('origin', 'student');
    }
}
