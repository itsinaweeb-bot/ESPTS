<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Training extends Model
{
    use HasFactory, SoftDeletes;

    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'title',
        'description',
        'file_path',
        'video_link',
        'department_id',
        'applies_to_all',
        'is_priority',
        'created_by',
        'status',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'start_date',
        'end_date',
        'grace_period_days',
        'video_viewable',
        'video_downloadable',
        'deleted_at'
    ];

    protected $casts = [
        'video_viewable' => 'boolean',
        'video_downloadable' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'grace_period_days' => 'integer',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'deleted_at' => 'datetime',
        'applies_to_all' => 'boolean',
        'is_priority' => 'boolean'
    ];

    public static function boot()
    {
        parent::boot();
        static::deleting(function ($training) {
            // Delete exam(s) and children
            if ($training->relationLoaded('exams')) {
                $exams = $training->exams;
            } else {
                $exams = $training->exams()->get();
            }
            foreach ($exams as $exam) {
                $exam->attempts()->delete();
                $exam->questions()->delete();
                $exam->delete();
            }
            // Delete enrollments
            $training->enrollments()->delete();
            // Delete materials
            $training->materials()->delete();
            // Delete modules and their children
            foreach ($training->modules as $module) {
                $module->quizAttempts()->delete();
                $module->quizQuestions()->delete();
                $module->completions()->delete();
                $module->materials()->delete();
                $module->delete();
            }
        });
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function enrollments()
    {
        return $this->hasMany(TrainingEnrollment::class);
    }

    public function exam(): HasOne
    {
        return $this->hasOne(Exam::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class)->orderBy('created_at', 'desc');
    }

    public function moduleExams()
    {
        return $this->hasManyThrough(Exam::class, TrainingModule::class, 'training_id', 'id', 'id', 'exam_id')
            ->whereNotNull('training_modules.exam_id');
    }

    public function materials()
    {
        return $this->hasMany(TrainingMaterial::class);
    }

    public function modules()
    {
        return $this->hasMany(TrainingModule::class)
            ->orderBy('order');
    }

    public function employees()
    {
        return $this->belongsToMany(User::class, 'training_enrollments')
            ->where('training_enrollments.role', 'participant')
            ->withPivot('status', 'role', 'enrolled_at', 'completed_at', 'assigned_at', 'assigned_by')
            ->withTimestamps();
    }

    public function assignedCoordinators()
    {
        return $this->belongsToMany(User::class, 'training_enrollments')
            ->where('training_enrollments.role', 'facilitator')
            ->withPivot('status', 'role', 'enrolled_at', 'completed_at', 'assigned_at', 'assigned_by')
            ->withTimestamps();
    }

    public function isFacilitatedBy($userId)
    {
        return $this->assignedCoordinators()->where('users.id', $userId)->exists();
    }

    public function canBeTakenBy($userId)
    {
        // Check if user is enrolled and not facilitating
        $enrollment = $this->enrollments()->where('user_id', $userId)->first();
        if (!$enrollment || $enrollment->status !== 'approved') {
            return false;
        }
        
        // Check if user is not facilitating this training
        return !$this->isFacilitatedBy($userId);
    }

    public function getProgressAttribute()
    {
        // If user is not authenticated, default to 0
        $userId = auth()->id();
        if (!$userId) {
            return 0;
        }

        // If enrollment is marked completed, force 100%
        $enrollment = $this->enrollments()->where('user_id', $userId)->first();
        if ($enrollment && $enrollment->status === 'completed') {
            return 100;
        }

        if ($this->modules->isEmpty()) {
            return 0;
        }

        $totalModules = $this->modules->count();
        $completedModules = $this->modules->filter(function ($module) use ($userId) {
            return $module->isCompletedByUser($userId);
        })->count();

        return $totalModules > 0 ? round(($completedModules / $totalModules) * 100) : 0;
    }

    public function getTimeRemainingAttribute()
    {
        $totalDuration = $this->modules->sum(function ($module) {
            return strtotime($module->duration);
        });

        $timeSpent = $this->modules->sum('time_spent');
        $remainingSeconds = max(0, $totalDuration - $timeSpent);

        $hours = floor($remainingSeconds / 3600);
        $minutes = floor(($remainingSeconds % 3600) / 60);

        return sprintf('%02d:%02d', $hours, $minutes);
    }

    public function priorityModules()
    {
        return $this->modules()->where('is_priority', true);
    }

    public function getPriorityModulesAttribute()
    {
        return $this->priorityModules()->get();
    }

    public function getCompletionBadgeAttribute()
    {
        $progress = $this->progress;
        
        if ($progress == 100) {
            return [
                'text' => 'Completed',
                'class' => 'badge-success',
                'icon' => 'check-circle'
            ];
        } elseif ($progress >= 75) {
            return [
                'text' => 'Almost Done',
                'class' => 'badge-warning',
                'icon' => 'clock'
            ];
        } elseif ($progress >= 25) {
            return [
                'text' => 'In Progress',
                'class' => 'badge-info',
                'icon' => 'play-circle'
            ];
        } else {
            return [
                'text' => 'Available',
                'class' => 'badge-secondary',
                'icon' => null
            ];
        }
    }

    /**
     * Compute the deadline including grace period, if configured.
     */
    public function deadlineWithGrace(): ?\Carbon\Carbon
    {
        if (empty($this->end_date)) {
            return null;
        }
        $deadline = $this->end_date->copy();
        if (!empty($this->grace_period_days) && is_numeric($this->grace_period_days)) {
            $deadline = $deadline->addDays((int)$this->grace_period_days);
        }
        return $deadline;
    }

    /**
     * Returns true when now is past the deadline (end_date + optional grace days).
     */
    public function isLocked(): bool
    {
        $deadline = $this->deadlineWithGrace();
        return $deadline ? now()->greaterThan($deadline) : false;
    }
} 