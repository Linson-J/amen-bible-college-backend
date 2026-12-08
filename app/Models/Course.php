<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\DurationUnit;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'title', 'short_description', 'description', 'duration_value', 'duration_unit',
        'fee_amount', 'fee_currency', 'thumbnail_path', 'eligibility', 'status', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'duration_unit' => DurationUnit::class,
            'status' => CourseStatus::class,
            'duration_value' => 'integer',
            'fee_amount' => 'decimal:2',
        ];
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('sort_order');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', CourseStatus::Published->value);
    }

    public function durationLabel(): string
    {
        return $this->duration_unit->label($this->duration_value);
    }
}
