@extends('layouts.app')

@section('content')
<div class="container py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="fw-bold mb-0">My Trainings</h1>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title text-white-50">Total Assigned</h6>
                            <h3 class="mb-0">{{ $enrollments->count() }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-graduation-cap fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title text-white-50">Completed</h6>
                            <h3 class="mb-0">{{ $enrollments->where('status', 'completed')->count() }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-check-circle fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title text-white-50">In Progress</h6>
                            <h3 class="mb-0">{{ $enrollments->where('status', 'in_progress')->count() }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-clock fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title text-white-50">Pending</h6>
                            <h3 class="mb-0">{{ $enrollments->whereIn('status', ['pending', 'assigned', 'approved'])->count() }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-hourglass-half fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Trainings List -->
    <div class="row g-4">
        @forelse($enrollments as $enrollment)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0 training-card">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h5 class="card-title fw-semibold mb-0">{{ $enrollment->training->title }}</h5>
                            <span class="badge 
                                {{ $enrollment->status === 'completed' ? 'bg-success' : 
                                   ($enrollment->status === 'in_progress' ? 'bg-warning' : 
                                   ($enrollment->status === 'approved' ? 'bg-info' : 'bg-secondary')) }}">
                                {{ str_replace('_', ' ', ucfirst($enrollment->status)) }}
                            </span>
                        </div>
                        
                        <p class="card-text text-muted mb-3 flex-grow-1">{{ Str::limit($enrollment->training->description, 100) }}</p>
                        
                        <div class="mb-3">
                            <div class="row g-2">
                                <div class="col-6">
                                    <small class="text-muted d-block">Department</small>
                                    <span class="fw-medium">{{ $enrollment->training->department->name }}</span>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">Assigned Date</small>
                                    <span class="fw-medium">{{ $enrollment->assigned_at ? $enrollment->assigned_at->format('M d, Y') : 'N/A' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">Assigned By</small>
                                <span class="fw-medium">{{ $enrollment->assignedBy ? $enrollment->assignedBy->name : 'N/A' }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">Modules</small>
                                <span class="badge bg-secondary">{{ $enrollment->training->modules->count() }} modules</span>
                            </div>
                        </div>

                        <!-- Progress Bar for In Progress Trainings -->
                        @if($enrollment->status === 'in_progress')
                            @php
                                $totalModules = $enrollment->training->modules->count();
                                $completedModules = $enrollment->training->modules->filter(function($module) {
                                    return $module->isCompletedByUser(auth()->id());
                                })->count();
                                $progress = $totalModules > 0 ? round(($completedModules / $totalModules) * 100) : 0;
                            @endphp
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-muted">Progress</small>
                                    <small class="fw-medium">{{ $progress }}%</small>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $progress }}%" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        @endif

                        <div class="d-grid">
                            <a href="{{ route('trainings.show', $enrollment->training) }}" class="btn btn-primary">
                                <i class="fas fa-eye me-1"></i>View Training
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="text-center py-5">
                    <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No trainings assigned</h4>
                    <p class="text-muted">You don't have any trainings assigned to you yet.</p>
                </div>
            </div>
        @endforelse
    </div>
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

.progress {
    border-radius: 3px;
}

.card {
    border-radius: 0.75rem;
}
</style>
@endpush

@endsection 