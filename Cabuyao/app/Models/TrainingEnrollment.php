<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingEnrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'training_id',
        'status',
        'role',
        'enrolled_at',
        'approved_at',
        'approved_by',
        'rejected_at',
        'rejected_by',
        'assigned_by',
        'assigned_at',
        'completed_at'
    ];

    protected $casts = [
        'enrolled_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'assigned_at' => 'datetime',
        'completed_at' => 'datetime'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function training()
    {
        return $this->belongsTo(Training::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isApproved()
    {
        return $this->status === 'approved';
    }

    public function isRejected()
    {
        return $this->status === 'rejected';
    }

    public function isAssigned()
    {
        return $this->status === 'assigned';
    }

    public function isInProgress()
    {
        if ($this->status !== 'approved') {
            return false;
        }

        $totalModules = $this->training->modules->count();
        if ($totalModules === 0) {
            return false;
        }

        $completedModules = $this->training->modules->filter(function ($module) {
            return $module->isCompletedByUser($this->user_id);
        })->count();

        return $completedModules > 0 && $completedModules < $totalModules;
    }

    public function isCompleted()
    {
        return $this->status === 'completed';
    }
} 