<?php

namespace App\Http\Controllers;

use App\Models\Training;
use App\Models\User;
use App\Models\TrainingEnrollment;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        if (auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator() || auth()->user()->isHrHead()) {
            // Admin/Coordinator Dashboard
            $user = auth()->user();
            $activitiesPeriod = request('activities_period');
            
            // Base metrics for all HR roles
            $data = [
                'totalUsers' => User::count(),
                'pendingUserApprovals' => User::where('is_approved', false)->count(),
                'totalTrainings' => Training::count(),
            ];

            // HR Coordinator specific metrics
            if ($user->isHrCoordinator() && !$user->isHrAdmin()) {
                $assignedDeptIds = $user->coordinatedDepartments()->pluck('departments.id')->toArray();
                
                // Department-specific metrics
                $data['assignedDepartments'] = $user->coordinatedDepartments()->count();
                $data['departmentUsers'] = User::whereIn('department_id', $assignedDeptIds)->count();
                $data['departmentTrainings'] = Training::whereIn('department_id', $assignedDeptIds)->orWhere('applies_to_all', true)->count();
                $data['activeEnrollments'] = TrainingEnrollment::whereHas('training', function($q) use ($assignedDeptIds) {
                    $q->whereIn('department_id', $assignedDeptIds)->orWhere('applies_to_all', true);
                })->whereIn('status', ['assigned', 'approved', 'in_progress'])->count();
                $data['completedEnrollments'] = TrainingEnrollment::whereHas('training', function($q) use ($assignedDeptIds) {
                    $q->whereIn('department_id', $assignedDeptIds)->orWhere('applies_to_all', true);
                })->where('status', 'completed')->count();
                
                // Recent activities in assigned departments
                $activitiesQuery = \App\Models\ActivityLog::whereHas('user', function($q) use ($assignedDeptIds) {
                    $q->whereIn('department_id', $assignedDeptIds);
                });
                if ($activitiesPeriod === 'today') {
                    $activitiesQuery->whereDate('created_at', Carbon::today());
                } elseif ($activitiesPeriod === 'week') {
                    $activitiesQuery->where('created_at', '>=', Carbon::now()->startOfDay()->subDays(6));
                } elseif ($activitiesPeriod === 'month') {
                    $activitiesQuery->where('created_at', '>=', Carbon::now()->startOfDay()->subDays(29));
                }
                $data['recentActivities'] = $activitiesQuery->with('user')->latest()->take(10)->get();
                
                // Upcoming training deadlines
                $data['upcomingDeadlines'] = Training::whereIn('department_id', $assignedDeptIds)
                    ->where('end_date', '>=', now())
                    ->where('status', 'approved')
                    ->orderBy('end_date')
                    ->take(5)
                    ->get()
                    ->map(function($training) {
                        return (object) [
                            'title' => $training->title,
                            'due_date' => $training->end_date->format('M d, Y'),
                            'days_left' => now()->diffInDays($training->end_date, false)
                        ];
                    });
                
                // Training completion rates by department
                $data['departmentStats'] = $user->coordinatedDepartments()->with(['users', 'trainings'])->get()->map(function($dept) {
                    $totalUsers = $dept->users->count();
                    $totalTrainings = $dept->trainings->count();
                    $completedEnrollments = TrainingEnrollment::whereHas('training', function($q) use ($dept) {
                        $q->where('department_id', $dept->id);
                    })->where('status', 'completed')->count();
                    
                    return (object) [
                        'name' => $dept->name,
                        'users' => $totalUsers,
                        'trainings' => $totalTrainings,
                        'completion_rate' => ($totalTrainings > 0 && $totalUsers > 0) ? round(($completedEnrollments / ($totalUsers * $totalTrainings)) * 100, 1) : 0
                    ];
                });
            } else {
                // HR Admin/Head - show all data
                $activitiesQuery = \App\Models\ActivityLog::query();
                if ($activitiesPeriod === 'today') {
                    $activitiesQuery->whereDate('created_at', Carbon::today());
                } elseif ($activitiesPeriod === 'week') {
                    $activitiesQuery->where('created_at', '>=', Carbon::now()->startOfDay()->subDays(6));
                } elseif ($activitiesPeriod === 'month') {
                    $activitiesQuery->where('created_at', '>=', Carbon::now()->startOfDay()->subDays(29));
                }
                $data['recentActivities'] = $activitiesQuery->with('user')->latest()->take(10)->get();
                $data['upcomingDeadlines'] = Training::where('end_date', '>=', now())
                    ->where('status', 'approved')
                    ->orderBy('end_date')
                    ->take(5)
                    ->get()
                    ->map(function($training) {
                        return (object) [
                            'title' => $training->title,
                            'due_date' => $training->end_date->format('M d, Y'),
                            'days_left' => now()->diffInDays($training->end_date, false)
                        ];
                    });
            }
        } else {
            // Employee Dashboard
            $userId = auth()->id();
            $enrollments = TrainingEnrollment::where('user_id', $userId)
                ->with(['training.exam', 'training.modules', 'training.modules.exam'])
                ->get();

            // Build current trainings with per-user progress
            $currentTrainings = $enrollments->map(function ($enrollment) use ($userId) {
                $training = $enrollment->training;
                $totalModules = $training->modules->count();
                $completedModules = $training->modules->filter(function ($module) use ($userId) {
                    return $module->isCompletedByUser($userId);
                })->count();
                
                if ($enrollment->status === 'completed') {
                    $progress = 100;
                } else {
                    $progress = $totalModules > 0 ? round(($completedModules / $totalModules) * 100) : 0;
                }

                // Derive a display status
                $status = $enrollment->status;
                if ($status !== 'completed') {
                    // Consider any started exam attempts as in-progress activity
                    $hasTrainingExamAttempt = $training->exam
                        ? $training->exam->attempts()->where('user_id', $userId)->exists()
                        : false;
                    $hasModuleExamAttempt = $training->modules->contains(function ($m) use ($userId) {
                        return $m->has_exam && $m->exam && $m->exam->attempts()->where('user_id', $userId)->exists();
                    });

                    $hasActivity = ($progress > 0 && $progress < 100) || $hasTrainingExamAttempt || $hasModuleExamAttempt;
                    if ($hasActivity) {
                        $status = 'in_progress';
                    }
                }
                    
                return (object)[
                    'id' => $training->id,
                    'title' => $training->title,
                    'status' => $status,
                    'progress' => $progress,
                    'completedModules' => $completedModules,
                    'totalModules' => $totalModules,
                    'due_date' => $training->end_date
                ];
            });

            // Compute counts using derived progress
            $completedCount = $enrollments->where('status', 'completed')->count();
            $inProgressCount = $currentTrainings->filter(function ($t) {
                return $t->status === 'in_progress';
            })->count();
            // Upcoming: trainings with a deadline today or in the future, not completed
            $upcomingCount = $currentTrainings->filter(function ($t) {
                if (empty($t->due_date)) { return false; }
                $due = $t->due_date instanceof \Carbon\Carbon ? $t->due_date : \Carbon\Carbon::parse($t->due_date);
                return $t->status !== 'completed' && $due->endOfDay()->greaterThanOrEqualTo(now());
            })->count();

            // Only count trainings the user is enrolled in

            // Build upcoming deadlines from active/enrolled trainings with a due date today or in the future
            $upcomingDeadlines = $currentTrainings
                ->filter(function ($t) {
                    return !empty($t->due_date);
                })
                ->map(function ($t) {
                    $due = $t->due_date; // Carbon or string
                    $dueCarbon = $due instanceof \Carbon\Carbon ? $due : \Carbon\Carbon::parse($due);
                    $daysLeft = now()->diffInDays($dueCarbon, false);
                    return (object) [
                        'title' => $t->title,
                        'due_date' => $dueCarbon->format('M d, Y'),
                        'days_left' => $daysLeft
                    ];
                })
                ->filter(function ($d) {
                    return $d->days_left >= 0; // only future or today
                })
                ->sortBy('days_left')
                ->values()
                ->take(5);

            // Only show deadlines for trainings the user is enrolled in

            // Recent activities for the current user
            $activitiesPeriod = request('activities_period');
            $activitiesQuery = \App\Models\ActivityLog::where('user_id', $userId);
            if ($activitiesPeriod === 'today') {
                $activitiesQuery->whereDate('created_at', Carbon::today());
            } elseif ($activitiesPeriod === 'week') {
                $activitiesQuery->where('created_at', '>=', Carbon::now()->startOfDay()->subDays(6));
            } elseif ($activitiesPeriod === 'month') {
                $activitiesQuery->where('created_at', '>=', Carbon::now()->startOfDay()->subDays(29));
            }
            $recentActivities = $activitiesQuery->with('user')->latest()->take(10)->get();

            $data = [
                'completedTrainings' => $completedCount,
                'inProgressTrainings' => $inProgressCount,
                'upcomingTrainings' => $upcomingCount,
                'certificates' => $completedCount,
                'currentTrainings' => $currentTrainings,
                'upcomingDeadlines' => $upcomingDeadlines,
                'recentActivities' => $recentActivities,
            ];
        }

        return view('dashboard', $data);
    }
} 