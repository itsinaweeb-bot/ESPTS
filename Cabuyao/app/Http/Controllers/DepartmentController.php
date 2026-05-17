<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DepartmentController extends Controller
{
    use LogsActivity;
    public function index()
    {
        $departments = Department::where('status', 'approved')
            ->latest()
            ->paginate(10);

        return view('departments.index', compact('departments'));
    }

    public function myDepartments()
    {
        $user = auth()->user();
        if (!$user->isHrAdmin() && !$user->isHrCoordinator() && !$user->isHrHead()) {
            return redirect()->route('dashboard')->with('error', 'Not authorized.');
        }

        // Admin: all approved; Coordinator: assigned departments; HR Head: own department
        if ($user->isHrAdmin()) {
            $departments = Department::where('status', 'approved')->orderBy('name')->paginate(12);
        } elseif ($user->isHrCoordinator()) {
            $departments = $user->coordinatedDepartments()->where('status', 'approved')->orderBy('name')->paginate(12);
        } else { // HR Head
            $departments = Department::where('status', 'approved')
                ->where('id', $user->department_id)
                ->orderBy('name')
                ->paginate(12);
        }

        return view('departments.my', compact('departments'));
    }

    // Pending view removed per request
    public function pending()
    {
        return redirect()->route('departments.index');
    }

    public function create()
    {
        return view('departments.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
        ]);

        // Auto-approve when created by admin; coordinators can still create but remain approved for simplicity
        $validated['status'] = 'approved';
        $validated['created_by'] = Auth::id();
        $validated['approved_by'] = Auth::id();
        $validated['approved_at'] = now();
        $department = Department::create($validated);

        // Log the activity
        $this->logDepartmentActivity('created', "Department '{$department->name}' was created", $department->id, null, $department->toArray());

        return redirect()->route('departments.index')
            ->with('success', 'Department created and approved successfully.');
    }

    public function show(Department $department, Request $request)
    {
        // Access: Admins, assigned coordinators, or HR Head of the department
        $user = auth()->user();
        if (!$user->isHrAdmin()) {
            $allowed = ($user->isHrCoordinator() && $user->coordinatedDepartments()->where('departments.id', $department->id)->exists())
                || ($user->isHrHead() && $user->department_id === $department->id);
            if (!$allowed) {
                return redirect()->route('departments.index')->with('error', 'You are not authorized to view this department.');
            }
        }
        $department->load(['coordinators', 'approver', 'users', 'trainings']);
        
        // Get activity logs strictly for this department only, with optional period filter
        $logsPeriod = $request->get('logs_period');
        $activityQuery = \App\Models\ActivityLog::with('user')
            ->where('department_id', $department->id);

        if ($logsPeriod === 'today') {
            $activityQuery->whereDate('created_at', Carbon::today());
        } elseif ($logsPeriod === 'week') {
            $activityQuery->where('created_at', '>=', Carbon::now()->startOfDay()->subDays(6));
        } elseif ($logsPeriod === 'month') {
            $activityQuery->where('created_at', '>=', Carbon::now()->startOfDay()->subDays(29));
        }

        $activityLogs = $activityQuery->latest()->take(10)->get();
            
        // Analytics
        $trainingsCount = $department->trainings->count();
        $enrollmentsCount = \App\Models\TrainingEnrollment::whereIn('training_id', $department->trainings->pluck('id'))->count();
        $completionsCount = \App\Models\TrainingEnrollment::whereIn('training_id', $department->trainings->pluck('id'))->where('status', 'completed')->count();
        
        return view('departments.show', compact('department', 'activityLogs', 'trainingsCount', 'enrollmentsCount', 'completionsCount'));
    }

    public function analytics(Department $department, Request $request)
    {
        // Access control: admin, assigned coordinator, or HR Head of the department
        $user = auth()->user();
        if (!$user->isHrAdmin()) {
            $allowed = ($user->isHrCoordinator() && $user->coordinatedDepartments()->where('departments.id', $department->id)->exists())
                || ($user->isHrHead() && $user->department_id === $department->id);
            if (!$allowed) {
                return redirect()->route('departments.index')->with('error', 'You are not authorized to view this analytics page.');
            }
        }

        $department->load(['users', 'trainings.exams', 'trainings.enrollments']);

        // Filter by specific training if requested
        $selectedTrainingId = $request->get('training_id');
        $selectedExamId = $request->get('exam_id');
        
        if ($selectedTrainingId) {
            $trainingIds = collect([$selectedTrainingId]);
            $selectedTraining = $department->trainings->where('id', $selectedTrainingId)->first();
        } else {
            $trainingIds = $department->trainings->pluck('id');
            $selectedTraining = null;
        }
        
        // Get available exams for filtering
        $availableExams = \App\Models\Exam::whereIn('training_id', $trainingIds)->with('training')->get();
        $selectedExam = $selectedExamId ? $availableExams->where('id', $selectedExamId)->first() : null;
        
        $userIds = $department->users->pluck('id');

        // KPIs
        $totalAssigned = \App\Models\TrainingEnrollment::whereIn('training_id', $trainingIds)->count();
        $totalCompleted = \App\Models\TrainingEnrollment::whereIn('training_id', $trainingIds)->where('status', 'completed')->count();
        $completionRate = $totalAssigned > 0 ? round(($totalCompleted / $totalAssigned) * 100) : 0;

        $onTime = \App\Models\TrainingEnrollment::whereIn('training_id', $trainingIds)
            ->where('status', 'completed')
            ->whereHas('training', function($q){
                $q->whereNotNull('end_date');
            })
            ->get()
            ->filter(function($e){
                if (!$e->completed_at || !$e->training->end_date) return false;
                return $e->completed_at->lte($e->training->end_date);
            })->count();
        $onTimeRate = $totalCompleted > 0 ? round(($onTime / $totalCompleted) * 100) : 0;

        // Leaderboard (top by avg exam score) - with exam filtering
        $attemptsQuery = \App\Models\ExamAttempt::whereIn('user_id', $userIds)
            ->whereHas('exam', function($q) use ($trainingIds){ $q->whereIn('training_id', $trainingIds); });
            
        if ($selectedExamId) {
            $attemptsQuery->where('exam_id', $selectedExamId);
        }
        
        $attempts = $attemptsQuery->get()->groupBy('user_id');
        
        // Overall leaderboard (all exams in selected trainings)
        $overallLeaderboard = $attempts->map(function($list, $uid){
            $avg = $list->avg('score');
            $totalScore = $list->sum('score');
            return ['user_id' => $uid, 'avg_score' => round($avg, 2), 'total_score' => $totalScore, 'attempts' => $list->count()];
        })->sortByDesc('avg_score')->take(10);
        
        // Per-exam leaderboards
        $perExamLeaderboards = [];
        foreach ($availableExams as $exam) {
            $examAttempts = \App\Models\ExamAttempt::whereIn('user_id', $userIds)
                ->where('exam_id', $exam->id)
                ->get()
                ->groupBy('user_id');
                
            $perExamLeaderboards[$exam->id] = $examAttempts->map(function($list, $uid){
                $avg = $list->avg('score');
                $totalScore = $list->sum('score');
                return ['user_id' => $uid, 'avg_score' => round($avg, 2), 'total_score' => $totalScore, 'attempts' => $list->count()];
            })->sortByDesc('avg_score')->take(5);
        }

        // Needs help (low pass rate / many attempts) - exclude users with 100% pass rate
        $needsHelp = $attempts->map(function($list, $uid){
            $passRate = $list->count() > 0 ? round(($list->where('is_passed', true)->count() / $list->count()) * 100) : 0;
            $avgAttemptsPerExam = $list->groupBy('exam_id')->map->count()->avg() ?? 0;
            return ['user_id' => $uid, 'pass_rate' => $passRate, 'avg_attempts' => round($avgAttemptsPerExam, 2)];
        })->filter(function($user) {
            return $user['pass_rate'] < 100; // Exclude users with 100% pass rate
        })->sortBy(['pass_rate','desc'])->sortByDesc('avg_attempts')->take(10);

        // At-risk: low progress + near deadline
        $atRisk = \App\Models\TrainingEnrollment::whereIn('training_id', $trainingIds)
            ->whereIn('status', ['assigned','approved','pending'])
            ->with('training')
            ->get()
            ->filter(function($e){
                $due = $e->training->end_date;
                if (!$due) return false;
                $daysLeft = now()->diffInDays($due, false);
                return $daysLeft <= 7 && $daysLeft >= 0; // next 7 days, not overdue
            })
            ->take(20);

        // Pass rate by training (filter by selected training if applicable)
        $trainingsToAnalyze = $selectedTraining ? collect([$selectedTraining]) : $department->trainings;
        $passRateByTraining = $trainingsToAnalyze->map(function($t){
            $exams = $t->exams;
            if ($exams->isEmpty()) return ['training' => $t->title, 'pass_rate' => null];
            $attempts = \App\Models\ExamAttempt::whereIn('exam_id', $exams->pluck('id'))->get();
            $rate = $attempts->count() > 0 ? round(($attempts->where('is_passed', true)->count() / $attempts->count()) * 100) : null;
            return ['training' => $t->title, 'pass_rate' => $rate];
        });

        // Map user info
        $userMap = \App\Models\User::whereIn('id', $userIds)->get()->keyBy('id');

        return view('departments.analytics', compact(
            'department','completionRate','onTimeRate','totalAssigned','totalCompleted','overallLeaderboard','perExamLeaderboards','needsHelp','atRisk','passRateByTraining','userMap','selectedTraining','availableExams','selectedExam'
        ));
    }

    public function edit(Department $department)
    {
        // Access control: HR Admin can edit any department, HR Head can only edit their own department
        $user = auth()->user();
        if (!$user->isHrAdmin()) {
            if ($user->isHrHead() && $user->department_id !== $department->id) {
                return redirect()->route('departments.index')->with('error', 'You can only edit your own department.');
            }
        }

        // Get coordinators: HR Coordinators and HR Heads (for assignment as coordinators)
        $coordinators = \App\Models\User::whereIn('role', ['hr_coordinator', 'hr_head'])
            ->where('is_approved', true)
            ->orderBy('name')
            ->get();
        
        $assignedCoordinatorIds = $department->coordinators()->pluck('users.id')->toArray();
        return view('departments.edit', compact('department', 'coordinators', 'assignedCoordinatorIds'));
    }

    public function update(Request $request, Department $department)
    {
        // Access control: HR Admin can edit any department, HR Head can only edit their own department
        $user = auth()->user();
        if (!$user->isHrAdmin()) {
            if ($user->isHrHead() && $user->department_id !== $department->id) {
                return redirect()->route('departments.index')->with('error', 'You can only edit your own department.');
            }
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'coordinator_ids' => 'nullable|array',
            'coordinator_ids.*' => 'exists:users,id',
        ]);

        $oldValues = $department->toArray();
        $oldCoordinatorIds = $department->coordinators()->pluck('users.id')->toArray();
        
        $department->update($validated);

        // Sync coordinator assignments
        $department->coordinators()->sync($request->input('coordinator_ids', []));
        
        $newCoordinatorIds = $department->coordinators()->pluck('users.id')->toArray();
        
        // Log the activity
        $this->logDepartmentActivity('updated', "Department '{$department->name}' was updated", $department->id, $oldValues, $department->fresh()->toArray());
        
        // Log coordinator changes if any
        if ($oldCoordinatorIds != $newCoordinatorIds) {
            $this->logDepartmentActivity('coordinator_assigned', "Coordinators updated for department '{$department->name}'", $department->id, $oldCoordinatorIds, $newCoordinatorIds);
        }

        return redirect()->route('departments.index')
            ->with('success', 'Department updated successfully.');
    }

    public function destroy(Department $department)
    {
        $departmentName = $department->name;
        $departmentId = $department->id;
        
        $department->delete();

        // Log the activity
        $this->logDepartmentActivity('deleted', "Department '{$departmentName}' was deleted", $departmentId, $department->toArray(), null);

        return redirect()->route('departments.index')
            ->with('success', 'Department deleted successfully.');
    }

    public function approve(Department $department)
    {
        $oldStatus = $department->status;
        $department->update(['status' => 'approved', 'approved_by' => Auth::id(), 'approved_at' => now()]);
        
        // Log the activity
        $this->logDepartmentActivity('approved', "Department '{$department->name}' was approved", $department->id, ['status' => $oldStatus], ['status' => 'approved']);

        return redirect()->route('departments.index')
            ->with('success', 'Department has been approved successfully.');
    }

    public function reject(Department $department)
    {
        $oldStatus = $department->status;
        $department->update(['status' => 'rejected']);
        
        // Log the activity
        $this->logDepartmentActivity('rejected', "Department '{$department->name}' was rejected", $department->id, ['status' => $oldStatus], ['status' => 'rejected']);

        return redirect()->route('departments.index')
            ->with('success', 'Department has been rejected.');
    }
} 