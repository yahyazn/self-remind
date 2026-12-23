<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['user_id', 'date', 'daily_target', 'activity', 'is_done', 'notes'])]
class LifestyleChecklist extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_done' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeBetweenDates($query, Carbon $start, Carbon $end)
    {
        return $query->where('date', '>=', $start->toDateString())
            ->where('date', '<', $end->copy()->addDay()->toDateString());
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->is_done ? 'Sudah dilakukan' : 'Belum dilakukan';
    }
}
