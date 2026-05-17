@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4">
        <h1 class="fw-bold mb-3 mb-sm-0">Available Trainings</h1>
        <div class="btn-group d-flex flex-column flex-sm-row gap-2">
            @if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead())
                <a href="{{ route('trainings.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create Training
                </a>
            @endif
            @if(auth()->user()->role === 'admin')
                <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#assignEmployeesModal">
                    <i class="fas fa-users"></i> Assign Employees
                </button>
            @endif
        </div>
    </div>
    @if(auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator())
        <div class="mb-4 p-3 border rounded" style="background: var(--surface-card)">
                <form method="GET" action="" class="row g-3 align-items-end" id="filtersForm">
                    <div class="col-12 col-sm-6 col-md-3">
                        <label for="department_id" class="form-label">Department</label>
                        <select name="department_id" id="department_id" class="form-select">
                            <option value="">All Departments</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-2">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="archived" id="archived" value="1" {{ request('archived') ? 'checked' : '' }}>
                            <label class="form-check-label" for="archived">Show Archived</label>
                        </div>
                    </div>
                    @if(auth()->user()->isHrAdmin())
                    @endif
                </form>
        </div>
    @endif
    
    
    <div class="list-group">
        @forelse($trainings as $training)
            <div class="list-group-item d-flex flex-column flex-lg-row justify-content-between align-items-start">
                <div class="me-3 flex-grow-1" style="min-width: 280px;">
                    <div class="fw-semibold d-flex align-items-center flex-wrap">
                        {{ $training->title }}
                        @php
                            $enrollment = $training->enrollments->where('user_id', auth()->id())->first();
                            $isCompleted = $enrollment && $enrollment->status === 'completed';
                        @endphp
                        @if($isCompleted)
                            <span class="badge bg-success ms-2"><i class="fas fa-check me-1"></i>Completed</span>
                        @endif
                    </div>
                    <div class="text-muted small">{{ Str::limit($training->description, 120) }}</div>
                    <div class="mt-1 d-flex gap-2 flex-wrap">
                        <span class="text-muted small">Department: {{ $training->applies_to_all ? 'All Departments' : ($training->department->name ?? 'N/A') }}</span>
                    </div>
                        </div>
                <div class="d-flex gap-2 align-items-center mt-3 mt-lg-0">
                    <a href="{{ route('trainings.show', $training) }}" class="btn btn-outline-secondary btn-sm">View Details</a>
                        @php
                            $user = auth()->user();
                            $isFacilitator = $training->enrollments()->where('user_id', $user->id)->where('role','facilitator')->exists();
                            // Conflict if user facilitates another training that overlaps
                            $hasConflict = false;
                            if (!$user->isHrAdmin() && $training->start_date && $training->end_date) {
                                $hasConflict = \App\Models\Training::where('id', '!=', $training->id)
                                    ->where(function($q) use ($training) {
                                        $q->whereBetween('start_date', [$training->start_date, $training->end_date])
                                          ->orWhereBetween('end_date', [$training->start_date, $training->end_date])
                                          ->orWhere(function($qq) use ($training) {
                                              $qq->where('start_date', '<=', $training->start_date)
                                                 ->where('end_date', '>=', $training->end_date);
                                          });
                                    })
                                    ->whereHas('enrollments', function($q) use ($user) {
                                        $q->where('user_id', $user->id)->where('role', 'facilitator');
                                    })
                                    ->exists();
                            }
                            $canManage = ($user->isHrAdmin()) || (
                                !$hasConflict && (
                                    ($user->isHrHead() && (
                                        ($training->applies_to_all && $isFacilitator) ||
                                        (!$training->applies_to_all && (
                                            $training->department_id === $user->department_id || 
                                            $training->department->name === 'Human Resources' || 
                                            $training->training_type === 'hr'
                                        ))
                                    )) ||
                                    ($user->isHrCoordinator() && $isFacilitator)
                                )
                            );
                        @endphp
                        @if($canManage)
                            @if($training->deleted_at)
                            <form action="{{ route('trainings.restore', $training->id) }}" method="POST">
                                    @csrf
                                <button type="submit" class="btn btn-success btn-sm">Restore</button>
                                </form>
                            @else
                            <form action="{{ route('trainings.destroy', $training) }}" method="POST" onsubmit="return confirm('Are you sure you want to archive this training?');">
                                    @csrf
                                    @method('DELETE')
                                <button type="submit" class="btn btn-warning btn-sm">Archive</button>
                                </form>
                            @endif
                        @endif
                </div>
            </div>
        @empty
                <div class="alert alert-info text-center">No trainings available at the moment.</div>
        @endforelse
    </div>
</div>

@if(auth()->user()->role === 'admin')
    @foreach($trainings as $training)
    <!-- Assign Employees Modal for {{ $training->title }} -->
    <div class="modal fade" id="assignEmployeesModal{{ $training->id }}" tabindex="-1" aria-labelledby="assignEmployeesModalLabel{{ $training->id }}" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="assignEmployeesModalLabel{{ $training->id }}">Assign Employees to {{ $training->title }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('trainings.assign-employees', $training) }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label mb-0">Select Employees</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="selectAll{{ $training->id }}">
                                    <label class="form-check-label" for="selectAll{{ $training->id }}">
                                        Select All
                                    </label>
                                </div>
                            </div>
                            <div class="border rounded p-3" style="max-height: 400px; overflow-y: auto;">
                                @foreach(\App\Models\User::where('role', 'employee')->get() as $employee)
                                    <div class="form-check mb-2">
                                        <input class="form-check-input employee-checkbox" type="checkbox" 
                                               name="employee_ids[]" 
                                               value="{{ $employee->id }}" 
                                               id="employee{{ $training->id }}_{{ $employee->id }}"
                                               {{ $training->employees->contains($employee->id) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="employee{{ $training->id }}_{{ $employee->id }}">
                                            {{ $employee->name }} 
                                            <small class="text-muted">({{ $employee->department->name }})</small>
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
    @endforeach
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('filtersForm');
    const dept = document.getElementById('department_id');
    const trainingType = document.getElementById('training_type');
    const archived = document.getElementById('archived');
    const excludeHr = null;
    
    function submitFilters() { 
        if (form) form.submit(); 
    }
    
    if (dept) dept.addEventListener('change', submitFilters);
    if (trainingType) trainingType.addEventListener('change', submitFilters);
    if (archived) archived.addEventListener('change', submitFilters);
    // no exclude_hr checkbox
    // Initialize select all functionality for each modal
    @foreach($trainings as $training)
        const selectAll{{ $training->id }} = document.getElementById('selectAll{{ $training->id }}');
        const checkboxes{{ $training->id }} = document.querySelectorAll('#assignEmployeesModal{{ $training->id }} .employee-checkbox');
        
        if (selectAll{{ $training->id }}) {
            selectAll{{ $training->id }}.addEventListener('change', function() {
                checkboxes{{ $training->id }}.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
            });
        }
    @endforeach
});
</script>
@endpush

@endsection 
