@extends('layouts.app')

@section('content')
<div class="container py-4 create-training-page">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="fw-bold mb-0">Create Training</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('trainings.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-times me-1"></i>Cancel
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="createTrainingForm" action="{{ route('trainings.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        
        <!-- Basic Information Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Basic Information</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label">Training Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" class="form-control" value="{{ old('title') }}" required>
                    </div>

                    <div class="col-md-6">
                        <label for="department_id" class="form-label">Department <span class="text-danger">*</span></label>
                        <select name="department_id" id="department_id" class="form-select" required>
                            <option value="">Select a department</option>
                            @if(auth()->user()->isHrAdmin())
                                <option value="all" {{ old('department_id') === 'all' ? 'selected' : '' }}>All Departments</option>
                            @endif
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" {{ old('department_id') == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                        <textarea name="description" id="description" rows="4" class="form-control" required>{{ old('description') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Schedule Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-calendar-alt me-2"></i>Schedule</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" id="start_date" class="form-control" value="{{ old('start_date') }}" required>
                    </div>

                    <div class="col-md-4">
                        <label for="end_date" class="form-label">End Date <span class="text-danger">*</span></label>
                        <input type="date" name="end_date" id="end_date" class="form-control" value="{{ old('end_date') }}" required>
                    </div>

                    <div class="col-md-4">
                        <label for="grace_period_days" class="form-label">Grace Period (days)</label>
                        <input type="number" min="0" max="60" name="grace_period_days" id="grace_period_days" class="form-control" value="{{ old('grace_period_days') }}" placeholder="0">
                        <small class="form-text text-muted">Additional days after end date</small>
                    </div>
                </div>
            </div>
        </div>


        

        @if(auth()->user()->isHrHead() || auth()->user()->isHrAdmin())
        <!-- Employee Assignment Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-users me-2"></i>Assign Employees</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0">Select Employees</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="selectAllEmployees">
                            <label class="form-check-label" for="selectAllEmployees">
                                Select All
                            </label>
                        </div>
                    </div>
                    <div class="border rounded p-3" style="max-height: 300px; overflow-y: auto;">
                        @php
                            $employeeQuery = \App\Models\User::where('role', 'employee')->with('department');
                            // HR Head can only assign employees from their own department
                            if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin()) {
                                $employeeQuery->where('department_id', auth()->user()->department_id);
                            }
                            $employees = $employeeQuery->get();
                        @endphp
                        @if($employees->count() > 0)
                            @foreach($employees as $employee)
                                <div class="form-check mb-2 employee-item" data-dept-id="{{ $employee->department_id }}">
                                    <input class="form-check-input employee-checkbox" type="checkbox" 
                                           name="assigned_employees[]" 
                                           value="{{ $employee->id }}" 
                                           id="employee_{{ $employee->id }}"
                                           {{ in_array($employee->id, old('assigned_employees', [])) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="employee_{{ $employee->id }}">
                                        {{ $employee->name }} 
                                        <small class="text-muted">({{ $employee->department->name }})</small>
                                    </label>
                                </div>
                            @endforeach
                        @else
                            <p class="text-muted">
                                @if(auth()->user()->isHrHead())
                                    No employees available in your department.
                                @else
                                    No employees available.
                                @endif
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Facilitator Assignment Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-chalkboard-teacher me-2"></i>Assign Facilitator</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    @if(auth()->user()->isHrHead())
                        <label class="form-label">Select HR Coordinator as Facilitator (Same Department Only)</label>
                        <div class="border rounded p-3" style="max-height: 260px; overflow-y: auto;">
                            @php
                                $hrCoordinators = \App\Models\User::where('role', 'hr_coordinator')
                                    ->where('department_id', auth()->user()->department_id)
                                    ->with('department')->get();
                            @endphp
                            @if($hrCoordinators->count() > 0)
                                @foreach($hrCoordinators as $hrCoordinator)
                                    <div class="form-check mb-2 facilitator-item" data-dept-id="{{ $hrCoordinator->department_id }}">
                                        <input class="form-check-input" type="checkbox" 
                                               name="assigned_coordinators[]" 
                                               value="{{ $hrCoordinator->id }}" 
                                               id="facilitator_{{ $hrCoordinator->id }}"
                                               {{ in_array($hrCoordinator->id, old('assigned_coordinators', [])) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="facilitator_{{ $hrCoordinator->id }}">
                                            {{ $hrCoordinator->name }} 
                                            <small class="text-muted">({{ $hrCoordinator->department->name }})</small>
                                        </label>
                                    </div>
                                @endforeach
                            @else
                                <p class="text-muted">No HR Coordinators available in your department.</p>
                            @endif
                        </div>
                    @else
                        <label class="form-label">Select HR Coordinator as Facilitator</label>
                        <div class="border rounded p-3" style="max-height: 260px; overflow-y: auto;">
                            @php
                                $hrCoordinators = \App\Models\User::where('role', 'hr_coordinator')->with('department')->get();
                            @endphp
                            @if($hrCoordinators->count() > 0)
                                @foreach($hrCoordinators as $hrCoordinator)
                                    <div class="form-check mb-2 facilitator-item" data-dept-id="{{ $hrCoordinator->department_id }}">
                                        <input class="form-check-input" type="checkbox" 
                                               name="assigned_coordinators[]" 
                                               value="{{ $hrCoordinator->id }}" 
                                               id="facilitator_{{ $hrCoordinator->id }}"
                                               {{ in_array($hrCoordinator->id, old('assigned_coordinators', [])) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="facilitator_{{ $hrCoordinator->id }}">
                                            {{ $hrCoordinator->name }} 
                                            <small class="text-muted">({{ $hrCoordinator->department->name }})</small>
                                        </label>
                                    </div>
                                @endforeach
                            @else
                                <p class="text-muted">No HR Coordinators available.</p>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
        @endif

        <!-- Submit Button -->
        <div class="d-flex justify-content-center mt-4">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-plus me-2"></i>Create Training
            </button>
        </div>
    </form>
</div>

<style>
/* Page-scoped styling for Trainings Create (inline because layout has no styles stack) */
.create-training-page .card { border: 1px solid #e9ecef !important; }
.create-training-page .card-header { border-bottom: 1px solid #e9ecef !important; }
.create-training-page .card-body { border-color: #e9ecef !important; }
</style>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Select all employees functionality
    const selectAllEmployees = document.getElementById('selectAllEmployees');
    const employeeCheckboxes = document.querySelectorAll('.employee-checkbox');
    const deptSelect = document.getElementById('department_id');
    const employeeItems = document.querySelectorAll('.employee-item');
    const facilitatorItems = document.querySelectorAll('.facilitator-item');
    
    if (selectAllEmployees) {
        selectAllEmployees.addEventListener('change', function() {
            employeeCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }

    function applyDepartmentFilter() {
        const selectedDeptId = deptSelect ? deptSelect.value : '';
        const isAll = selectedDeptId === 'all';

        // Employees
        employeeItems.forEach(item => {
            const itemDept = item.getAttribute('data-dept-id');
            const visible = isAll || !selectedDeptId || itemDept === selectedDeptId;
            item.style.display = visible ? '' : 'none';
        });

        // Facilitators (HR Head)
        facilitatorItems.forEach(item => {
            const itemDept = item.getAttribute('data-dept-id');
            const visible = isAll || !selectedDeptId || itemDept === selectedDeptId;
            item.style.display = visible ? '' : 'none';
        });
    }

    if (deptSelect) {
        deptSelect.addEventListener('change', applyDepartmentFilter);
        // Initial apply
        applyDepartmentFilter();
    }
});
</script>
@endpush
@endsection


