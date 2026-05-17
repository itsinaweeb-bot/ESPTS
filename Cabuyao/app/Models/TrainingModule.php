<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingModule extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_id',
        'title',
        'description',
        'content',
        'duration',
        'order',
        'is_priority',
        'exam_id',
        'has_exam',
        'module_content_type',
        'has_exercise',
        'video_link',
        'video_viewable',
        'video_downloadable',
        'is_completed',
        'is_current',
        'time_spent',
        'completed_by',
        'completed_at',
        'module_type',
        'difficulty_level',
        'learning_objectives',
        'prerequisites',
        'tags',
        'thumbnail_path',
        'completion_criteria',
        'has_discussion',
        'has_poll',
        'min_completion_time',
        'max_completion_time'
    ];

    protected $casts = [
        'has_exam' => 'boolean',
        'has_exercise' => 'boolean',
        'video_viewable' => 'boolean',
        'video_downloadable' => 'boolean',
        'is_completed' => 'boolean',
        'is_current' => 'boolean',
        'has_discussion' => 'boolean',
        'has_poll' => 'boolean',
        'time_spent' => 'integer',
        'duration' => 'integer',
        'order' => 'integer',
        'is_priority' => 'boolean',
        'min_completion_time' => 'integer',
        'max_completion_time' => 'integer',
        'learning_objectives' => 'array',
        'prerequisites' => 'array',
        'tags' => 'array',
        'completed_at' => 'datetime'
    ];

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    // Temporary compatibility methods for quiz functionality (to be removed)
    public function quizQuestions()
    {
        return $this->hasMany(\App\Models\ModuleQuizQuestion::class, 'module_id');
    }

    public function quizAttempts()
    {
        return $this->hasMany(\App\Models\ModuleQuizAttempt::class, 'module_id');
    }

    public function materials()
    {
        return $this->hasMany(TrainingMaterial::class, 'module_id');
    }

    public function getLatestExamAttemptAttribute()
    {
        if (!$this->exam) {
            return null;
        }
        
        return $this->exam->attempts()
            ->where('user_id', auth()->id())
            ->latest()
            ->first();
    }

    public function getExamProgressAttribute()
    {
        if (!$this->has_exam || !$this->exam) {
            return 0;
        }

        $attempt = $this->exam->attempts()
            ->where('user_id', auth()->id())
            ->latest()
            ->first();

        if (!$attempt) {
            return 0;
        }

        return $attempt->is_passed ? 100 : 0;
    }

    public function completions()
    {
        return $this->hasMany(\App\Models\ModuleCompletion::class, 'module_id');
    }

    public function isCompletedByUser($userId)
    {
        return $this->completions()->where('user_id', $userId)->exists();
    }

    public function getCompletionDate($userId)
    {
        $completion = $this->completions()->where('user_id', $userId)->first();
        return $completion ? $completion->created_at : null;
    }

    public function getCompletionBadgeAttribute()
    {
        $userId = auth()->id();
        if (!$userId) {
            return [
                'text' => 'Not Available',
                'class' => 'badge-secondary',
                'icon' => 'lock'
            ];
        }

        $isCompleted = $this->isCompletedByUser($userId);
        
        if ($isCompleted) {
            return [
                'text' => 'Completed',
                'class' => 'badge-success',
                'icon' => 'check-circle'
            ];
        } else {
            return [
                'text' => 'Pending',
                'class' => 'badge-warning',
                'icon' => 'clock'
            ];
        }
    }

    public function getExamBadgeAttribute()
    {
        if (!$this->has_exam || !$this->exam) {
            return null;
        }

        $userId = auth()->id();
        if (!$userId) {
            return [
                'text' => 'No Exam',
                'class' => 'badge-secondary',
                'icon' => 'minus'
            ];
        }

        $attempt = $this->exam->attempts()
            ->where('user_id', $userId)
            ->latest()
            ->first();

        if (!$attempt) {
            return [
                'text' => 'Not Attempted',
                'class' => 'badge-warning',
                'icon' => 'question-circle'
            ];
        }

        if ($attempt->is_passed) {
            return [
                'text' => 'Passed',
                'class' => 'badge-success',
                'icon' => 'check-circle'
            ];
        } else {
            return [
                'text' => 'Failed',
                'class' => 'badge-danger',
                'icon' => 'times-circle'
            ];
        }
    }

    public function getPriorityBadgeAttribute()
    {
        if (!$this->is_priority) {
            return null;
        }

        return [
            'text' => 'Priority',
            'class' => 'badge-danger',
            'icon' => 'star'
        ];
    }
} 
