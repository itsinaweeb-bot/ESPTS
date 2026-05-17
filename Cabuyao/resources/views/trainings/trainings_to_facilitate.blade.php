@extends('layouts.app')

@section('content')
<div class="container py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold mb-0">Training Management</h1>
            <p class="text-muted mb-0">Manage HR trainings and oversee employee training assignments</p>
        </div>
        <div class="btn-group">
            @if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead())
                <a href="{{ route('trainings.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create Training
                </a>
            @endif
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title mb-3">
                <i class="fas fa-filter me-2"></i>Filter Trainings
            </h5>
            <form method="GET" action="" class="row g-3" id="filtersForm">
                <div class="col-md-3">
                    <label for="department_id" class="form-label">Department</label>
                    <select name="department_id" id="department_id" class="form-select">
                        <option value="">All Departments</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="archived" class="form-label">Status</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="archived" id="archived" value="1" {{ request('archived') ? 'checked' : '' }}>
                        <label class="form-check-label" for="archived">
                            Show Archived Trainings
                        </label>
                    </div>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-outline-secondary" onclick="clearFilters()">
                        <i class="fas fa-times me-1"></i>Clear
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Trainings Grid -->
    <div class="row g-4">
        @forelse($trainings as $training)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0 training-card">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h5 class="card-title fw-semibold mb-0">{{ $training->title }}</h5>
                            <div class="d-flex flex-column align-items-end gap-1">
                                <span class="badge bg-primary">{{ $training->applies_to_all ? 'All Departments' : ($training->department->name ?? 'N/A') }}</span>
                                <span class="badge bg-primary">
                                    <i class="fas fa-cogs me-1"></i>I Manage
                                </span>
                            </div>
                        </div>
                        
                        <p class="card-text text-muted mb-3 flex-grow-1">{{ Str::limit($training->description, 100) }}</p>
                        
                        <div class="mb-3">
                            <div class="row g-2">
                                <div class="col-6">
                                    <small class="text-muted d-block">Start Date</small>
                                    <span class="fw-medium">{{ $training->start_date ? $training->start_date->format('M d, Y') : 'N/A' }}</span>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">End Date</small>
                                    <span class="fw-medium">{{ $training->end_date ? $training->end_date->format('M d, Y') : 'N/A' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">Enrolled</small>
                                <span class="badge bg-info">{{ $training->enrollments->count() }} participants</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">Modules</small>
                                <span class="badge bg-secondary">{{ $training->modules->count() }} modules</span>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <!-- HR Coordinator managing this training -->
                            <a href="{{ route('trainings.show', $training) }}" class="btn btn-primary">
                                <i class="fas fa-cogs me-1"></i>Manage Training
                            </a>
                            <div class="btn-group" role="group">
                                <a href="{{ route('trainings.show', $training) }}#modules" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-list me-1"></i>Modules
                                </a>
                                <a href="{{ route('trainings.show', $training) }}#enrollments" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-users me-1"></i>Participants
                                </a>
                            </div>
                            
                            @if(auth()->user()->isHrAdmin())
                                @if($training->deleted_at)
                                    <form action="{{ route('trainings.restore', $training->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-success w-100">
                                            <i class="fas fa-undo me-1"></i>Restore
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('trainings.destroy', $training) }}" method="POST" onsubmit="return confirm('Are you sure you want to archive this training?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-warning w-100">
                                            <i class="fas fa-archive me-1"></i>Archive
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="text-center py-5">
                    <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No trainings found</h4>
                    @if(request('training_type') === 'facilitate')
                        <p class="text-muted">You are not assigned to facilitate any trainings at the moment.</p>
                    @elseif(request('training_type') === 'my_trainings')
                        <p class="text-muted">There are no trainings assigned for you to take at the moment.</p>
                    @elseif(request('training_type') === 'employee')
                        <p class="text-muted">There are no trainings assigned to employee accounts at the moment.</p>
                    @else
                        <p class="text-muted">There are no trainings available for you at the moment.</p>
                    @endif
                    @if(auth()->user()->isHrAdmin())
                        <a href="{{ route('trainings.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Create Training
                        </a>
                    @endif
                </div>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($trainings->hasPages())
        <div class="d-flex justify-content-center mt-4">
            {{ $trainings->appends(request()->query())->links() }}
        </div>
    @endif
</div>

@push('styles')
<style>
.training-card {
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
    border: 1px solid #e9ecef;
}

.training-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1) !important;
}

.training-card .card-body {
    padding: 1.5rem;
}

.badge {
    font-size: 0.75rem;
}

.btn {
    border-radius: 0.5rem;
}

.form-select, .form-control {
    border-radius: 0.5rem;
}

.dropdown-menu {
    border-radius: 0.5rem;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.dropdown-item {
    padding: 0.75rem 1rem;
    transition: background-color 0.2s ease;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
}

.dropdown-item.active {
    background-color: #0d6efd;
    color: white;
}

.btn-group .btn-check:checked + .btn {
    background-color: #0d6efd;
    border-color: #0d6efd;
    color: white;
}

.btn-group .btn-check:checked + .btn:hover {
    background-color: #0b5ed7;
    border-color: #0a58ca;
}

.btn-group .btn {
    border-radius: 0.375rem;
    margin-right: 0.25rem;
}

.btn-group .btn:last-child {
    margin-right: 0;
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('filtersForm');
    const dept = document.getElementById('department_id');
    const archived = document.getElementById('archived');
    
    function submitFilters() { 
        if (form) {
            form.submit();
        }
    }
    
    if (dept) dept.addEventListener('change', submitFilters);
    if (archived) archived.addEventListener('change', submitFilters);
});

function clearFilters() {
    // Reset available form fields
    document.getElementById('department_id').value = '';
    document.getElementById('archived').checked = false;
    
    // Submit the form to reload with cleared filters
    document.getElementById('filtersForm').submit();
}
</script>
@endpush

@endsection