<?php

namespace App\Policies;

use App\Models\Training;
use App\Models\User;
use App\Models\TrainingEnrollment;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Log;

class TrainingPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isHrAdmin() || $user->isHrHead() || $user->isHrCoordinator() || $user->isEmployee();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Training $training): bool
    {
        // HR Admin can view all trainings
        if ($user->isHrAdmin()) {
            return true;
        }
        
        // HR Head can view all trainings in their assigned department(s)
        if ($user->isHrHead()) {
            // Check if training is in their department or is a global training
            $isInTheirDepartment = $training->department_id === $user->department_id;
            $isGlobalTraining = $training->applies_to_all;
            
            // Only allow if it's in their department or is a global training
            // Do NOT allow HR department trainings from other departments
            return $isInTheirDepartment || $isGlobalTraining;
        }
        
        // HR Coordinators can only view trainings they are assigned to facilitate
        if ($user->isHrCoordinator()) {
            return $training->assignedCoordinators()->where('users.id', $user->id)->exists();
        }
        
        // Employees can only view trainings they are assigned to
        return $user->isEmployee() && $training->employees->contains($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Only HR Admin and HR Head can create trainings
        return $user->isHrAdmin() || $user->isHrHead();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Training $training): bool
    {
        if ($user->isHrAdmin()) {
            return true;
        }
        
        // Helper: deny if user is facilitating another training that overlaps with this training's schedule
        $hasScheduleConflict = function(User $user) use ($training): bool {
            // If dates are missing, skip conflict logic
            if (empty($training->start_date) || empty($training->end_date)) {
                return false;
            }

            $start = $training->start_date;
            $end = $training->end_date;

            return Training::where('id', '!=', $training->id)
                ->where(function ($q) use ($start, $end) {
                    // Overlap if: other.start in [start,end] OR other.end in [start,end]
                    // OR other fully wraps [start,end]
                    $q->whereBetween('start_date', [$start, $end])
                      ->orWhereBetween('end_date', [$start, $end])
                      ->orWhere(function ($qq) use ($start, $end) {
                          $qq->where('start_date', '<=', $start)
                             ->where('end_date', '>=', $end);
                      });
                })
                ->whereHas('enrollments', function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->where('role', 'facilitator');
                })
                ->exists();
        };

        if ($user->isHrHead()) {
            // HR Head can manage all trainings in their assigned department(s)
            $isInTheirDepartment = $training->department_id === $user->department_id;
            $isGlobalTraining = $training->applies_to_all;
            
            if (!$isInTheirDepartment && !$isGlobalTraining) {
                return false;
            }
            
            // Block if schedule conflict exists
            return !$hasScheduleConflict($user);
        }
        
        if ($user->isHrCoordinator()) {
            // HR Coordinators can only update trainings they are assigned to facilitate
            $isAssignedToFacilitate = $training->assignedCoordinators()->where('users.id', $user->id)->exists();
            
            if (!$isAssignedToFacilitate) {
                return false;
            }
            
            // Block if schedule conflict exists (only if they facilitate elsewhere)
            return !$hasScheduleConflict($user);
        }
        
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Training $training): bool
    {
        if ($user->isHrAdmin()) {
            return true;
        }
        
        if ($user->isHrHead()) {
            // HR Head can delete HR trainings
            $isHrTraining = $training->department->name === 'Human Resources' || $training->training_type === 'hr';
            return $isHrTraining;
        }
        
        return false; // Only HR Admins and HR Heads can delete trainings
    }

    /**
     * Determine whether the user can take a quiz for the training module.
     */
    public function takeQuiz(User $user, Training $training): bool
    {
        Log::info('TrainingPolicy::takeQuiz - Starting authorization check', [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'training_id' => $training->id,
            'training_title' => $training->title,
            'is_hr_admin' => $user->isHrAdmin(),
            'is_hr_coordinator' => $user->isHrCoordinator(),
            'is_employee' => $user->isEmployee(),
            'user_role' => $user->role,
            'training_status' => $training->status ?? 'N/A'
        ]);

        // Block access if training is locked (after end_date + grace)
        try {
            if (method_exists($training, 'isLocked') && $training->isLocked()) {
                Log::info('TrainingPolicy::takeQuiz - Training is locked by deadline; denying access', [
                    'training_id' => $training->id,
                    'end_date' => (string)$training->end_date,
                    'grace_days' => $training->grace_period_days
                ]);
                return false;
            }
        } catch (\Throwable $e) {
            Log::warning('TrainingPolicy::takeQuiz - Failed lock check, proceeding with other checks', [
                'error' => $e->getMessage()
            ]);
        }

        // Super admin and HR Head can always take quizzes
        if ($user->isHrAdmin() || $user->isHrHead()) {
            Log::info('User is HR Admin or HR Head - allowing access');
            return true;
        }

        // HR Coordinators can take quizzes if they are enrolled and NOT facilitating
        if ($user->isHrCoordinator()) {
            // Check if they are facilitating this training
            $isFacilitator = $training->assignedCoordinators()->where('users.id', $user->id)->exists();
            if ($isFacilitator) {
                Log::info('HR Coordinator is facilitating this training - denying quiz access');
                return false;
            }
            
            // Check if they are enrolled to take the training
            $enrollment = $training->enrollments()->where('user_id', $user->id)->first();
            if (!$enrollment) {
                $enrollment = $training->employees()->where('users.id', $user->id)->first();
                if ($enrollment) {
                    $enrollment = (object) [
                        'id' => $enrollment->pivot->id ?? null,
                        'user_id' => $user->id,
                        'training_id' => $training->id,
                        'status' => $enrollment->pivot->status ?? 'assigned',
                        'assigned_at' => $enrollment->pivot->assigned_at ?? null,
                        'assigned_by' => $enrollment->pivot->assigned_by ?? null,
                        'approved_at' => $enrollment->pivot->approved_at ?? null,
                        'approved_by' => $enrollment->pivot->approved_by ?? null
                    ];
                }
            }
            
            if ($enrollment && in_array($enrollment->status, ['pending', 'assigned', 'approved', 'completed'])) {
                Log::info('HR Coordinator is enrolled to take training (not facilitating) - allowing quiz access', [
                    'enrollment_status' => $enrollment->status,
                    'is_facilitator' => $isFacilitator
                ]);
                return true;
            }
            
            Log::info('HR Coordinator is not enrolled to take this training - denying quiz access');
            return false;
        }

        // Check if user is enrolled in the training
        $enrollment = $training->enrollments()->where('user_id', $user->id)->first();
        
        // Alternative check using the employees relationship
        if (!$enrollment) {
            $enrollment = $training->employees()->where('users.id', $user->id)->first();
            if ($enrollment) {
                // Convert the pivot data to enrollment-like structure
                $enrollment = (object) [
                    'id' => $enrollment->pivot->id ?? null,
                    'user_id' => $user->id,
                    'training_id' => $training->id,
                    'status' => $enrollment->pivot->status ?? 'assigned',
                    'assigned_at' => $enrollment->pivot->assigned_at ?? null,
                    'assigned_by' => $enrollment->pivot->assigned_by ?? null,
                    'approved_at' => $enrollment->pivot->approved_at ?? null,
                    'approved_by' => $enrollment->pivot->approved_by ?? null
                ];
            }
        }

        Log::info('Enrollment check', [
            'enrollment_exists' => !is_null($enrollment),
            'enrollment_status' => $enrollment ? $enrollment->status : null,
            'enrollment_details' => $enrollment ? [
                'id' => $enrollment->id,
                'user_id' => $enrollment->user_id,
                'training_id' => $enrollment->training_id,
                'status' => $enrollment->status,
                'assigned_at' => $enrollment->assigned_at,
                'assigned_by' => $enrollment->assigned_by,
                'approved_at' => $enrollment->approved_at,
                'approved_by' => $enrollment->approved_by
            ] : null
        ]);

        if (!$enrollment) {
            Log::warning('No enrollment found - denying access', [
                'user_id' => $user->id,
                'training_id' => $training->id
            ]);
            return false;
        }

        // Check enrollment status - allow 'pending', 'assigned', 'approved', and 'completed' statuses
        if (!in_array($enrollment->status, ['pending', 'assigned', 'approved', 'completed'])) {
            Log::warning('Invalid enrollment status - denying access', [
                'status' => $enrollment->status,
                'allowed_statuses' => ['pending', 'assigned', 'approved', 'completed']
            ]);
            return false;
        }

        Log::info('All checks passed - allowing access', [
            'user_id' => $user->id,
            'training_id' => $training->id,
            'enrollment_status' => $enrollment->status
        ]);
        return true;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Training $training): bool
    {
        if ($user->isHrAdmin()) {
            return true;
        }
        
        if ($user->isHrHead()) {
            // HR Head can restore HR trainings
            $isHrTraining = $training->department->name === 'Human Resources' || $training->training_type === 'hr';
            return $isHrTraining;
        }
        
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Training $training): bool
    {
        return $user->isHrAdmin(); // Only HR Admin can permanently delete
    }
}
