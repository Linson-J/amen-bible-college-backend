<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    use HasUuid;

    protected $fillable = [
        'title', 'body', 'image_path', 'audience', 'course_id', 'publish_at', 'is_published', 'created_by',
    ];

    protected function casts(): array
    {
        return ['publish_at' => 'datetime', 'is_published' => 'boolean'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
