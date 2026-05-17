<?php

namespace App\Http\Controllers;

use App\Traits\LogsActivity;

use App\Models\Training;
use App\Models\TrainingEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Notifications\TrainingRejected;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class TrainingController extends Controller
{
    use LogsActivity;
    public function index(Request $request)
    {
        $query = Training::with(['department', 'materials', 'enrollments']);
        if (auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator() || auth()->user()->isHrHead()) {
            // HR Coordinator: scope to assigned departments and only show trainings where they are assigned as facilitator
            if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) {
                $assignedDeptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
                if (!empty($assignedDeptIds)) {
                    $query->where(function($q) use ($assignedDeptIds) {
                        $q->whereIn('department_id', $assignedDeptIds)
                          ->orWhere('applies_to_all', true);
                    });
                } else {
                    $query->where('applies_to_all', true);
                }
                // Only show trainings where the HR coordinator is assigned as facilitator
                $query->whereHas('enrollments', function($enrollmentQuery) {
                    $enrollmentQuery->where('user_id', auth()->id())
                                   ->where('role', 'facilitator');
                });
            }
            // HR Head: can manage all trainings in their assigned department(s)
            if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin()) {
                $query->where(function($q) {
                    // Show all trainings in their department
                    $q->where('department_id', auth()->user()->department_id)
                      // Show global trainings
                      ->orWhere('applies_to_all', true);
                });
            }
            // Filtering by department
            if ($request->filled('department_id')) {
                if ($request->department_id === 'all') {
                    $query->where('applies_to_all', true);
                } else {
                    $query->where('department_id', $request->department_id);
                }
            }
            // Filtering archived
            if ($request->filled('archived') && $request->archived) {
$query->onlyTrashed();
            }
            $trainings = $query->latest()->paginate(9);
        } else {
            $trainings = $query->whereHas('enrollments', function($query) {
                $query->where('user_id', auth()->id())
                    ->whereIn('status', ['assigned', 'approved', 'completed', 'pending']);
            })
            ->where('status', 'approved')
            ->latest()
            ->paginate(9);
        }
        // Limit department list for coordinators to their assignments
        $deptQuery = \App\Models\Department::where('status', 'approved');
        if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) {
            $assignedDeptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
            $deptQuery->whereIn('id', $assignedDeptIds ?: [-1]);
        }
        $departments = $deptQuery->get();
        return view('trainings.index', compact('trainings', 'departments'));
    }

    public function create()
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')->with('error', 'You are not authorized to create trainings.');
        }
        \Log::info('TrainingController@create called');
        $deptQuery = \App\Models\Department::where('status', 'approved');
        if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) {
            $assignedDeptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
            $deptQuery->whereIn('id', $assignedDeptIds ?: [-1]);
        }
        // HR Head: limit to their own department
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin()) {
            $deptQuery->where('id', auth()->user()->department_id);
        }
        $departments = $deptQuery->get();
        \Log::info('Departments retrieved', ['count' => $departments->count()]);
        return view('trainings.create', compact('departments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'department_id' => ['required', function($attribute, $value, $fail) {
                if ($value === 'all') { return; }
                if (!\App\Models\Department::where('id', $value)->exists()) {
                    $fail('The selected department is invalid.');
                }
            }],
            'training_type' => 'nullable|in:employee,hr',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'grace_period_days' => 'nullable|integer|min:0|max:60',
            'materials.*' => 'nullable|file|max:10240', // 10MB max per file
            'video_file' => 'nullable|file|mimes:mp4,mov,avi|max:51200', // 50MB max for video
            'video_link' => 'nullable|url|max:255',
            'video_viewable' => 'nullable|boolean',
            'video_downloadable' => 'nullable|boolean',
            'create_exam' => 'nullable|boolean',
            'exam.title' => 'required_if:create_exam,true|nullable|string|max:255',
            'exam.description' => 'required_if:create_exam,true|nullable|string',
            'exam.passing_score' => 'required_if:create_exam,true|nullable|integer|min:0|max:100',
            'exam.time_limit_minutes' => 'nullable|integer|min:1|max:1440',
            'exam.max_attempts' => 'nullable|integer|min:1|max:50',
            'exam.randomize_questions' => 'nullable|boolean',
            'exam.num_random_questions' => 'required_if:exam.randomize_questions,true|nullable|integer|min:1',
            'exam.shuffle_options' => 'nullable|boolean',
            'exam.questions' => 'required_if:create_exam,true|nullable|array|min:1',
            'exam.questions.*.question' => 'required_if:create_exam,true|nullable|string',
            'exam.questions.*.options' => 'required_if:create_exam,true|nullable|array|size:4',
            'exam.questions.*.options.*' => 'required_if:create_exam,true|nullable|string',
            'exam.questions.*.correct_answer' => 'required_if:create_exam,true|nullable|string|in:A,B,C,D',
            'exam.questions.*.points' => 'nullable|integer|min:1|max:100',
            'assigned_employees' => 'nullable|array',
            'assigned_employees.*' => 'exists:users,id',
            'assigned_coordinators' => 'nullable|array',
            'assigned_coordinators.*' => 'exists:users,id',
            'assigned_coordinator_participants' => 'nullable|array',
            'assigned_coordinator_participants.*' => 'exists:users,id'
        ]);

        // Ensure random subset does not exceed total questions
        if ($request->boolean('create_exam') && $request->boolean('exam.randomize_questions') && $request->filled('exam.num_random_questions')) {
            $numQuestions = is_array($request->input('exam.questions')) ? count($request->input('exam.questions')) : 0;
            if ((int)$request->input('exam.num_random_questions') > $numQuestions) {
                return redirect()->back()
                    ->withErrors(['exam.num_random_questions' => 'Number of random questions cannot exceed total questions.'])
                    ->withInput();
            }
        }

        // Enforce role-based training type permissions
        $requestedType = $request->input('training_type', 'employee');
        if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin() && !auth()->user()->isHrHead()) {
            if ($requestedType === 'hr') {
                return redirect()->back()
                    ->with('error', 'HR Coordinators can only create Employee trainings.')
                    ->withInput();
            }
        }

        try {
            $status = 'pending'; // Default status
            if (auth()->user()->isHrAdmin() || auth()->user()->isHrHead()) {
                $status = 'approved';
            }

            // HR Head can only create within own department
            if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin()) {
                if ($validated['department_id'] != auth()->user()->department_id) {
                    return redirect()->back()->with('error', 'You can only create trainings for your department.')->withInput();
                }
            }

            // Coordinators cannot create trainings
            if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) {
                $allowedDeptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
                return redirect()->back()->with('error', 'You are not authorized to create trainings.')->withInput();
            }

            // If HR Admin selected All Departments, create a single global training
            if (auth()->user()->isHrAdmin() && $validated['department_id'] === 'all') {
                // Ensure department_id remains a valid FK for non-nullable schema
                $fallbackDeptId = auth()->user()->department_id
                    ?: (int) \App\Models\Department::where('status', 'approved')->value('id');
                $training = Training::create([
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'department_id' => $fallbackDeptId,
                    'applies_to_all' => true,
                    'created_by' => auth()->id(),
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                    'grace_period_days' => $request->input('grace_period_days'),
                    'video_link' => $validated['video_link'] ?? null,
                    'video_viewable' => $request->boolean('video_viewable', true),
                    'video_downloadable' => $request->boolean('video_downloadable', true),
                    'create_exam' => $validated['create_exam'] ?? false,
                    'status' => $status,
                    'grace_period_days' => $validated['grace_period_days'] ?? null,
                    'training_type' => $requestedType,
                ]);

                // Assignments and materials handling shared with normal flow
                if ($request->has('assigned_employees')) {
                    foreach ($request->assigned_employees as $employeeId) {
                        $user = \App\Models\User::find($employeeId);
                        $isHrAudience = $request->input('training_type', 'employee') === 'hr';
                        $role = 'participant';
                        if (!$isHrAudience && $user && $user->role === 'hr_coordinator') {
                            $role = 'facilitator';
                        }
                        $training->enrollments()->updateOrCreate(
                            ['user_id' => $employeeId],
                            [
                                'status' => 'pending',
                                'role' => $role,
                                'assigned_by' => Auth::id(),
                                'assigned_at' => now()
                            ]
                        );
                    }
                    $employees = \App\Models\User::whereIn('id', $request->assigned_employees)->get();
                    foreach ($employees as $employee) {
                        $employee->notify(new \App\Notifications\TrainingAssignedNotification($training));
                    }
                }

                if ((auth()->user()->isHrAdmin() || auth()->user()->isHrHead()) && $request->has('assigned_coordinators')) {
                    foreach ($request->assigned_coordinators as $coordinatorId) {
                        $user = \App\Models\User::find($coordinatorId);
                        if (!$user) { continue; }
                        
                        // Only allow HR Coordinators to be assigned as facilitators
                        // (HR Heads are automatically assigned to manage trainings in their department)
                        if ($user->role !== 'hr_coordinator') {
                            continue;
                        }
                        
                        $training->enrollments()->updateOrCreate(
                            ['user_id' => $coordinatorId],
                            [
                                'status' => 'approved',
                                'role' => 'facilitator',
                                'assigned_by' => Auth::id(),
                                'assigned_at' => now()
                            ]
                        );
                    }
                }

                if ($request->hasFile('materials')) {
                    foreach ($request->file('materials') as $file) {
                        $path = $file->store('trainings/' . $training->id);
                        $training->materials()->create([
                            'file_path' => $path,
                            'original_name' => $file->getClientOriginalName(),
                            'file_type' => $file->getClientMimeType(),
                            'file_size' => $file->getSize(),
                        ]);
                    }
                }
                if ($request->hasFile('video_file')) {
                    $videoFile = $request->file('video_file');
                    $path = $videoFile->store('trainings/' . $training->id . '/videos');
                    $training->materials()->create([
                        'file_path' => $path,
                        'original_name' => $videoFile->getClientOriginalName(),
                        'file_type' => $videoFile->getClientMimeType(),
                        'file_size' => $videoFile->getSize(),
                    ]);
                }
                if ($request->boolean('create_exam')) {
                    $exam = $training->exam()->create([
                        'title' => $request->input('exam.title'),
                        'description' => $request->input('exam.description'),
                        'passing_score' => $request->input('exam.passing_score'),
                        'created_by' => Auth::id(),
                        'is_approved' => true,
                        'time_limit_minutes' => $request->input('exam.time_limit_minutes'),
                        'max_attempts' => $request->input('exam.max_attempts'),
                        'randomize_questions' => (bool)$request->input('exam.randomize_questions'),
                        'num_random_questions' => $request->input('exam.num_random_questions'),
                        'shuffle_options' => (bool)$request->input('exam.shuffle_options'),
                    ]);
                    foreach ($request->input('exam.questions') as $question) {
                        $exam->questions()->create([
                            'question' => $question['question'],
                            'options' => $question['options'],
                            'correct_answer' => $question['correct_answer'],
                            'points' => $question['points'] ?? 1,
                        ]);
                    }
                }

                $this->logTrainingActivity('created', "Training '{$training->title}' was created", $training->department_id, null, $training->toArray());
                return redirect()->route('trainings.index')->with('success', 'Global training created for all departments.');
            }

            $training = Training::create([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'department_id' => $validated['department_id'],
                'applies_to_all' => false,
                'created_by' => auth()->id(),
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'grace_period_days' => $request->input('grace_period_days'),
                'video_link' => $validated['video_link'] ?? null,
                'video_viewable' => $request->boolean('video_viewable', true),
                'video_downloadable' => $request->boolean('video_downloadable', true),
                'create_exam' => $validated['create_exam'] ?? false,
                'status' => $status, // Set the status based on user role,
                'grace_period_days' => $validated['grace_period_days'] ?? null,
                'training_type' => $requestedType,
                'is_priority' => $request->boolean('is_priority', false)
            ]);

            // Assign selected users to the training
            if ($request->has('assigned_employees')) {
                foreach ($request->assigned_employees as $employeeId) {
                    $user = \App\Models\User::find($employeeId);
                    // For HR audience, selected HR Coordinators should be participants (they will take the training)
                    // For Employee audience, HR Coordinators (if any) act as facilitators; employees are participants
                    $isHrAudience = $request->input('training_type', 'employee') === 'hr';
                    $role = 'participant';
                    if (!$isHrAudience && $user && $user->role === 'hr_coordinator') {
                        $role = 'facilitator';
                    }
                    
                    // For employee trainings on non-global trainings, restrict to same department
                    if (($requestedType === 'employee') && !$training->applies_to_all) {
                        if (!$user || $user->department_id !== $training->department_id) {
                            continue;
                        }
                    }

                    // For coordinators, ensure department scope on global trainings
                    if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) {
                        $allowedDeptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
                        if (!in_array($user->department_id, $allowedDeptIds)) {
                            continue;
                        }
                    }

                    $training->enrollments()->updateOrCreate(
                        ['user_id' => $employeeId],
                        [
                            'status' => 'pending',
                            'role' => $role,
                            'assigned_by' => Auth::id(),
                            'assigned_at' => now()
                        ]
                    );
                }
                
                // Send notifications to assigned employees
                $employees = \App\Models\User::whereIn('id', $request->assigned_employees)->get();
                foreach ($employees as $employee) {
                    $employee->notify(new \App\Notifications\TrainingAssignedNotification($training));
                }
            }

            // Assign facilitators (admin and HR Head)
            if ((auth()->user()->isHrAdmin() || auth()->user()->isHrHead()) && $request->has('assigned_coordinators')) {
                foreach ($request->assigned_coordinators as $coordinatorId) {
                    $user = \App\Models\User::find($coordinatorId);
                    if (!$user) { continue; }
                    
                    // Only allow HR Coordinators to be assigned as facilitators
                    // (HR Heads are automatically assigned to manage trainings in their department)
                    if ($user->role !== 'hr_coordinator') {
                        continue;
                    }
                    
                    // HR Head can only assign HR Coordinators from their own department
                    if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin()) {
                        if ($user->department_id !== auth()->user()->department_id) {
                            continue;
                        }
                    }
                    
                    $training->enrollments()->updateOrCreate(
                        ['user_id' => $coordinatorId],
                        [
                            'status' => 'approved',
                            'role' => 'facilitator',
                            'assigned_by' => Auth::id(),
                            'assigned_at' => now()
                        ]
                    );
                }
            }

            // Assign HR Coordinators as participants (admin only)
            if (auth()->user()->isHrAdmin() && $request->has('assigned_coordinator_participants')) {
                foreach ($request->assigned_coordinator_participants as $coordinatorId) {
                    $training->enrollments()->updateOrCreate(
                        ['user_id' => $coordinatorId],
                        [
                            'status' => 'approved',
                            'role' => 'participant',
                            'assigned_by' => Auth::id(),
                            'assigned_at' => now()
                        ]
                    );
                }
            }

            // Do not auto-assign the creator. Only explicitly selected users should be enrolled.

        if ($request->hasFile('materials')) {
            foreach ($request->file('materials') as $file) {
                $path = $file->store('trainings/' . $training->id);
                $training->materials()->create([
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }
        }

        // Handle video file upload
        if ($request->hasFile('video_file')) {
            $videoFile = $request->file('video_file');
            $path = $videoFile->store('trainings/' . $training->id . '/videos');
            $training->materials()->create([
                'file_path' => $path,
                'original_name' => $videoFile->getClientOriginalName(),
                'file_type' => $videoFile->getClientMimeType(),
                'file_size' => $videoFile->getSize(),
            ]);
        }

        // Create exam if requested
        if ($request->boolean('create_exam')) {
            $exam = $training->exam()->create([
                'title' => $request->input('exam.title'),
                'description' => $request->input('exam.description'),
                'passing_score' => $request->input('exam.passing_score'),
                'created_by' => Auth::id(),
                'is_approved' => Auth::user()->isHrAdmin() || Auth::user()->isHrCoordinator(),
                'time_limit_minutes' => $request->input('exam.time_limit_minutes'),
                'max_attempts' => $request->input('exam.max_attempts'),
                'randomize_questions' => (bool)$request->input('exam.randomize_questions'),
                'num_random_questions' => $request->input('exam.num_random_questions'),
                'shuffle_options' => (bool)$request->input('exam.shuffle_options'),
            ]);

            if (Auth::user()->isHrAdmin() || Auth::user()->isHrCoordinator()) {
                $exam->update(['approved_by' => Auth::id()]);
            }

            foreach ($request->input('exam.questions') as $question) {
                $exam->questions()->create([
                    'question' => $question['question'],
                    'options' => $question['options'],
                    'correct_answer' => $question['correct_answer'],
                    'points' => $question['points'] ?? 1,
                ]);
            }
        }

        // Log the activity
        $this->logTrainingActivity('created', "Training '{$training->title}' was created", $training->department_id, null, $training->toArray());

        return redirect()->route('trainings.index')
            ->with('success', 'Training created successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error creating training: ' . $e->getMessage())
                ->withInput();
        }
    }

    private function createSingleTraining(Request $request, array $validated, string $status, int $departmentId): void
    {
        $training = Training::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'department_id' => $departmentId,
            'created_by' => auth()->id(),
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'grace_period_days' => $request->input('grace_period_days'),
            'video_link' => $validated['video_link'] ?? null,
            'video_viewable' => $request->boolean('video_viewable', true),
            'video_downloadable' => $request->boolean('video_downloadable', true),
            'create_exam' => $validated['create_exam'] ?? false,
            'status' => $status,
            'grace_period_days' => $validated['grace_period_days'] ?? null,
            'training_type' => $request->input('training_type', 'employee')
        ]);

        // Assign selected employees
        if ($request->has('assigned_employees')) {
            foreach ($request->assigned_employees as $employeeId) {
                $training->enrollments()->updateOrCreate(
                    ['user_id' => $employeeId],
                    [
                        'status' => 'pending',
                        'role' => 'participant',
                        'assigned_by' => Auth::id(),
                        'assigned_at' => now()
                    ]
                );
            }
        }

        // Assign facilitators (HR Coordinator only)
        if ($request->has('assigned_coordinators')) {
            foreach ($request->assigned_coordinators as $facilitatorId) {
                $user = \App\Models\User::find($facilitatorId);
                if (!$user || $user->role !== 'hr_coordinator') { continue; }
                $training->enrollments()->updateOrCreate(
                    ['user_id' => $facilitatorId],
                    [
                        'status' => 'approved',
                        'role' => 'facilitator',
                        'assigned_by' => Auth::id(),
                        'assigned_at' => now()
                    ]
                );
            }
        }

        // Materials and video upload
        if ($request->hasFile('materials')) {
            foreach ($request->file('materials') as $file) {
                $path = $file->store('trainings/' . $training->id);
                $training->materials()->create([
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }
        }

        if ($request->hasFile('video_file')) {
            $videoFile = $request->file('video_file');
            $path = $videoFile->store('trainings/' . $training->id . '/videos');
            $training->materials()->create([
                'file_path' => $path,
                'original_name' => $videoFile->getClientOriginalName(),
                'file_type' => $videoFile->getClientMimeType(),
                'file_size' => $videoFile->getSize(),
            ]);
        }

        $this->logTrainingActivity('created', "Training '{$training->title}' was created", $training->department_id, null, $training->toArray());
    }

    public function show(Training $training)
    {
        $training->load(['department', 'creator', 'approver', 'enrollments', 'exams', 'materials', 'employees', 'assignedCoordinators']);
        $modules = $training->modules()->with(['materials', 'quizQuestions', 'quizAttempts', 'exam'])->orderBy('order')->get();

        // Get the current user's enrollment for this training
        $enrollment = $training->enrollments->where('user_id', auth()->id())->first();

        // Check if user has started any exam for this training (for non-HR users)
        $hasStartedExam = false;
        $incompleteExam = null;
        
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            foreach ($modules as $module) {
                if ($module->has_exam && $module->exam) {
                    $examAttempt = $module->exam->attempts()
                        ->where('user_id', auth()->id())
                        ->latest()
                        ->first();
                    if ($examAttempt) {
                        // Check if exam is in progress (not passed and not submitted)
                        $isInProgress = !$examAttempt->is_passed && 
                                      (!isset($examAttempt->answers['_submitted']) || !$examAttempt->answers['_submitted']);
                        if ($isInProgress) {
                            $hasStartedExam = true;
                            $incompleteExam = $module->exam;
                            break;
                        }
                    }
                }
            }
        }

        // Get the latest exam attempt for the current user if there's an exam
        $attempt = null;
        if ($training->exam) {
            $attempt = $training->exam->attempts()
                ->where('user_id', auth()->id())
                ->latest()
                ->first();
        }

        // Ensure video_link is properly set
        if (!$training->video_link && $training->materials->isNotEmpty()) {
            $videoMaterial = $training->materials->first(function($material) {
                return str_starts_with($material->file_type, 'video/');
            });
            if ($videoMaterial) {
                $training->video_link = route('trainings.materials.view', [$training, $videoMaterial]);
            }
        }

        return view('trainings.show', compact(
            'training',
            'modules',
            'enrollment',
            'attempt',
            'hasStartedExam',
            'incompleteExam'
        ));
    }

    public function module(Training $training, $moduleId)
    {
        $training->load(['department', 'creator', 'approver', 'enrollments']);
        $modules = $training->modules()->with(['materials', 'quizQuestions', 'quizAttempts'])->orderBy('order')->get();
        
        // Fetch current module robustly by ID
        $currentModule = $training->modules()->with(['materials', 'quizQuestions', 'quizAttempts'])->find($moduleId);
        if (!$currentModule) {
            return redirect()->route('trainings.show', $training)
                ->with('error', 'Module not found.');
        }

        $previousModule = null;
        $nextModule = null;
        $currentIndex = $modules->search(fn($m) => $m->id == $currentModule->id);
        if ($currentIndex > 0) {
            $previousModule = $modules[$currentIndex - 1];
        }
        if ($currentIndex !== false && $currentIndex < $modules->count() - 1) {
            $nextModule = $modules[$currentIndex + 1];
        }

        // Get the current user's enrollment for this training
        $enrollment = $training->enrollments->where('user_id', auth()->id())->first();

        return view('trainings.show', compact(
            'training',
            'modules',
            'currentModule',
            'previousModule',
            'nextModule',
            'enrollment'
        ));
    }

    public function viewModule(Training $training, $moduleId)
    {
        $module = $training->modules()->with(['materials', 'quizQuestions'])->findOrFail($moduleId);
        $totalModules = $training->modules->count();

        // Lock: after deadline (including grace), block access for non-admin/head users
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrHead()) {
            try {
                if (method_exists($training, 'isLocked') && $training->isLocked()) {
                    return redirect()->route('trainings.show', $training)
                        ->with('error', 'This training has ended and is now locked. You can no longer access modules or exams.');
                }
            } catch (\Throwable $e) {
                // Fail open if lock check errors
            }
        }
        
        // Check if user has started any exam for this training
        $hasStartedExam = false;
        $incompleteExam = null;
        
        foreach ($training->modules as $trainingModule) {
            if ($trainingModule->has_exam && $trainingModule->exam) {
                $examAttempt = $trainingModule->exam->attempts()
                    ->where('user_id', auth()->id())
                    ->latest()
                    ->first();
                if ($examAttempt) {
                    // Check if exam is in progress (not passed and not submitted)
                    $isInProgress = !$examAttempt->is_passed && 
                                  (!isset($examAttempt->answers['_submitted']) || !$examAttempt->answers['_submitted']);
                    if ($isInProgress) {
                        $hasStartedExam = true;
                        $incompleteExam = $trainingModule->exam;
                        break;
                    }
                }
            }
        }
        
        // If user has started an exam but not completed it, redirect with notification
        if ($hasStartedExam && $incompleteExam) {
            return redirect()->route('trainings.show', $training)
                ->with('warning', 'You have started an exam for this training. Please complete the exam before accessing other modules.');
        }
        
        // If enrollment is completed, show 100%
        $enrollment = $training->enrollments()->where('user_id', auth()->id())->first();
        if ($enrollment && $enrollment->status === 'completed') {
            $progress = 100;
            $completedModules = $totalModules; 
        } else {
        $completedModules = $training->modules->filter(function($mod) {
            return $mod->isCompletedByUser(auth()->id());
        })->count();
        $progress = $totalModules > 0 ? round(($completedModules / $totalModules) * 100) : 0;
        }

        return view('trainings.modules.view', compact('training', 'module', 'totalModules', 'completedModules', 'progress'));
    }

    public function trackTime(Training $training, $moduleId)
    {
        $module = $training->modules->firstWhere('id', $moduleId);
        
        if (!$module) {
            return response()->json(['error' => 'Module not found'], 404);
        }

        // Update the time spent on the module
        $module->update([
            'time_spent' => $module->time_spent + request('time_spent', 0)
        ]);

        return response()->json(['success' => true]);
    }

    public function edit(Training $training)
    {
        return view('trainings.edit', compact('training'));
    }

    public function update(Request $request, Training $training)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'department_id' => 'required|exists:departments,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'grace_period_days' => 'nullable|integer|min:0|max:60',
            'materials.*' => 'nullable|file|max:10240', // 10MB max per file
            'video_file' => 'nullable|file|mimes:mp4,mov,avi|max:51200', // 50MB max for video
            'video_link' => 'nullable|url|max:255',
            'video_viewable' => 'nullable|boolean',
            'video_downloadable' => 'nullable|boolean',
        ]);

        // Coordinators can only update trainings within their assigned departments
        if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) {
            $allowedDeptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
            if (!in_array($training->department_id, $allowedDeptIds) || !in_array($validated['department_id'], $allowedDeptIds)) {
                return redirect()->back()->with('error', 'You can only update trainings for your assigned departments.');
            }
        }

        $validated['video_viewable'] = $request->boolean('video_viewable', true);
        $validated['video_downloadable'] = $request->boolean('video_downloadable', true);

        if ($request->hasFile('materials')) {
            foreach ($request->file('materials') as $file) {
                $path = $file->store('trainings/' . $training->id);
                $training->materials()->create([
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }
        }

        // Handle video file upload
        if ($request->hasFile('video_file')) {
            $videoFile = $request->file('video_file');
            $path = $videoFile->store('trainings/' . $training->id . '/videos');
            $training->materials()->create([
                'file_path' => $path,
                'original_name' => $videoFile->getClientOriginalName(),
                'file_type' => $videoFile->getClientMimeType(),
                'file_size' => $videoFile->getSize(),
            ]);
        }

        $training->update($validated + [
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'grace_period_days' => $request->input('grace_period_days'),
            'is_priority' => $request->boolean('is_priority', false),
        ]);

        return redirect()->route('trainings.index')
            ->with('success', 'Training updated successfully.');
    }

    public function destroy(Training $training)
    {
        $training->delete();
        return redirect()->route('trainings.index', ['archived' => 1])
            ->with('success', 'Training archived successfully.');
    }

    public function restore($id)
    {
        $training = Training::withTrashed()->findOrFail($id);
        $training->restore();
        return redirect()->route('trainings.index')->with('success', 'Training restored successfully.');
    }

    public function download(Training $training, \App\Models\TrainingMaterial $material)
    {
        // Check if the material belongs to the training
        if ($material->training_id !== $training->id) {
            abort(404);
        }

        // Check if the file exists
        if (!Storage::exists($material->file_path)) {
            abort(404);
        }

        // Check if the file is a video
        $isVideo = str_starts_with($material->file_type, 'video/');
        
        // If it's a video, check if downloading is allowed (default allow when null)
        $canDownload = $training->video_downloadable;
        if ($canDownload === null) {
            $canDownload = true;
        }
        if ($isVideo && !$canDownload) {
            abort(403, 'Video downloading is not allowed for this training.');
        }

        return Storage::download($material->file_path, $material->original_name);
    }

    public function view(Training $training, \App\Models\TrainingMaterial $material)
    {
        // Check if the material belongs to the training
        if ($material->training_id !== $training->id) {
            abort(404);
        }

        // Check if the file exists
        if (!Storage::exists($material->file_path)) {
            abort(404);
        }

        // Check if the file is a video
        $isVideo = str_starts_with($material->file_type, 'video/');
        
        // If it's a video, check if viewing is allowed (default allow when null)
        $canView = $training->video_viewable;
        if ($canView === null) {
            $canView = true;
        }
        if ($isVideo && !$canView) {
            abort(403, 'Video viewing is not allowed for this training.');
        }

        // Get the file content
        $file = Storage::get($material->file_path);
        
        // Determine the content type (fallback to Storage mime type if missing)
        $contentType = $material->file_type ?: (Storage::mimeType($material->file_path) ?? 'application/octet-stream');
        
        // Use inline disposition for viewable types (video, pdf, images)
        $isPdf = str_starts_with($contentType, 'application/pdf');
        $isImage = str_starts_with($contentType, 'image/');
        $disposition = ($isVideo || $isPdf || $isImage) ? 'inline' : 'attachment';
        
        // Return the file with appropriate headers
        return response($file, 200)
            ->header('Content-Type', $contentType)
            ->header('Content-Disposition', $disposition . '; filename="' . $material->original_name . '"');
    }

    public function myTrainings()
    {
        $enrollments = TrainingEnrollment::where('user_id', auth()->id())
            ->whereIn('status', ['pending', 'assigned', 'approved', 'completed'])
            ->with(['training.department', 'training.exam', 'training.modules', 'assignedBy'])
            ->get()
            ->map(function ($enrollment) {
                if ($enrollment->isInProgress()) {
                    $enrollment->status = 'in_progress';
                }
                return $enrollment;
            });

        return view('trainings.my_trainings', compact('enrollments'));
    }

    public function assignedTrainings()
    {
        // For HR coordinators, show trainings they are assigned to facilitate
        if (auth()->user()->isHrCoordinator()) {
            $enrollments = TrainingEnrollment::where('user_id', auth()->id())
                ->where('role', 'facilitator')  // Only show trainings where they are facilitators
                ->whereIn('status', ['pending', 'assigned', 'approved', 'completed'])
                ->with(['training.department', 'training.exam', 'training.modules', 'assignedBy'])
                ->get()
                ->map(function ($enrollment) {
                    if ($enrollment->isInProgress()) {
                        $enrollment->status = 'in_progress';
                    }
                    return $enrollment;
                });

            return view('trainings.assigned_trainings', compact('enrollments'));
        }

        return redirect()->route('trainings.my-trainings');
    }

    public function trainingsToFacilitate(Request $request)
    {
        if (!auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to view this page.');
        }

        $query = Training::with(['department', 'materials', 'enrollments'])
            ->where('status', 'approved');

        // HR Coordinator: scope to assigned departments
        if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) {
            $assignedDeptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
            if (!empty($assignedDeptIds)) {
                $query->where(function($q) use ($assignedDeptIds) {
                    $q->whereIn('department_id', $assignedDeptIds)
                      ->orWhere('applies_to_all', true);
                });
            } else {
                $query->where('applies_to_all', true);
            }
            // Exclude trainings where the coordinator is only a participant (e.g., HR trainings they are taking)
            $query->whereDoesntHave('enrollments', function($q) {
                $q->where('user_id', auth()->id())
                  ->where('role', 'participant');
            });
        }
        
        // HR Head: can manage all trainings in their assigned department(s)
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin()) {
            $query->where(function($q) {
                // Show all trainings in their department
                $q->where('department_id', auth()->user()->department_id)
                  // Show global trainings
                  ->orWhere('applies_to_all', true);
            });
        }

        // Filtering by department
        if ($request->filled('department_id')) {
            if ($request->department_id === 'all') {
                $query->where('applies_to_all', true);
            } else {
                $query->where('department_id', $request->department_id);
            }
        }

        // Filtering archived; default to non-archived
        if ($request->boolean('archived')) {
            $query->onlyTrashed();
        } else {
            $query->whereNull('deleted_at');
        }

        $trainings = $query->latest()->paginate(12)->appends($request->query());

        // Limit department list for coordinators to their assignments
        $deptQuery = \App\Models\Department::where('status', 'approved');
        if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) {
            $assignedDeptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
            $deptQuery->whereIn('id', $assignedDeptIds ?: [-1]);
        }
        // HR Head: only show their own department
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin()) {
            $deptQuery->where('id', auth()->user()->department_id);
        }
        $departments = $deptQuery->get();

        return view('trainings.trainings_to_facilitate', compact('trainings', 'departments'));
    }

    public function assignEmployees(Request $request, Training $training)
    {
        // Check if user is authorized to manage this training
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrHead()) {
            if (auth()->user()->isHrCoordinator()) {
                // Coordinator can only assign employees for training in their departments
                $allowedDeptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
                if (!in_array($training->department_id, $allowedDeptIds)) {
                    return redirect()->back()->with('error', 'You can only manage assignments for trainings in your departments.');
                }
            } else {
                return redirect()->back()->with('error', 'You are not authorized to assign employees to this training.');
            }
        }
        
        // HR Head can assign employees to trainings in their department
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin()) {
            $isInSameDepartment = $training->department_id === auth()->user()->department_id;
            $isGlobalTraining = $training->applies_to_all;
            $isHrTraining = $training->department->name === 'Human Resources' || $training->training_type === 'hr';
            
            if (!$isInSameDepartment && !$isGlobalTraining && !$isHrTraining) {
                return redirect()->back()->with('error', 'You can only manage assignments for trainings in your department.');
            }
        }

        $request->validate([
            'employee_ids' => 'nullable|array',
            'employee_ids.*' => 'exists:users,id'
        ]);

        $employeeIds = $request->input('employee_ids', []);

        // Get the IDs of employees currently assigned to this training
        $currentAssignedIds = $training->employees->pluck('id')->toArray();

        // Employees to detach (currently assigned but not in submitted list)
        $employeesToDetach = array_diff($currentAssignedIds, $employeeIds);

        // Detach employees not in the submitted list (set their status to 'rejected')
        TrainingEnrollment::where('training_id', $training->id)
            ->whereIn('user_id', $employeesToDetach)
            ->update(['status' => 'rejected']);

        // Employees to attach (in submitted list but not currently assigned, or assigned with 'rejected' status)
        $newlyAssignedEmployees = [];
        foreach ($employeeIds as $employeeId) {
            $employee = \App\Models\User::find($employeeId);
            if (!$employee) {
                continue;
            }

            // If this is an employee training, only allow employees from the same department
            if (($training->training_type ?? 'employee') === 'employee') {
                // For global trainings, allow employees from any department
                $requiresSameDepartment = !$training->applies_to_all;
                if (
                    $employee->role !== 'employee' ||
                    ($requiresSameDepartment && $employee->department_id !== $training->department_id)
                ) {
                    continue;
                }
                $role = 'participant';
            } else {
                // HR trainings: only allow HR coordinators
                if ($employee->role !== 'hr_coordinator') {
                    continue;
                }
                // HR coordinators can only assign within the training's department
                if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) {
                    if ($employee->department_id !== $training->department_id) {
                        continue;
                    }
                }
                $role = 'participant'; // HR coordinators are participants in HR trainings
            }
            
            $enrollment = TrainingEnrollment::updateOrCreate(
                [
                    'user_id' => $employeeId,
                    'training_id' => $training->id
                ],
                [
                    'status' => 'pending',
                    'role' => $role,
                    'assigned_by' => auth()->id(),
                    'assigned_at' => now()
                ]
            );
            
            // Track newly assigned employees for notifications
            if (!in_array($employeeId, $currentAssignedIds)) {
                $newlyAssignedEmployees[] = $employeeId;
            }
        }
        
        // Send notifications to newly assigned employees
        if (!empty($newlyAssignedEmployees)) {
            $employees = \App\Models\User::whereIn('id', $newlyAssignedEmployees)->get();
            foreach ($employees as $employee) {
                $employee->notify(new \App\Notifications\TrainingAssignedNotification($training));
            }
        }

        // Log the activity
        $this->logTrainingActivity('employees_assigned', "Employees assigned to training '{$training->title}'", $training->department_id, $currentAssignedIds, $employeeIds);

        return redirect()->route('trainings.show', $training)
            ->with('success', 'Employee assignments updated successfully.');
    }

    public function assignFacilitators(Request $request, Training $training)
    {
        // Authorization: HR Admin or HR Head
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrHead()) {
            return redirect()->back()->with('error', 'You are not authorized to assign facilitators to this training.');
        }

        // HR Head can manage facilitators for all trainings in their department
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin()) {
            $isInSameDepartment = $training->department_id === auth()->user()->department_id;
            $isGlobalTraining = $training->applies_to_all;
            $isHrTraining = $training->department->name === 'Human Resources' || $training->training_type === 'hr';
            
            if (!$isInSameDepartment && !$isGlobalTraining && !$isHrTraining) {
                return redirect()->back()->with('error', 'You can only manage facilitators for trainings in your department.');
            }
        }

        $request->validate([
            'facilitator_ids' => 'nullable|array',
            'facilitator_ids.*' => 'exists:users,id'
        ]);

        $facilitatorIds = $request->input('facilitator_ids', []);

        // Current facilitators
        $currentFacilitatorIds = $training->enrollments()
            ->where('role', 'facilitator')
            ->pluck('user_id')
            ->toArray();

        // Determine removals
        $toRemove = array_diff($currentFacilitatorIds, $facilitatorIds);
        if (!empty($toRemove)) {
            TrainingEnrollment::where('training_id', $training->id)
                ->whereIn('user_id', $toRemove)
                ->where('role', 'facilitator')
                ->update(['status' => 'rejected']);
        }

        // Add/update facilitators
        foreach ($facilitatorIds as $userId) {
            $user = \App\Models\User::find($userId);
            if (!$user) { continue; }

            // HR Head constraints: can only assign HR Coordinators in their own department
            if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin()) {
                if ($user->role !== 'hr_coordinator') { continue; }
                if ($user->department_id !== auth()->user()->department_id) { continue; }
            }
            
            // General validation: only allow HR Coordinators to be assigned as facilitators
            // (HR Heads are automatically assigned to manage trainings in their department)
            if ($user->role !== 'hr_coordinator') { continue; }

            $training->enrollments()->updateOrCreate(
                ['user_id' => $userId],
                [
                    'status' => 'approved',
                    'role' => 'facilitator',
                    'assigned_by' => auth()->id(),
                    'assigned_at' => now()
                ]
            );
        }

        $this->logTrainingActivity('facilitators_assigned', "Facilitators updated for training '{$training->title}'", $training->department_id, $currentFacilitatorIds, $facilitatorIds);

        return redirect()->route('trainings.show', $training)
            ->with('success', 'Facilitator assignments updated successfully.');
    }

    public function removeEmployee(Training $training, $employeeId)
    {
        $enrollment = TrainingEnrollment::where('training_id', $training->id)
            ->where('user_id', $employeeId)
            ->first();

        if ($enrollment) {
            $enrollment->delete();
            return redirect()->back()->with('success', 'Employee removed from training.');
        }

        return redirect()->back()->with('error', 'Employee not found in this training.');
    }

    public function removeFacilitator(Training $training, $facilitatorId)
    {
        // Authorization: HR Admin or HR Head
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrHead()) {
            return redirect()->back()->with('error', 'You are not authorized to remove facilitators from this training.');
        }

        // HR Head can remove facilitators for all trainings in their department
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin()) {
            $isInSameDepartment = $training->department_id === auth()->user()->department_id;
            $isGlobalTraining = $training->applies_to_all;
            $isHrTraining = $training->department->name === 'Human Resources' || $training->training_type === 'hr';
            
            if (!$isInSameDepartment && !$isGlobalTraining && !$isHrTraining) {
                return redirect()->back()->with('error', 'You can only manage facilitators for trainings in your department.');
            }
        }

        $enrollment = TrainingEnrollment::where('training_id', $training->id)
            ->where('user_id', $facilitatorId)
            ->where('role', 'facilitator')
            ->first();

        if ($enrollment) {
            $facilitatorName = $enrollment->user->name;
            $enrollment->delete();
            
            // Log the activity
            $this->logTrainingActivity('facilitator_removed', "Facilitator '{$facilitatorName}' removed from training '{$training->title}'", $training->department_id, [$facilitatorId], []);
            
            return redirect()->back()->with('success', 'Facilitator removed from training.');
        }

        return redirect()->back()->with('error', 'Facilitator not found in this training.');
    }

    public function storeModule(Request $request, Training $training)
    {
        \Log::info('storeModule called', [
            'user_id' => auth()->id(),
            'training_id' => $training->id,
            'request_data' => $request->all()
        ]);

        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to add modules.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'content' => 'required|string',
            'duration' => 'required|integer|min:1',
            'order' => 'nullable|integer|min:1',
            'video_link' => 'nullable|url|max:255',
            'video_viewable' => 'nullable|boolean',
            'video_downloadable' => 'nullable|boolean',
            'module_files.*' => 'nullable|file|max:10240', // 10MB max per file
        ]);

        // Convert checkbox values to boolean
        $validated['video_viewable'] = $request->boolean('video_viewable', true);
        $validated['video_downloadable'] = $request->boolean('video_downloadable', true);

        \Log::info('Validation data', [
            'title' => $validated['title'],
            'duration' => $validated['duration']
        ]);

        try {
            $module = $training->modules()->create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? '',
                'content' => $validated['content'],
                'duration' => $validated['duration'],
                'order' => $validated['order'] ?? ($training->modules()->max('order') + 1),
                'video_link' => $validated['video_link'] ?? null,
                'video_viewable' => $validated['video_viewable'],
                'video_downloadable' => $validated['video_downloadable']
            ]);
            
            if (!$module) {
                return redirect()->back()
                    ->with('error', 'Failed to create module. Please try again.')
                    ->withInput();
            }

            // Save uploaded files for the module
            if ($request->hasFile('module_files')) {
                foreach ($request->file('module_files') as $file) {
                    $path = $file->store('modules/' . $module->id);
                    $module->materials()->create([
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'file_type' => $file->getClientMimeType(),
                        'file_size' => $file->getSize(),
                        'training_id' => $training->id,
                        'module_id' => $module->id,
                    ]);
                }
            }


            return redirect()->route('trainings.show', $training)
                ->with('success', 'Module added successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error creating module: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function createModule(Training $training)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.show', $training)
                ->with('error', 'You are not authorized to add modules to this training.');
        }
        return view('trainings.modules.create', compact('training'));
    }

    public function completeModule(Training $training, $moduleId)
    {
        $module = $training->modules()->findOrFail($moduleId);
        
        // Check if user is assigned to the training
        $isAssigned = $training->employees()->where('users.id', auth()->id())->exists();

        if (!$isAssigned) {
            return redirect()->back()->with('error', 'You must be assigned to this training to complete modules.');
        }

        // Prevent HR Coordinators from completing trainings they facilitate
        if (auth()->user()->isHrCoordinator() && $training->isFacilitatedBy(auth()->id())) {
            return redirect()->back()->with('error', 'You cannot complete trainings you are assigned to facilitate. You can only facilitate these trainings.');
        }

        // Deadline check with grace period
        $deadline = $training->end_date ? $training->end_date->copy() : null;
        if ($deadline && $training->grace_period_days) {
            $deadline = $deadline->addDays($training->grace_period_days);
        }
        if ($deadline && now()->greaterThan($deadline)) {
            return redirect()->back()->with('error', 'This training (including grace period) has ended. You can no longer complete modules.');
        }

        // If module has an exam, check if user has passed it
        if ($module->has_exam && $module->exam) {
            $latestAttempt = $module->exam->attempts()
                ->where('user_id', auth()->id())
                ->latest()
                ->first();

            if (!$latestAttempt || !$latestAttempt->is_passed) {
                return redirect()->back()->with('error', 'You must pass the module exam before marking it as complete.');
            }
        }

        // Check if already completed
        if ($module->isCompletedByUser(auth()->id())) {
            return redirect()->back()->with('info', 'This module is already marked as complete.');
        }

        // Mark module as complete
            $module->completions()->create([
                'user_id' => auth()->id(),
            'completed_at' => now()
        ]);

        // Check if all modules are completed
        $totalModules = $training->modules->count();
        $completedModules = $training->modules->filter(function($mod) {
            return $mod->isCompletedByUser(auth()->id());
        })->count();

        if ($completedModules === $totalModules) {
            // All modules completed, check if exams are required
            $exams = $training->exams()->where('is_approved', true)->get();
            
            if ($exams->isNotEmpty()) {
                // Check if user has passed ALL exams
                $allExamsPassed = true;
                foreach ($exams as $exam) {
                    if (!$exam->hasPassingAttempt()) {
                        $allExamsPassed = false;
                        break;
                    }
                }
                
                if (!$allExamsPassed) {
                    return redirect()->route('trainings.show', $training)
                        ->with('info', 'All modules completed! Please take and pass all exams to complete this training.');
                }
            }
            
            // All modules completed and all exams passed (if required), mark training as complete
            $training->enrollments()->updateOrCreate(
                ['user_id' => auth()->id()],
                ['status' => 'completed', 'completed_at' => now()]
            );
            
            return redirect()->route('trainings.show', $training)
                ->with('success', 'Congratulations! You have completed this training.');
        }

        return redirect()->back()->with('success', 'Module marked as complete.');
    }

    public function complete(Training $training)
    {
        try {
            // Check if user is enrolled in the training
            $enrollment = TrainingEnrollment::where('user_id', auth()->id())
                ->where('training_id', $training->id)
                ->first();

            if (!$enrollment) {
                Log::info('Training completion check: Enrollment not found', [
                    'user_id' => auth()->id(),
                    'training_id' => $training->id
                ]);
                return response()->json(['error' => 'You are not enrolled in this training.'], 403);
            }

            // Prevent HR Coordinators from completing trainings they facilitate
            if (auth()->user()->isHrCoordinator() && $training->isFacilitatedBy(auth()->id())) {
                return response()->json(['error' => 'You cannot complete trainings you are assigned to facilitate. You can only facilitate these trainings.'], 403);
            }
            Log::info('Training completion check: Enrollment found', [
                'user_id' => auth()->id(),
                'training_id' => $training->id,
                'enrollment_status' => $enrollment->status
            ]);

            // Deadline check with grace period
            $deadline = $training->end_date ? $training->end_date->copy() : null;
            if ($deadline && $training->grace_period_days) {
                $deadline = $deadline->addDays($training->grace_period_days);
            }
            if ($deadline && now()->greaterThan($deadline)) {
                return response()->json(['error' => 'This training (including grace period) has ended. You can no longer mark it as complete.'], 403);
            }

            // Check if all modules are completed
            $allModulesCompleted = $training->modules->every(function($module) {
                return $module->isCompletedByUser(auth()->id());
            });

            Log::info('Training completion check: All modules completed status', [
                'training_id' => $training->id,
                'all_modules_completed' => $allModulesCompleted
            ]);

            if (!$allModulesCompleted) {
                return response()->json(['error' => 'Please complete all modules before marking the training as complete.'], 403);
            }

            // Check if all module exams are passed
            $modulesWithExams = $training->modules()->where('has_exam', true)->get();
            $allModuleExamsPassed = true;
            foreach ($modulesWithExams as $module) {
                if ($module->exam) {
                    $latestExamAttempt = $module->exam->attempts()
                        ->where('user_id', auth()->id())
                        ->latest()
                        ->first();

                    if (!$latestExamAttempt || !$latestExamAttempt->is_passed) {
                        $allModuleExamsPassed = false;
                        Log::info('Training completion check: Module exam not passed', [
                            'training_id' => $training->id,
                            'module_id' => $module->id,
                            'exam_id' => $module->exam->id,
                            'user_id' => auth()->id(),
                            'latest_attempt_exists' => (bool)$latestExamAttempt,
                            'latest_attempt_passed' => $latestExamAttempt ? $latestExamAttempt->is_passed : false
                        ]);
                        break; // Exit loop early if one exam is not passed
                    }
                    Log::info('Training completion check: Module exam passed', [
                        'training_id' => $training->id,
                        'module_id' => $module->id,
                        'exam_id' => $module->exam->id,
                        'user_id' => auth()->id()
                    ]);
                }
            }

            Log::info('Training completion check: All module exams passed status', [
                'training_id' => $training->id,
                'all_module_exams_passed' => $allModuleExamsPassed
            ]);

            if (!$allModuleExamsPassed) {
                return response()->json([
                    'error' => 'Please pass all module exams before marking the training as complete.',
                    'exam_required' => true
                ], 403);
            }

            // Check if all exams are completed with passing score
            $exams = $training->exams()->where('is_approved', true)->get();
            
            if ($exams->isNotEmpty()) {
                $allExamsPassed = true;
                foreach ($exams as $exam) {
                    $examHasPassingAttempt = $exam->hasPassingAttempt();
                    Log::info('Training completion check: Exam status', [
                        'training_id' => $training->id,
                        'user_id' => auth()->id(),
                        'exam_id' => $exam->id,
                        'exam_title' => $exam->title,
                        'passing_score' => $exam->passing_score,
                        'exam_has_passing_attempt' => $examHasPassingAttempt
                    ]);

                    if (!$examHasPassingAttempt) {
                        $allExamsPassed = false;
                        break;
                    }
                }

                if (!$allExamsPassed) {
                    return response()->json([
                        'error' => 'Please complete and pass all exams before marking the training as complete.',
                        'exam_required' => true
                    ], 403);
                }
            } else {
                Log::info('Training completion check: No exams required for training', [
                    'training_id' => $training->id,
                    'user_id' => auth()->id()
                ]);
            }

            // Mark training as completed
            $enrollment->update([
                'status' => 'completed',
                'completed_at' => now()
            ]);

            Log::info('Training completion check: Training marked as completed', [
                'training_id' => $training->id,
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'message' => 'Training completed successfully!',
                'redirect' => route('trainings.show', $training)
            ]);
        } catch (\Exception $e) {
            Log::error('Error completing training: ' . $e->getMessage(), [
                'exception' => $e,
                'training_id' => $training->id,
                'user_id' => auth()->id()
            ]);
            return response()->json(['error' => 'An error occurred while completing the training. Please try again.'], 500);
        }
    }

    public function submitModuleQuiz(Request $request, Training $training, $moduleId)
    {
        // dd($request->all()); // Temporarily dump request data for debugging

        Log::info('submitModuleQuiz: Starting quiz submission process', [
            'user_id' => auth()->id(),
            'training_id' => $training->id,
            'module_id' => $moduleId,
            'request_data' => $request->all()
        ]);

        // Debug user information
        $user = auth()->user();
        Log::info('submitModuleQuiz: User details', [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->role,
            'is_hr_admin' => $user->isHrAdmin(),
            'is_hr_coordinator' => $user->isHrCoordinator(),
            'is_employee' => $user->isEmployee(),
        ]);

        // Check authorization using policy
        $this->authorize('takeQuiz', $training);
        
        $module = $training->modules()->findOrFail($moduleId);
        
        try {
            // Check if user is enrolled in the training
            $enrollment = TrainingEnrollment::where('user_id', auth()->id())
                ->where('training_id', $training->id)
                ->first();

            Log::info('submitModuleQuiz: Enrollment check', [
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
                Log::warning('submitModuleQuiz: User not enrolled', ['user_id' => auth()->id(), 'training_id' => $training->id]);
                return redirect()->back()->with('error', 'You must be enrolled in this training to take the quiz.');
            }

            if (!in_array($enrollment->status, ['pending', 'assigned', 'approved', 'completed'])) {
                Log::warning('submitModuleQuiz: Invalid enrollment status', ['user_id' => auth()->id(), 'status' => $enrollment->status]);
                return redirect()->back()->with('error', 'You must be enrolled in this training to take the quiz.');
            }
            
            $questions = $module->quizQuestions;
            
            // Log::info('submitModuleQuiz: Quiz questions data', [
            //     'module_id' => $module->id,
            //     'questions_count' => $questions->count(),
            //     'questions_ids' => $questions->pluck('id')->toArray(),
            //     'submitted_answers_count' => count($request->input('answers', [])),
            //     'submitted_answers_keys' => array_keys($request->input('answers', []))
            // ]);

            // Validate answers
            Log::info('submitModuleQuiz: Attempting validation');
            $request->validate([
                'answers' => 'required|array',
                'answers.*' => 'required|in:A,B,C,D'
            ]);
            Log::info('submitModuleQuiz: Validation successful');

            $answers = $request->input('answers');
            $score = 0;
            $total = count($questions);

            // Check answers
            foreach ($questions as $question) {
                if (isset($answers[$question->id]) && $answers[$question->id] === $question->correct_answer) {
                    $score++;
                }
            }

            // Calculate percentage
            $percentage = ($score / $total) * 100;
            $passed = $percentage >= 70; // 70% passing score

            // Store quiz attempt
            Log::info('submitModuleQuiz: Storing quiz attempt', [
                'user_id' => auth()->id(),
                'module_id' => $moduleId,
                'score' => $score,
                'is_passed' => $passed
            ]);
            $module->quizAttempts()->create([
                'user_id' => auth()->id(),
                'score' => $score,
                'is_passed' => $passed,
                'answers' => $answers,
                'completed_at' => now()
            ]);
            Log::info('submitModuleQuiz: Quiz attempt stored successfully');

            if ($passed) {
                Log::info('submitModuleQuiz: Quiz passed, redirecting with success.', ['percentage' => $percentage]);
                return redirect()->back()->with('success', 'Congratulations! You passed the quiz with a score of ' . $percentage . '%');
            } else {
                Log::info('submitModuleQuiz: Quiz failed, redirecting with error.', ['percentage' => $percentage]);
                return redirect()->back()->with('error', 'You did not pass the quiz. Your score was ' . $percentage . '%. You need 70% to pass.');
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('submitModuleQuiz: Validation failed', [
                'user_id' => auth()->id(),
                'training_id' => $training->id,
                'module_id' => $moduleId,
                'errors' => $e->errors(),
                'exception' => $e->getMessage()
            ]);
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('submitModuleQuiz: An unexpected error occurred', [
                'user_id' => auth()->id(),
                'training_id' => $training->id,
                'module_id' => $moduleId,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'An unexpected error occurred during quiz submission. Please try again.');
        }
    }

    public function retakeModuleQuiz(Training $training, $moduleId)
    {
        $module = $training->modules()->findOrFail($moduleId);
        
        // Check if user is enrolled in the training
        $enrollment = TrainingEnrollment::where('user_id', auth()->id())
            ->where('training_id', $training->id)
            ->first();

        if (!$enrollment) {
            return redirect()->back()->with('error', 'You must be enrolled in this training to retake the quiz.');
        }

        if (!in_array($enrollment->status, ['pending', 'assigned', 'approved', 'completed'])) {
            return redirect()->back()->with('error', 'You must be enrolled in this training to retake the quiz.');
        }
        
        // Delete previous attempts
        $module->quizAttempts()->where('user_id', auth()->id())->delete();
        
        return redirect()->back()->with('success', 'You can now retake the quiz.');
    }

    public function takeModuleQuiz(Training $training, $moduleId)
    {
        $this->authorize('takeQuiz', $training);

        $module = $training->modules()->findOrFail($moduleId);

        // Check if user is enrolled in the training
        $enrollment = TrainingEnrollment::where('user_id', auth()->id())
            ->where('training_id', $training->id)
            ->first();

        if (!$enrollment) {
            return redirect()->back()->with('error', 'You must be enrolled in this training to take the quiz.');
        }

        if (!in_array($enrollment->status, ['pending', 'assigned', 'approved', 'completed'])) {
            return redirect()->back()->with('error', 'You must be enrolled in this training to take the quiz.');
        }

        // Check if module has a quiz
        if (!$module->has_exam || $module->quizQuestions->isEmpty()) {
            return redirect()->back()->with('error', 'This module does not have a quiz.');
        }

        // Check if user has already passed the quiz
        $latestAttempt = $module->quizAttempts()
            ->where('user_id', auth()->id())
            ->latest()
            ->first();

        if ($latestAttempt && $latestAttempt->is_passed) {
            return redirect()->back()->with('info', 'You have already passed this quiz.');
        }

        return view('trainings.take_quiz', compact('training', 'module'));
    }

    public function editModule(Training $training, $moduleId)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to edit modules.');
        }

        $module = $training->modules()->with('quizQuestions')->findOrFail($moduleId);
        return view('trainings.modules.edit', compact('training', 'module'));
    }

    public function updateModule(Request $request, Training $training, $moduleId)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to edit modules.');
        }

        $module = $training->modules()->findOrFail($moduleId);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'content' => 'required|string',
            'duration' => 'required|integer|min:1',
            'order' => [
                'nullable',
                'integer',
                'min:1',
                'unique:training_modules,order,' . $module->id . ',id,training_id,' . $training->id
            ],
            'video_link' => 'nullable|url|max:255',
            'video_viewable' => 'nullable|boolean',
            'video_downloadable' => 'nullable|boolean',
            'materials.*' => 'nullable|file|max:10240', // 10MB max per file
        ]);

        try {
            // Update module
            $module->update([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'content' => $validated['content'],
                'duration' => $validated['duration'],
                'order' => $validated['order'] ?? $module->order,
                'video_link' => $validated['video_link'],
                'video_viewable' => $request->boolean('video_viewable', true),
                'video_downloadable' => $request->boolean('video_downloadable', true),
            ]);

            // Save uploaded files for the module
            if ($request->hasFile('materials')) {
                foreach ($request->file('materials') as $file) {
                    $path = $file->store('modules/' . $module->id);
                    $module->materials()->create([
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'file_type' => $file->getClientMimeType(),
                        'file_size' => $file->getSize(),
                        'training_id' => $training->id,
                        'module_id' => $module->id,
                    ]);
                }
            }


            // Always redirect to show page to force Eloquent reload
            return redirect()->route('trainings.show', $training)->with('success', 'Module updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error updating module: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function deleteModule(Training $training, $moduleId)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to delete modules.');
        }

        $module = $training->modules()->findOrFail($moduleId);
        
        try {
            $module->delete();
            return redirect()->route('trainings.show', $training)
                ->with('success', 'Module deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error deleting module: ' . $e->getMessage());
        }
    }

    public function reorderModules(Request $request, Training $training)
    {
        $this->authorize('update', $training);

        $orderData = $request->input('order');
        if (!is_array($orderData)) {
            return redirect()->route('trainings.show', $training)->with('error', 'Invalid data.');
        }

        foreach ($orderData as $item) {
            if (isset($item['id'], $item['order'])) {
                $module = $training->modules()->find($item['id']);
                if ($module) {
                    $module->order = $item['order'];
                    $module->save();
                }
            }
        }

        // Always redirect to show page to force Eloquent reload
        return redirect()->route('trainings.show', $training)->with('success', 'Module order updated.');
    }

    public function importModuleQuizForm(Training $training, $moduleId)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.show', $training)->with('error', 'Unauthorized');
        }
        $module = $training->modules()->findOrFail($moduleId);
        return view('trainings.modules.import_quiz', compact('training', 'module'));
    }

    public function downloadModuleQuizTemplate(Training $training, $moduleId)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            abort(403);
        }
        $csv = "question,option_A,option_B,option_C,option_D,correct_answer\n".
               "What is 2+2?,4,3,2,1,A\n";
        $filename = 'module_quiz_template.csv';
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"'
        ]);
    }

    public function importModuleQuizStore(Request $request, Training $training, $moduleId)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.show', $training)->with('error', 'Unauthorized');
        }
        $module = $training->modules()->findOrFail($moduleId);

        $request->validate([
            'csv' => 'required|file|mimes:csv,txt|max:10240'
        ]);

        $path = $request->file('csv')->store('tmp');
        $handle = fopen(Storage::path($path), 'r');
        $header = fgetcsv($handle);
        $required = ['question','option_A','option_B','option_C','option_D','correct_answer'];
        if (!$header || array_map('strtolower', $header) !== array_map('strtolower', $required)) {
            fclose($handle);
            Storage::delete($path);
            return redirect()->back()->with('error', 'Invalid CSV header. Expected: '.implode(',', $required));
        }

        $questions = [];
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 6) { continue; }
            $questionText = $row[0];
            $options = ['A'=>$row[1], 'B'=>$row[2], 'C'=>$row[3], 'D'=>$row[4]];
            $correct = strtoupper(trim($row[5]));
            if (!in_array($correct, ['A','B','C','D'])) { continue; }
            $questions[] = [
                'question' => $questionText,
                'options' => $options,
                'correct_answer' => $correct
            ];
        }
        fclose($handle);
        Storage::delete($path);

        if (empty($questions)) {
            return redirect()->back()->with('error', 'No valid questions found in CSV.');
        }

        // Replace current questions
        $module->quizQuestions()->delete();
        foreach ($questions as $q) {
            $module->quizQuestions()->create([
                'question' => $q['question'],
                'options' => $q['options'],
                'correct_answer' => $q['correct_answer'],
                'points' => 1
            ]);
        }

        // Ensure has_exam is on
        $module->update(['has_exam' => true]);

        return redirect()->route('trainings.modules.view', [$training, $moduleId])
            ->with('success', 'Module quiz imported successfully.');
    }

    /**
     * Show pending enrollments for admins/HR coordinators
     */
    public function pendingEnrollments()
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to view pending enrollments.');
        }

        $enrollments = TrainingEnrollment::where('status', 'pending')
            ->with(['user', 'training', 'assignedBy'])
            ->latest()
            ->paginate(20);

        return view('trainings.pending_enrollments', compact('enrollments'));
    }

    /**
     * Approve a training enrollment
     */
    public function approveEnrollment(Training $training, $enrollmentId)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to approve enrollments.');
        }

        $enrollment = TrainingEnrollment::where('id', $enrollmentId)
            ->where('training_id', $training->id)
            ->firstOrFail();

        if ($enrollment->status !== 'pending') {
            return redirect()->back()
                ->with('error', 'This enrollment is not pending approval.');
        }

        $enrollment->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => auth()->id()
        ]);

        Log::info('Training enrollment approved', [
            'training_id' => $training->id,
            'user_id' => $enrollment->user_id,
            'enrollment_id' => $enrollment->id,
            'approved_by' => auth()->id()
        ]);

        return redirect()->back()
            ->with('success', 'Enrollment approved successfully.');
    }

    /**
     * Reject a training enrollment
     */
    public function rejectEnrollment(Training $training, $enrollmentId)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to reject enrollments.');
        }

        $enrollment = TrainingEnrollment::where('id', $enrollmentId)
            ->where('training_id', $training->id)
            ->firstOrFail();

        if ($enrollment->status !== 'pending') {
            return redirect()->back()
                ->with('error', 'This enrollment is not pending approval.');
        }

        $enrollment->update([
            'status' => 'rejected',
            'rejected_at' => now(),
            'rejected_by' => auth()->id()
        ]);

        Log::info('Training enrollment rejected', [
            'training_id' => $training->id,
            'user_id' => $enrollment->user_id,
            'enrollment_id' => $enrollment->id,
            'rejected_by' => auth()->id()
        ]);

        return redirect()->back()
            ->with('success', 'Enrollment rejected successfully.');
    }

    // Certificates
    public function certificatesIndex()
    {
        $enrollments = TrainingEnrollment::where('user_id', auth()->id())
            ->where('status', 'completed')
            ->with('training')
            ->latest('completed_at')
            ->get();
        return view('certificates.index', compact('enrollments'));
    }

    public function certificateShow(Training $training)
    {
        $enrollment = TrainingEnrollment::where('training_id', $training->id)
            ->where('user_id', auth()->id())
            ->where('status', 'completed')
            ->firstOrFail();

        return view('certificates.show', [
            'training' => $training,
            'enrollment' => $enrollment,
            'user' => auth()->user(),
            'issuedAt' => $enrollment->completed_at ?? now(),
        ]);
    }
} 