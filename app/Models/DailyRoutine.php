<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'title',
    'category',
    'start_time',
    'end_time',
    'days_of_week',
    'reminder_minutes_before',
    'is_active',
    'sort_order',
    'source_file',
])]
class DailyRoutine extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'kesehatan' => 'Kesehatan',
        'akademik' => 'Akademik',
        'sosial' => 'Sosial',
        'lainnya' => 'Lainnya',
    ];

    protected function casts(): array
    {
        return [
            'days_of_week' => 'array',
            'reminder_minutes_before' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->user_id === $user->id;
    }

    public function appliesOn(int $dayOfWeek): bool
    {
        if (blank($this->days_of_week)) {
            return true;
        }

        return in_array($dayOfWeek, array_map('intval', $this->days_of_week), true);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Lainnya';
    }

    public function getTimeRangeAttribute(): string
    {
        $start = substr($this->start_time, 0, 5);
        $end = $this->end_time ? substr($this->end_time, 0, 5) : null;

        return $end ? "{$start} - {$end}" : $start;
    }
}
