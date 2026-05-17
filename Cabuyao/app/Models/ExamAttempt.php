<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_id',
        'user_id',
        'score',
        'answers',
        'is_passed'
    ];

    protected $casts = [
        'answers' => 'array',
        'score' => 'integer',
        'is_passed' => 'boolean'
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getScorePercentageAttribute()
    {
        return ($this->score / $this->exam->questions->sum('points')) * 100;
    }
} 