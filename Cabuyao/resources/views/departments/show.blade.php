@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-11 col-xl-10">
            <div class="card shadow-sm" style="border: 1px solid #000; overflow: hidden; border-radius: .5rem;">
                <div class="card-header d-flex justify-content-between align-items-center py-3 bg-white border-0">
                    <h4 class="mb-0">Department Details</h4>
                    <div class="d-flex gap-2">
                        @php $user = auth()->user(); @endphp
                        @if(
                            $user->isHrAdmin() ||
                            ($user->isHrCoordinator() && $user->coordinatedDepartments()->where('departments.id', $department->id)->exists()) ||
                            ($user->isHrHead() && $user->department_id === $department->id)
                        )
                            <a href="{{ route('departments.analytics', $department) }}" class="btn btn-outline-primary btn-sm">View Analytics</a>
                        @endif
                        @if($user->isHrAdmin())
                            <a href="{{ route('departments.index') }}" class="btn btn-secondary btn-sm">Back to List</a>
                        @else
                            <a href="{{ route('departments.my') }}" class="btn btn-secondary btn-sm">Back to List</a>
                        @endif
                    </div>
                </div>
                <div class="card-body p-4">
                    <h5 class="fw-bold text-primary">{{ $department->name }}</h5>
                    <p class="mb-2">{{ $department->description }}</p>
                    <div class="mb-4">
                        <h5 class="fw-bold"> </h5>
                        <div class="row">
                            <div class="col-12 col-md-4">
                                <div class="card text-center" style="border: 1px solid #000; border-radius: .5rem;">
                                    <div class="card-body">
                                        <div class="fw-bold display-6">{{ $trainingsCount }}</div>
                                        <div class="text-muted">Trainings</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="card text-center" style="border: 1px solid #000; border-radius: .5rem;">
                                    <div class="card-body">
                                        <div class="fw-bold display-6">{{ $enrollmentsCount }}</div>
                                        <div class="text-muted">Enrollments</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="card text-center" style="border: 1px solid #000; border-radius: .5rem;">
                                    <div class="card-body">
                                        <div class="fw-bold display-6">{{ $completionsCount }}</div>
                                        <div class="text-muted">Completions</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <span class="fw-semibold">Status:</span>
                        @if($department->status === 'approved')
                            <span class="badge bg-success">Approved</span>
                        @elseif($department->status === 'pending')
                            <span class="badge bg-warning">Pending</span>
                        @else
                            <span class="badge bg-danger">Rejected</span>
                        @endif
                    </div>
                    <div class="mb-3">
                        <span class="fw-semibold">Created At:</span> {{ $department->created_at ? $department->created_at->format('M d, Y H:i') : 'N/A' }}<br>
                       
                    </div>
                    <div class="mb-3">
                        <span class="fw-semibold">HR Coordinators:</span>
                        @if($department->coordinators->count() > 0)
                            <div class="mt-1">
                                @foreach($department->coordinators as $coordinator)
                                    <span class="badge bg-info text-dark me-1 mb-1">{{ $coordinator->name }} ({{ $coordinator->email }})</span>
                                @endforeach
                            </div>
                        @else
                            <span class="text-muted">No coordinators assigned.</span>
                        @endif
                    </div>
                    <hr>
                    <div class="mb-3">
                        <button class="btn btn-outline-info w-100 d-flex justify-content-between align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#usersCollapse" aria-expanded="false" aria-controls="usersCollapse">
                            <span><i class="fas fa-users me-2"></i>Users in this Department ({{ $department->users->count() }})</span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="collapse mt-2" id="usersCollapse">
                            <div class="card card-body" style="border: 1px solid #000; border-radius: .5rem;">
                                <ul class="mb-0">
                                    @forelse($department->users as $user)
                                        <li>{{ $user->name }} ({{ ucfirst(str_replace('_', ' ', $user->role)) }})</li>
                                    @empty
                                        <li class="text-muted">No users assigned to this department.</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <button class="btn btn-outline-success w-100 d-flex justify-content-between align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#trainingsCollapse" aria-expanded="false" aria-controls="trainingsCollapse">
                            <span><i class="fas fa-graduation-cap me-2"></i>Trainings Assigned ({{ $department->trainings->count() }})</span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="collapse mt-2" id="trainingsCollapse">
                            <div class="card card-body" style="border: 1px solid #000; border-radius: .5rem;">
                                <ul class="mb-0">
                                    @forelse($department->trainings as $training)
                                        <li>{{ $training->title }}</li>
                                    @empty
                                        <li class="text-muted">No trainings assigned to this department.</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0">Recent Activity Logs</h6>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" id="deptLogsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-filter me-1"></i> {{ request('logs_period') === 'today' ? 'Today' : (request('logs_period') === 'week' ? 'This Week' : (request('logs_period') === 'month' ? 'This Month' : 'All')) }}
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="deptLogsDropdown">
                                <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['logs_period' => null]) }}">All</a></li>
                                <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['logs_period' => 'today']) }}">Today</a></li>
                                <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['logs_period' => 'week']) }}">This Week</a></li>
                                <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['logs_period' => 'month']) }}">This Month</a></li>
                            </ul>
                        </div>
                    </div>
                    @if(isset($activityLogs) && count($activityLogs))
                        <div class="card mb-3" style="border: 1px solid #000; border-radius: .5rem;">
                            <div class="card-body p-2">
                                <ul class="list-group list-group-flush">
                                    @foreach($activityLogs as $log)
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <span class="fw-semibold">{{ $log->user->name ?? 'System' }}</span>:
                                                {{ $log->description }}
                                                <br>
                                                <small class="text-muted">{{ $log->created_at->format('M d, Y H:i') }}</small>
                                            </div>
                                            <span class="badge bg-light text-dark">{{ ucfirst($log->action) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @else
                        <div class="text-muted mb-3">No recent activity logs for this department.</div>
                    @endif
                </div>
                <div class="card-footer d-flex justify-content-end">
                    @if(auth()->user()->isHrAdmin())
                        <a href="{{ route('departments.edit', $department) }}" class="btn btn-primary me-3">Edit</a>
                        <form action="{{ route('departments.destroy', $department) }}" method="POST" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this department?')">Delete</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle chevron rotation for users collapse
    const usersButton = document.querySelector('[data-bs-target="#usersCollapse"]');
    const usersChevron = usersButton.querySelector('.fa-chevron-down');
    
    usersButton.addEventListener('click', function() {
        usersChevron.style.transform = usersChevron.style.transform === 'rotate(180deg)' ? 'rotate(0deg)' : 'rotate(180deg)';
    });
    
    // Handle chevron rotation for trainings collapse
    const trainingsButton = document.querySelector('[data-bs-target="#trainingsCollapse"]');
    const trainingsChevron = trainingsButton.querySelector('.fa-chevron-down');
    
    trainingsButton.addEventListener('click', function() {
        trainingsChevron.style.transform = trainingsChevron.style.transform === 'rotate(180deg)' ? 'rotate(0deg)' : 'rotate(180deg)';
    });
});
</script>
@endsection 