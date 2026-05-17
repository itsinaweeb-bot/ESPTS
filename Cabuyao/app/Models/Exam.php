<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_id',
        'title',
        'description',
        'passing_score',
        'created_by',
        'approved_by',
        'is_approved',
        'time_limit_minutes',
        'max_attempts',
        'randomize_questions',
        'num_random_questions',
        'shuffle_options',
    ];

    protected $casts = [
        'passing_score' => 'integer',
        'is_approved' => 'boolean',
        'time_limit_minutes' => 'integer',
        'max_attempts' => 'integer',
        'randomize_questions' => 'boolean',
        'num_random_questions' => 'integer',
        'shuffle_options' => 'boolean',
    ];

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class)->orderBy('created_at', 'desc');
    }

    public function getLatestAttemptAttribute()
    {
        return $this->attempts()
            ->where('user_id', auth()->id())
            ->latest()
            ->first();
    }

    public function hasPassingAttempt()
    {
        return $this->attempts()
            ->where('user_id', auth()->id())
            ->where('is_passed', true)
            ->exists();
    }

    public function isCompletedBy($user)
    {
        return $this->attempts()
            ->where('user_id', $user->id)
            ->where('is_passed', true)
            ->exists();
    }

    public function calculatePassingScore(): int
    {
        return ceil(($this->passing_score / 100) * $this->questions()->count());
    }
} 