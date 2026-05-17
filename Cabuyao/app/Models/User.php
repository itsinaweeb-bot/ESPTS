<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department_id',
        'is_approved',
        'status',
        'profile_picture',
        'certificates',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_approved' => 'boolean',
        'certificates' => 'array',
    ];

    /**
     * Get the user's role.
     *
     * @return string
     */
    public function getRoleAttribute($value)
    {
        return strtolower($value);
    }

    public function isHrCoordinator()
    {
        return $this->role === 'hr_coordinator';
    }

    public function isHrHead()
    {
        return $this->role === 'hr_head';
    }

    public function isHrAdmin()
    {
        return $this->role === 'hr_admin';
    }

    public function isEmployee()
    {
        return $this->role === 'employee';
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function coordinatedDepartments()
    {
        return $this->belongsToMany(Department::class, 'department_coordinator')
            ->withTimestamps();
    }

    public function trainings()
    {
        return $this->hasMany(Training::class, 'created_by');
    }

    public function enrollments()
    {
        return $this->hasMany(TrainingEnrollment::class);
    }

    public function examAttempts()
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function isApproved()
    {
        return $this->is_approved;
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isDeclined()
    {
        return $this->status === 'declined';
    }

    public function canLogin()
    {
        return $this->isApproved();
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function facilitatedTrainings()
    {
        return $this->belongsToMany(Training::class, 'training_enrollments')
            ->where('users.role', 'hr_coordinator')
            ->where('training_enrollments.role', 'facilitator')
            ->withPivot('status', 'role', 'enrolled_at', 'completed_at', 'assigned_at', 'assigned_by')
            ->withTimestamps();
    }

    public function myTrainings()
    {
        // Trainings the HR coordinator is assigned to take (not facilitate)
        return $this->belongsToMany(Training::class, 'training_enrollments')
            ->where('status', 'approved')
            ->where('training_enrollments.role', 'participant')
            ->withPivot('status', 'role', 'enrolled_at', 'completed_at', 'assigned_at', 'assigned_by')
            ->withTimestamps();
    }

    public function employeeTrainings()
    {
        // Trainings that have employee enrollments (for HR coordinators to oversee)
        return Training::whereHas('enrollments', function($q) {
            $q->where('status', '!=', 'rejected')
              ->whereHas('user', function($userQuery) {
                  $userQuery->where('role', 'employee');
              });
        });
    }
}
