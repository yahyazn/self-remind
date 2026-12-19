<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'school_class_id', 'subject_id', 'created_by', 'title', 'description', 'due_at'])]
class Task extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completions(): HasMany
    {
        return $this->hasMany(TaskCompletion::class);
    }

    public function scopeForClass($query, ?int $classId)
    {
        return $query->where('school_class_id', $classId);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('due_at', '>=', now())->orderBy('due_at');
    }

    public function scopeVisibleTo($query, User $user)
    {
        return $query->where(function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhere(function ($query) use ($user) {
                    $query->whereNull('user_id');

                    if ($user->school_class_id !== null) {
                        $query->where('school_class_id', $user->school_class_id);
                    } else {
                        $query->whereRaw('1 = 0');
                    }
                });
        });
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id !== null && (int) $this->user_id === $user->id;
    }

    public function isCompletedBy(User $user): bool
    {
        if ($this->relationLoaded('completions')) {
            return $this->completions->contains('user_id', $user->id);
        }

        return $this->completions()->where('user_id', $user->id)->exists();
    }

    public function isOverdue(): bool
    {
        return $this->due_at->isPast();
    }

    public function completionFor(User $user): ?TaskCompletion
    {
        return $this->completions()->where('user_id', $user->id)->first();
    }
}
