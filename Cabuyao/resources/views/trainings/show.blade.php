@extends('layouts.app')

@php
    $maxOrder = $modules->count() + 1;
    $isEmployee = auth()->user()->isEmployee();
    $isPending = $enrollment && $enrollment->status === 'pending';
    $isApproved = $enrollment && in_array($enrollment->status, ['pending', 'assigned', 'approved', 'completed']);
    $isNotEnrolled = !$enrollment;
    $isFacilitator = $training->enrollments()->where('user_id', auth()->id())->where('role','facilitator')->exists();
    $hasConflict = false;
    if (!auth()->user()->isHrAdmin() && $training->start_date && $training->end_date) {
        $hasConflict = \App\Models\Training::where('id', '!=', $training->id)
            ->where(function($q) use ($training) {
                $q->whereBetween('start_date', [$training->start_date, $training->end_date])
                  ->orWhereBetween('end_date', [$training->start_date, $training->end_date])
                  ->orWhere(function($qq) use ($training) {
                      $qq->where('start_date', '<=', $training->start_date)
                         ->where('end_date', '>=', $training->end_date);
                  });
            })
            ->whereHas('enrollments', function($q) {
                $q->where('user_id', auth()->id())->where('role', 'facilitator');
            })
            ->exists();
    }
    $canManage = auth()->user()->isHrAdmin() || (
        !$hasConflict && (
            (auth()->user()->isHrHead() && (
                $training->department_id === auth()->user()->department_id || 
                $training->applies_to_all ||
                $training->department->name === 'Human Resources' || 
                $training->training_type === 'hr'
            )) || 
            (auth()->user()->isHrCoordinator() && $isFacilitator)
        )
    );
    $modulesWithExams = $training->modules()->where('has_exam', true)->get();
    $allModuleExamsPassed = true;
    $isLocked = method_exists($training, 'isLocked') ? $training->isLocked() : false;
    foreach ($modulesWithExams as $moduleCheck) {
        if ($moduleCheck->exam) {
            $latestExamAttempt = $moduleCheck->exam->attempts()
                ->where('user_id', auth()->id())
                ->latest()
                ->first();
            if (!$latestExamAttempt || !$latestExamAttempt->is_passed) {
                $allModuleExamsPassed = false;
                break;
            }
        }
    }
@endphp

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="mb-4 details-wrapper">
                <nav class="breadcrumb-nav mb-2" aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('trainings.index') }}">Trainings</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $training->title }}</li>
                    </ol>
                </nav>
                
                @if(!$isLocked && $hasStartedExam && $incompleteExam)
                    <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle fa-2x me-3 text-warning"></i>
                            <div class="flex-grow-1">
                                <h6 class="alert-heading mb-1">Exam in Progress</h6>
                                <p class="mb-2">You have started an exam for this training. Please complete the exam before accessing other modules.</p>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('exams.take', $incompleteExam) }}" class="btn btn-success btn-sm">
                                        <i class="fas fa-play me-1"></i> Complete Exam
                                    </a>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                
                <div class="p-3 d-flex justify-content-between align-items-center hero-panel">
                    <div>
                        <h5 class="mb-2">{{ $training->title }}</h5>
                    </div>
                    @if($canManage)
                        <!-- Buttons now live in the Training Overview header -->
                    @endif
                </div>
                    <div class="pt-3">
                    <div class="row g-3">
                        <div class="col-12 training-overview-card">
                            <div class="card section-gap">
                            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                                <span>Training Overview</span>
                                @if($canManage)
                                    <div class="btn-group custom-btn-group d-none d-md-flex" role="group">
                                        <button type="button" class="btn btn-outline-dark custom-btn" data-bs-toggle="modal" data-bs-target="#assignEmployeesModal" title="Assign">
                                            <i class="fas fa-users me-1"></i> Assign
                                        </button>
                                        <button type="button" class="btn btn-outline-dark custom-btn" data-bs-toggle="modal" data-bs-target="#viewEmployeesModal" title="View Assigned">
                                            <i class="fas fa-eye me-1"></i> View
                                        </button>
                                        <a href="{{ route('trainings.modules.create', $training) }}" class="btn btn-outline-dark custom-btn" title="Modules">
                                            <i class="fas fa-plus me-1"></i> Modules
                                        </a>
                                        <a href="{{ route('exams.create', $training) }}" class="btn btn-outline-dark custom-btn" title="Exam">
                                            <i class="fas fa-file-signature me-1"></i> Exam
                                        </a>
                                        <a href="{{ route('trainings.edit', $training) }}" class="btn btn-outline-dark custom-btn" title="Edit">
                                            <i class="fas fa-edit me-1"></i> Edit
                                        </a>
                                        @if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead())
                                        <button type="button" class="btn btn-outline-dark custom-btn" data-bs-toggle="modal" data-bs-target="#assignFacilitatorsModal" title="Assign Facilitators">
                                            <i class="fas fa-chalkboard-teacher me-1"></i> Facilitators
                                        </button>
                                        @endif
                                        <button type="button" class="btn btn-outline-dark custom-btn" onclick="deleteTraining()" title="Delete">
                                            <i class="fas fa-trash me-1"></i> Delete
                                        </button>
                                    </div>
                                    <!-- Mobile Settings dropdown -->
                                    <div class="d-md-none">
                                        <div class="dropdown">
                                            <button class="btn btn-outline-dark btn-sm dropdown-toggle" type="button" id="trainingOverviewActions" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="fas fa-cog me-1"></i> Settings
                                            </button>
                                            <ul class="dropdown-menu action-menu" aria-labelledby="trainingOverviewActions">
                                                <li>
                                                    <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#assignEmployeesModal">
                                                        <i class="fas fa-users"></i> Assign
                                                    </button>
                                                </li>
                                                <li>
                                                    <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#viewEmployeesModal">
                                                        <i class="fas fa-eye"></i> View Assigned
                                                    </button>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('trainings.modules.create', $training) }}">
                                                        <i class="fas fa-plus"></i> Modules
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('exams.create', $training) }}">
                                                        <i class="fas fa-file-signature"></i> Exam
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('trainings.edit', $training) }}">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                </li>
                                                @if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead())
                                                <li>
                                                    <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#assignFacilitatorsModal">
                                                        <i class="fas fa-chalkboard-teacher"></i> Facilitators
                                                    </button>
                                                </li>
                                                @endif
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <button class="dropdown-item text-danger" type="button" onclick="deleteTraining()">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            <div class="card-body">
                                <div class="row h-100">
                                    <!-- Overview content -->
                                    <div class="col-12">
                                        <div class="mb-3">
                                <h6 class="text-muted mb-2"><i class="fas fa-align-left me-2 text-muted"></i>Description</h6>
                                <p class="mb-0">{{ $training->description }}</p>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-2"><i class="fas fa-building me-2 text-muted"></i>Department</h6>
                                    <p class="mb-0">{{ $training->applies_to_all ? 'All Departments' : ($training->department->name ?? 'N/A') }}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-2"><i class="fas fa-calendar-alt me-2 text-muted"></i>Duration</h6>
                                    <p class="mb-0">
                                        {{ $training->start_date ? $training->start_date->format('M d, Y') : 'N/A' }} - {{ $training->end_date ? $training->end_date->format('M d, Y') : 'N/A' }}
                                    </p>
                                </div>
                            </div>

                            @if($training->assignedCoordinators->count() > 0)
                            <div class="mb-4">
                                <h6 class="text-muted mb-2">Assigned Facilitators</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach($training->assignedCoordinators as $coordinator)
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-info text-dark">
                                                <i class="fas fa-user-tie me-1"></i>
                                                {{ $coordinator->name }}
                                            </span>
                                            @if($canManage && (auth()->user()->isHrAdmin() || auth()->user()->isHrHead()))
                                                <button type="button" class="btn btn-outline-danger btn-sm" 
                                                        onclick="removeFacilitator({{ $coordinator->id }}, '{{ $coordinator->name }}')"
                                                        title="Remove Facilitator">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                                    </div>

                                    <hr class="section-divider">

                                    <div class="mb-2 d-flex align-items-center justify-content-between">
                                        <h6 class="mb-0 text-muted">
                                            <i class="fas fa-layer-group me-2"></i>Training Modules
                                            <span class="badge bg-light text-dark ms-2">{{ $training->modules->count() }}</span>
                                        </h6>
                                    </div>

                                    <div class="card-body p-0">
                                        <div class="list-group list-group-flush training-modules-scroll">
                                                @forelse($training->modules as $module)
                                                    <div class="list-group-item module-item d-flex align-items-center {{ $hasStartedExam && !auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead() ? 'opacity-50' : '' }}">
                                                        <div class="module-icon me-3">
                                                            <div class="icon-circle">
                                                                <i class="fas fa-book"></i>
                                                            </div>
                                                        </div>
                                                        <div class="flex-grow-1">
                                                            <div class="d-flex justify-content-between align-items-start">
                                                                <div>
                                                                    @php $isModuleCompleted = $module->isCompletedByUser(auth()->id()); @endphp
                                                                    <div class="fw-semibold">
                                                                        {{ $module->title }}
                                                                        @if($isModuleCompleted)
                                                                            <span class="badge bg-success ms-2"><i class="fas fa-check me-1"></i>Completed</span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="module-meta text-muted">
                                                                        <span><i class="far fa-clock me-1"></i>{{ $module->duration }} mins</span>
                                                                        @if($module->has_exam && $module->exam)
                                                                            <span class="ms-3"><i class="fas fa-file-signature me-1"></i>Passing {{ $module->exam->passing_score }}%</span>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                                <div class="module-actions d-flex align-items-center gap-2">
                                                                    @if($module->has_exam && $module->exam)
                                                                        @if(auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator() || auth()->user()->isHrHead())
                                                                            <a href="{{ route('exams.show', $module->exam) }}" class="btn btn-outline-info btn-sm" title="Preview Exam"><i class="fas fa-eye"></i></a>
                                                                        @else
                                                                            @php $userExamAttempt = $module->exam->attempts()->where('user_id', auth()->id())->first(); @endphp
                                                                            @if($userExamAttempt && $userExamAttempt->is_passed)
                                                                                <a href="{{ route('exams.result', $userExamAttempt) }}" class="btn btn-info btn-sm" title="View Results"><i class="fas fa-chart-line me-1"></i>Results</a>
                                                                            @else
                                                                                @if(!$isLocked)
                                                                                    <a href="{{ route('exams.take', $module->exam) }}" class="btn btn-success btn-sm" title="Take Exam"><i class="fas fa-file-signature me-1"></i>Exam</a>
                                                                                @else
                                                                                    <button class="btn btn-outline-secondary btn-sm" disabled title="Training locked"><i class="fas fa-lock"></i></button>
                                                                                @endif
                                                                            @endif
                                                                        @endif
                                                                    @endif
                                                                    @if(($hasStartedExam || $isLocked) && !auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead())
                                                                        <button class="btn btn-outline-secondary btn-sm" disabled title="Complete the exam first"><i class="fas fa-lock"></i></button>
                                                                    @else
                                                                        <a href="{{ route('trainings.modules.view', [$training, $module]) }}" class="btn btn-outline-secondary btn-sm" title="Open Module"><i class="fas fa-chevron-right"></i></a>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                            @if($canManage)
                                                                <div class="d-flex align-items-center gap-2 mt-2">
                                                                    <a href="{{ route('trainings.modules.edit', [$training, $module]) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-edit me-1"></i>Edit</a>
                                                                    @if($module->has_exam && $module->exam)
                                                                        <a href="{{ route('exams.edit', $module->exam) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-question-circle me-1"></i>Edit Exam</a>
                                                                    @else
                                                                        <a href="{{ route('exams.create', ['training' => $training->id, 'module' => $module->id]) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-plus me-1"></i>Add Exam</a>
                                                                    @endif
                                                                    <button class="btn btn-outline-danger btn-sm" onclick="deleteModule({{ $module->id }})"><i class="fas fa-trash me-1"></i>Delete</button>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @empty
                                                    <div class="list-group-item text-center text-muted">No modules added yet.</div>
                                                @endforelse
                                        </div>
                                    </div>
                                </div>
                            </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
/* Light blue background and card polish for details page */
.details-wrapper { background: transparent; }
.hero-panel {
    background: #ECF4FF; /* light blue */
    border: 1px solid #000;
    border-radius: 12px;
}

.header-card { border: 1px solid #000; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,.05); }
.header-actions .btn { white-space: nowrap; }

.section-card { border-color: var(--border-soft); }
.section-card .list-group-item { border-color: var(--border-soft); }

/* Action dropdown menu styling */
.action-menu {
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0,0,0,.08);
}
.action-menu .dropdown-item i { width: 18px; text-align: center; margin-right: .5rem; }
.action-menu .dropdown-item:hover { background: #EEF6FF; color: var(--supporting-blue); }

.breadcrumb-nav .breadcrumb { margin-bottom: 0; }
.subtitle { font-size: .95rem; }
.chip {
    display: inline-block; padding: .2rem .5rem; border: 1px solid var(--border-soft);
    border-radius: 999px; background: #F0F6FF; color: #1F2430; font-size: .8rem;
}
.chip-status { font-weight: 600; }
.chip-approved { background: #E6F6EC; border-color: #CDECD8; color: #14532D; }
.chip-pending { background: #FFF7E6; border-color: #FFE5B4; color: #7C2D12; }
.chip-rejected { background: #FEE2E2; border-color: #FECACA; color: #7F1D1D; }
.link-blue { color: var(--supporting-blue); text-decoration: none; }
.link-blue:hover { text-decoration: underline; }

/* Simple boxes and spacing */
.box { background: #fff; border: 1px solid #000; border-radius: 12px; padding: 1rem 1.25rem; }
.card { border: 1px solid #000; border-radius: 12px; box-shadow: 0 6px 18px rgba(0,0,0,.04); }
.card-header { border-bottom: 1px solid #000; }
.section-gap + .section-gap { margin-top: 1rem; }
.list-group-item { border-color: var(--border-soft); }

/* subtle divider inside the single overview+modules card */
.section-divider { border: 0; border-top: 1px dashed #000; margin: 1rem 0 1rem 0; }

/* MAKE ALL BUTTONS EXACTLY LIKE DELETE BUTTON */
.custom-btn-group .custom-btn {
    border-width: 1px !important;
    font-size: 0.875rem !important;
    padding: 0.25rem 0.5rem !important;
    min-width: auto !important;
    width: auto !important;
    height: auto !important;
    text-align: center !important;
    white-space: nowrap !important;
    border-radius: 6px !important;
    line-height: 1.2 !important;
    margin: 0 !important;
    display: inline-block !important;
}

.custom-btn-group .custom-btn.btn-outline-primary {
    border-color: var(--supporting-blue) !important;
    color: var(--supporting-blue) !important;
    background-color: transparent !important;
}

.custom-btn-group .custom-btn.btn-outline-primary:hover {
    background-color: var(--supporting-blue) !important;
    border-color: var(--supporting-blue) !important;
    color: #fff !important;
}

.custom-btn-group .custom-btn.btn-outline-danger {
    border-color: #dc3545 !important;
    color: #dc3545 !important;
    background-color: transparent !important;
}

.custom-btn-group .custom-btn.btn-outline-danger:hover {
    background-color: #dc3545 !important;
    color: white !important;
}

.custom-btn-group .custom-btn i {
    font-size: 0.875rem !important;
    margin-right: 0.25rem !important;
}

/* Make header action buttons responsive on small screens */
.custom-btn-group { display: flex !important; flex-wrap: wrap; gap: .5rem; justify-content: flex-end; }
.custom-btn-group .custom-btn { flex: 0 1 auto; }

@media (max-width: 768px) {
    .hero-panel { flex-wrap: wrap; }
    .custom-btn-group { width: 100%; justify-content: flex-start; margin-top: .5rem; }
    .custom-btn-group .custom-btn { flex: 1 1 calc(50% - .5rem); }
}

@media (max-width: 420px) {
    .custom-btn-group .custom-btn { flex: 1 1 100%; }
}

</style>
@endpush

@push('scripts')
<script>
function deleteTraining() {
    if (confirm('Are you sure you want to delete this training?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route("trainings.destroy", $training) }}';
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        
        const methodField = document.createElement('input');
        methodField.type = 'hidden';
        methodField.name = '_method';
        methodField.value = 'DELETE';
        
        form.appendChild(csrfToken);
        form.appendChild(methodField);
        document.body.appendChild(form);
        form.submit();
    }
}

function removeFacilitator(facilitatorId, facilitatorName) {
    if (confirm(`Are you sure you want to remove ${facilitatorName} as a facilitator from this training?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route("trainings.remove-facilitator", [$training, "FACILITATOR_ID"]) }}'.replace('FACILITATOR_ID', facilitatorId);
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        
        const methodField = document.createElement('input');
        methodField.type = 'hidden';
        methodField.name = '_method';
        methodField.value = 'DELETE';
        
        form.appendChild(csrfToken);
        form.appendChild(methodField);
        document.body.appendChild(form);
        form.submit();
    }
}

document.addEventListener('DOMContentLoaded', function() {
        const toggleBtn = document.getElementById('toggleMaterialsBtn');
        const section = document.getElementById('materialsVideoSection');
        if (toggleBtn && section) {
            toggleBtn.addEventListener('click', function() {
                const hidden = section.classList.contains('d-none');
                section.classList.toggle('d-none');
                toggleBtn.innerHTML = hidden
                    ? '<i class="fas fa-folder-minus"></i> Hide Materials & Video'
                    : '<i class="fas fa-folder-open"></i> Show Materials & Video';
            });
        }
        const searchInput = document.getElementById('employee_search');
        const employeeList = document.getElementById('employee_list');
        const employeeItems = employeeList ? employeeList.querySelectorAll('.employee-item') : [];
        const selectAllCheckbox = document.getElementById('selectAllEmployees');
        const employeeCheckboxes = employeeList ? employeeList.querySelectorAll('.employee-checkbox') : [];
        const deptFilter = document.getElementById('assign-employee-dept-filter');

        if (searchInput && employeeList) {
            searchInput.addEventListener('keyup', function() {
                const searchTerm = searchInput.value.toLowerCase();
                employeeItems.forEach(item => {
                    const name = item.dataset.name;
                    const department = item.dataset.department;
                    if (name.includes(searchTerm) || department.includes(searchTerm)) {
                        item.style.display = '';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });

            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', function() {
                    employeeCheckboxes.forEach(checkbox => {
                        checkbox.checked = selectAllCheckbox.checked;
                    });
                });
            }

            if (deptFilter) {
                deptFilter.addEventListener('change', function() {
                    const value = this.value;
                    employeeItems.forEach(item => {
                        if (!value || value === '') {
                            item.style.display = '';
                        } else {
                            item.style.display = (item.dataset.dept === value) ? '' : 'none';
                        }
                    });
                });
            }
        }
});
</script>
@endpush

@if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead() || (auth()->user()->isHrCoordinator() && !$training->employees->contains(auth()->id())))
<!-- Assign Employees Modal -->
<div class="modal fade" id="assignEmployeesModal" tabindex="-1" aria-labelledby="assignEmployeesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="assignEmployeesModalLabel">
                    @if(($training->training_type ?? 'employee') === 'employee')
                        Assign Employees to {{ $training->title }}
                    @else
                        Assign HR Coordinators to {{ $training->title }}
                    @endif
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('trainings.assign-employees', $training) }}" method="POST">
                    @csrf
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label mb-0">
                                    @if(($training->training_type ?? 'employee') === 'employee')
                                        Select Employees ({{ $training->applies_to_all ? 'All Departments' : ($training->department->name ?? 'Department') }})
                                    @else
                                        Select HR Coordinators
                                    @endif
                                </label>
                                <div class="d-flex align-items-center gap-2">
                                    @php
                                        $currentUser = auth()->user();
                                        $deptFilterOptions = collect();
                                        if ($currentUser->isHrAdmin()) {
                                            $deptFilterOptions = \App\Models\Department::where('status','approved')->orderBy('name')->get();
                                        } elseif ($currentUser->isHrCoordinator()) {
                                            // Coordinator filter (optional if multiple assigned), but selection is still limited to training's department below
                                            $deptFilterOptions = $currentUser->coordinatedDepartments()->orderBy('name')->get();
                                        }
                                    @endphp
                                    @if($currentUser->isHrAdmin() && $deptFilterOptions->count() > 1 && $training->applies_to_all)
                                        <select id="assign-employee-dept-filter" class="form-select form-select-sm">
                                            <option value="">All Departments</option>
                                            @foreach($deptFilterOptions as $dept)
                                                <option value="dept-{{ $dept->id }}">{{ $dept->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    <div class="form-check ms-2">
                                        <input class="form-check-input" type="checkbox" id="selectAllEmployees">
                                        <label class="form-check-label" for="selectAllEmployees">Select All</label>
                                    </div>
                                </div>
                            </div>
                            <div class="border rounded p-3" style="max-height: 400px; overflow-y: auto;" id="employee_list">
                                @php
                                    // Build selectable list
                                    if (($training->training_type ?? 'employee') === 'employee') {
                                        // Employee trainings
                                        $employeeQuery = \App\Models\User::where('role', 'employee')
                                            ->with('department')
                                            ->orderBy('name');
                                        if (!$training->applies_to_all) {
                                            // Restrict to training's department only
                                            $employeeQuery->where('department_id', $training->department_id);
                                        } else {
                                            // Global training: Admin sees all; Coordinator limited to assigned departments
                                            if ($currentUser->isHrCoordinator() && !$currentUser->isHrAdmin()) {
                                                $assignedDeptIds = $currentUser->coordinatedDepartments()->pluck('departments.id')->toArray();
                                                if (!empty($assignedDeptIds)) {
                                                    $employeeQuery->whereIn('department_id', $assignedDeptIds);
                                                } else {
                                                    $employeeQuery->whereRaw('1=0');
                                                }
                                            }
                                        }
                                    } else {
                                        // HR trainings: only HR Coordinator accounts
                                        $employeeQuery = \App\Models\User::where('role', 'hr_coordinator')
                                            ->with('department')
                                            ->orderBy('name');
                                        if ($currentUser->isHrCoordinator() && !$currentUser->isHrAdmin()) {
                                            // Coordinators: restrict to assigned departments; if not global, restrict to training's department
                                            if (!$training->applies_to_all) {
                                                $employeeQuery->where('department_id', $training->department_id);
                                            } else {
                                                $assignedDeptIds = $currentUser->coordinatedDepartments()->pluck('departments.id')->toArray();
                                                if (!empty($assignedDeptIds)) {
                                                    $employeeQuery->whereIn('department_id', $assignedDeptIds);
                                                } else {
                                                    $employeeQuery->whereRaw('1=0');
                                                }
                                            }
                                        }
                                    }
                                    $employees = $employeeQuery->get();
                                @endphp
                                @foreach($employees as $employee)
                                    @php 
                                        $deptKey = 'dept-' . ($employee->department_id ?? '');
                                        $isFacilitator = $training->assignedCoordinators()->where('users.id', $employee->id)->exists();
                                    @endphp
                                    <div class="form-check mb-2 employee-item" data-name="{{ strtolower($employee->name) }}" data-department="{{ strtolower($employee->department->name ?? '') }}" data-dept="{{ $deptKey }}" data-role="{{ $employee->role }}">
                                        <input class="form-check-input employee-checkbox" type="checkbox"
                                               name="employee_ids[]"
                                               value="{{ $employee->id }}"
                                               id="employee_{{ $employee->id }}"
                                               {{ $training->employees->contains($employee->id) ? 'checked' : '' }}
                                               {{ $isFacilitator ? 'disabled' : '' }}>
                                        <label class="form-check-label" for="employee_{{ $employee->id }}">
                                            {{ $employee->name }}
                                            @if($employee->department)
                                                <small class="text-muted">({{ $employee->department->name }})</small>
                                            @endif
                                            @if(($training->training_type ?? 'employee') !== 'employee' && $employee->role === 'hr_coordinator')
                                                <small class="text-info">- HR Coordinator</small>
                                            @endif
                                            @if($isFacilitator)
                                                <small class="text-warning">- Already Facilitating</small>
                                            @endif
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Assignments</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAll = document.getElementById('selectAllEmployees');
    const checkboxes = document.querySelectorAll('#assignEmployeesModal .employee-checkbox');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => { cb.checked = selectAll.checked; });
        });
    }
});
</script>
@endpush

<!-- View Employees Modal -->
<div class="modal fade" id="viewEmployeesModal" tabindex="-1" aria-labelledby="viewEmployeesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewEmployeesModalLabel">Assigned Employees - {{ $training->title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if($training->employees->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($training->employees as $employee)
                                    <tr>
                                        <td>{{ $employee->name }}</td>
                                        <td>{{ $employee->department->name ?? 'N/A' }}</td>
                                        <td>{{ $employee->email }}</td>
                                        <td>
                                            @php
                                                $enrollment = $training->enrollments()->where('user_id', $employee->id)->first();
                                            @endphp
                                            @if($enrollment)
                                                <span class="badge bg-{{ $enrollment->status === 'completed' ? 'success' : ($enrollment->status === 'approved' ? 'primary' : 'warning') }}">
                                                    {{ ucfirst($enrollment->status) }}
                                                </span>
                                            @else
                                                <span class="badge bg-secondary">Not Enrolled</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        No employees assigned to this training yet.
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endif

@if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead())
<!-- Assign Facilitators Modal -->
<div class="modal fade" id="assignFacilitatorsModal" tabindex="-1" aria-labelledby="assignFacilitatorsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="assignFacilitatorsModalLabel">Assign Facilitators to {{ $training->title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('trainings.assign-facilitators', $training) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Select Facilitators</label>
                        <div class="border rounded p-3" style="max-height: 400px; overflow-y: auto;">
                            @php
                                $currentUser = auth()->user();
                                $facilitatorQuery = \App\Models\User::query()->with('department');
                                
                                if ($currentUser->isHrAdmin()) {
                                    // HR Admin: can assign facilitators from the training's department or global facilitators
                                    if ($training->applies_to_all) {
                                        // For global trainings, show only HR Coordinators (HR Heads are auto-assigned)
                                        $facilitatorQuery->where('role', 'hr_coordinator')->orderBy('name');
                                    } else {
                                        // For department-specific trainings, show only HR Coordinators from that department
                                        $facilitatorQuery->where('role', 'hr_coordinator')
                                            ->where('department_id', $training->department_id)
                                            ->orderBy('name');
                                    }
                                } else {
                                    // HR Head: can assign only HR Coordinators in their own department
                                    $facilitatorQuery->where('role', 'hr_coordinator')
                                        ->where('department_id', $currentUser->department_id)
                                        ->orderBy('name');
                                }
                                $potentialFacilitators = $facilitatorQuery->get();
                                $currentFacilitatorIds = $training->enrollments()->where('role','facilitator')->pluck('user_id')->toArray();
                            @endphp
                            @forelse($potentialFacilitators as $user)
                                <div class="form-check mb-2 facilitator-item" data-dept-id="{{ $user->department_id }}">
                                    <input class="form-check-input" type="checkbox"
                                           name="facilitator_ids[]"
                                           value="{{ $user->id }}"
                                           id="fac_{{ $user->id }}"
                                           {{ in_array($user->id, old('facilitator_ids', $currentFacilitatorIds)) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="fac_{{ $user->id }}">
                                        {{ $user->name }}
                                        <small class="text-muted">({{ ucfirst(str_replace('_',' ', $user->role)) }} - {{ $user->department->name ?? 'N/A' }})</small>
                                    </label>
                                </div>
                            @empty
                                <p class="text-muted">No eligible facilitators found.</p>
                            @endforelse
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Facilitators</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif