@extends('layouts.app')

@section('content')
<style>
.metric-card {
    border: 1px solid #000 !important;
}
.metric-card .card-body .d-flex {
    justify-content: space-between !important;
    align-items: center !important;
}
.metric-card .card-body .d-flex > div:last-child {
    margin-left: auto !important;
    flex-shrink: 0 !important;
}
.btn-outline-primary,
.btn-outline-info,
.btn-outline-secondary,
.btn-outline-success {
    border: 1px solid #000 !important;
}
.quick-actions-card {
    border: 1px solid #000 !important;
}
/* Thin borders across all dashboard cards */
.dashboard-page .card { border: 1px solid #000 !important; }
.dashboard-page .card-header { border-bottom: 1px solid #000 !important; }
</style>
<div class="container-fluid dashboard-page">
    

    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-12 welcome-card">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title mb-0">Welcome, {{ Auth::user()->name }}!</h2>
                </div>
            </div>
        </div>
    </div>

    @if(auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator() || auth()->user()->isHrHead())
        <!-- Admin/Coordinator Metrics Section -->
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3 mb-4 align-items-stretch">
            @if(auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin())
                <!-- HR Coordinator Specific Metrics -->
                <div class="col-12 col-sm-6 col-lg-4 d-flex">
                    <div class="card h-100 w-100 metric-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-muted">Assigned Departments</h6>
                                    <h2 class="card-title mb-0">{{ $assignedDepartments ?? 0 }}</h2>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-building text-primary fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4 d-flex">
                    <div class="card h-100 w-100 metric-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-muted">Department Users</h6>
                                    <h2 class="card-title mb-0">{{ $departmentUsers ?? 0 }}</h2>
                                </div>
                                <div class="bg-info bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-users text-info fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <!-- HR Admin/Head Metrics -->
                <div class="col-12 col-sm-6 col-lg-4 d-flex">
                    <div class="card h-100 w-100 metric-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center w-100">
                                <div class="flex-grow-1">
                                    <h6 class="card-subtitle mb-2 text-muted">Total Users</h6>
                                    <h2 class="card-title mb-0">{{ $totalUsers ?? 0 }}</h2>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-3 rounded flex-shrink-0">
                                    <i class="fas fa-users text-primary fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4 d-flex">
                    <div class="card h-100 w-100 metric-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center w-100">
                                <div class="flex-grow-1">
                                    <h6 class="card-subtitle mb-2 text-muted">Pending User Approvals</h6>
                                    <h2 class="card-title mb-0">{{ $pendingUserApprovals ?? 0 }}</h2>
                                </div>
                                <div class="bg-warning bg-opacity-10 p-3 rounded flex-shrink-0">
                                    <i class="fas fa-user-clock text-warning fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4 d-flex">
                    <div class="card h-100 w-100 metric-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center w-100">
                                <div class="flex-grow-1">
                                    <h6 class="card-subtitle mb-2 text-muted">Total Trainings</h6>
                                    <h2 class="card-title mb-0">{{ $totalTrainings ?? 0 }}</h2>
                                </div>
                                <div class="bg-info bg-opacity-10 p-3 rounded flex-shrink-0">
                                    <i class="fas fa-graduation-cap text-info fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Quick Actions Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card quick-actions-card">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @if(auth()->user()->isHrCoordinator() || auth()->user()->isHrHead())
                                <div class="col-12 col-sm-6 col-md-4 mb-3">
                                    <a href="{{ route('trainings.assigned-trainings') }}" class="btn btn-outline-primary w-100">
                                        <i class="fas fa-chalkboard-teacher me-2"></i>
                                        My Assigned Trainings
                                    </a>
                                </div>
                            @endif
                            @if(auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator())
                                <div class="col-12 col-sm-6 col-md-4 mb-3">
                                    <a href="{{ route('users.index') }}" class="btn btn-outline-info w-100">
                                        <i class="fas fa-users me-2"></i>
                                        Manage Users
                                    </a>
                                </div>
                            @endif
                            @if(auth()->user()->isHrAdmin())
                                <div class="col-12 col-sm-6 col-md-4 mb-3">
                                    <a href="{{ route('departments.index') }}" class="btn btn-outline-secondary w-100">
                                        <i class="fas fa-building me-2"></i>
                                        Manage Departments
                                    </a>
                                </div>
                            @endif
                            @if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead())
                            <div class="col-12 col-sm-6 col-md-4 mb-3">
                                <a href="{{ route('trainings.create') }}" class="btn btn-outline-success w-100">
                                    <i class="fas fa-plus me-2"></i>
                                    Create Training
                                </a>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <!-- Main Content Row -->
        <div class="row">
            <!-- Recent Activities -->
            <div class="col-12">
                <div class="card mb-4 recent-activities-card">
                    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Recent Activities</h5>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" id="activitiesDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-filter me-1"></i> {{ request('activities_period') === 'today' ? 'Today' : (request('activities_period') === 'week' ? 'This Week' : (request('activities_period') === 'month' ? 'This Month' : 'All Activities')) }}
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="activitiesDropdown">
                                <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['activities_period' => null]) }}">All Activities</a></li>
                                <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['activities_period' => 'today']) }}">Today</a></li>
                                <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['activities_period' => 'week']) }}">This Week</a></li>
                                <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['activities_period' => 'month']) }}">This Month</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body">
                        @forelse($recentActivities ?? [] as $activity)
                        <div class="activity-item d-flex align-items-center mb-3" data-created-at="{{ $activity->created_at->toISOString() }}">
                            <div class="activity-icon me-3">
                                <i class="fas fa-circle text-primary"></i>
                            </div>
                            <div class="activity-content flex-grow-1">
                                <p class="mb-0">{{ $activity->description }}</p>
                                <small class="text-muted">
                                    {{ $activity->user->name ?? 'System' }} • {{ $activity->created_at->diffForHumans() }}
                                </small>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-4">
                            <i class="fas fa-history fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No recent activities to show.</p>
                            <small class="text-muted">Activities will appear here as you use the system.</small>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- Employee Dashboard Section -->
        <div class="row mb-4 justify-content-center">
            <div class="col-12 col-sm-6 col-md-4 employee-dashboard-card">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-subtitle mb-2 text-muted">Completed Trainings</h6>
                                <h2 class="card-title mb-0">{{ $completedTrainings ?? 0 }}</h2>
                            </div>
                            <div class="bg-primary bg-opacity-10 p-3 rounded">
                                <i class="fas fa-check-circle text-primary fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-4 employee-dashboard-card">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-subtitle mb-2 text-muted">In Progress</h6>
                                <h2 class="card-title mb-0">{{ $inProgressTrainings ?? 0 }}</h2>
                            </div>
                            <div class="bg-warning bg-opacity-10 p-3 rounded">
                                <i class="fas fa-clock text-warning fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-4 employee-dashboard-card">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-subtitle mb-2 text-muted">Upcoming</h6>
                                <h2 class="card-title mb-0">{{ $upcomingTrainings ?? 0 }}</h2>
                            </div>
                            <div class="bg-info bg-opacity-10 p-3 rounded">
                                <i class="fas fa-calendar text-info fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
        <!-- Main Content -->
        <div class="row">
            <!-- Upcoming Deadlines -->
            <div class="col-md-6 employee-section">
                <div class="card mb-4">
                    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Upcoming Deadlines</h5>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" id="deadlinesDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-filter me-1"></i> Filter
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="deadlinesDropdown">
                                <li><a class="dropdown-item" href="#" onclick="filterDeadlines('all')">All Deadlines</a></li>
                                <li><a class="dropdown-item" href="#" onclick="filterDeadlines('urgent')">Urgent (3 days)</a></li>
                                <li><a class="dropdown-item" href="#" onclick="filterDeadlines('week')">This Week</a></li>
                                <li><a class="dropdown-item" href="#" onclick="filterDeadlines('month')">This Month</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body">
                        @forelse($upcomingDeadlines ?? [] as $deadline)
                        <div class="deadline-item mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">{{ $deadline->title }}</h6>
                                    <small class="text-muted">{{ $deadline->due_date }}</small>
                                </div>
                                <span class="badge bg-{{ $deadline->days_left <= 3 ? 'danger' : ($deadline->days_left <= 7 ? 'warning' : 'info') }} rounded-pill px-3 py-2">
                                    @if($deadline->days_left < 1)
                                        <i class="fas fa-exclamation-triangle me-1"></i>Due Soon
                                    @elseif($deadline->days_left == 1)
                                        <i class="fas fa-clock me-1"></i>1 day left
                                    @else
                                        <i class="fas fa-calendar-alt me-1"></i>{{ round($deadline->days_left) }} days left
                                    @endif
                                </span>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-4">
                            <p class="text-muted">No upcoming deadlines.</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
            <!-- Quick Links -->
            <div class="col-md-6 employee-section">
                <div class="card mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title mb-0">Quick Links</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <a href="{{ route('trainings.index') }}" class="list-group-item list-group-item-action">
                                <i class="fas fa-graduation-cap me-2"></i> All Trainings
                            </a>
                            
                            <a href="{{ route('certificates.index') }}" class="list-group-item list-group-item-action">
                                <i class="fas fa-certificate me-2"></i> My Certificates
                            </a>
                            <a href="{{ route('notifications.index') }}" class="list-group-item list-group-item-action">
                                <i class="fas fa-bell me-2"></i> View Notifications
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Activities for Employees -->
        <div class="row">
            <div class="col-12">
                <div class="card mb-4 recent-activities-card">
                    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Recent Activities</h5>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" id="employeeActivitiesDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-filter me-1"></i> {{ request('activities_period') === 'today' ? 'Today' : (request('activities_period') === 'week' ? 'This Week' : (request('activities_period') === 'month' ? 'This Month' : 'All Activities')) }}
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="employeeActivitiesDropdown">
                                <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['activities_period' => null]) }}">All Activities</a></li>
                                <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['activities_period' => 'today']) }}">Today</a></li>
                                <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['activities_period' => 'week']) }}">This Week</a></li>
                                <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['activities_period' => 'month']) }}">This Month</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body">
                        @forelse($recentActivities ?? [] as $activity)
                        <div class="activity-item d-flex align-items-center mb-3" data-created-at="{{ $activity->created_at->toISOString() }}">
                            <div class="activity-icon me-3">
                                <i class="fas fa-circle text-primary"></i>
                            </div>
                            <div class="activity-content flex-grow-1">
                                <p class="mb-0">{{ $activity->description }}</p>
                                <small class="text-muted">
                                    {{ $activity->user->name ?? 'System' }} • {{ $activity->created_at->diffForHumans() }}
                                </small>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-4">
                            <i class="fas fa-history fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No recent activities to show.</p>
                            <small class="text-muted">Activities will appear here as you use the system.</small>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
// Define filterActivities function first so it's available for onclick handlers
window.filterActivities = function(filter) {
    try {
        console.log('Filtering activities with filter:', filter);
        const activities = document.querySelectorAll('.activity-item');
        console.log('Found activities:', activities.length);

        if (activities.length === 0) {
            console.log('No activities found to filter');
            return;
        }

        // Show all activities first
        activities.forEach(activity => {
            activity.style.display = 'flex';
        });

        if (filter === 'all') {
            console.log('Showing all activities');
            toggleNoResultsMessage(false);
            updateButtonText(filter);
            return;
        }

        const now = new Date();
        let visibleCount = 0;

        activities.forEach(activity => {
            const createdAt = activity.getAttribute('data-created-at');
            
            if (!createdAt) {
                activity.style.display = 'none';
                return;
            }

            const activityDate = new Date(createdAt);
            
            // Check if the date is valid
            if (isNaN(activityDate.getTime())) {
                console.log('Invalid date for activity:', createdAt);
                activity.style.display = 'none';
                return;
            }
            
            let show = true;

            switch(filter) {
                case 'today':
                    // Check if the activity was created today (same date)
                    const today = new Date();
                    const isToday = activityDate.toDateString() === today.toDateString();
                    show = isToday;
                    console.log('Today filter - Activity date:', activityDate.toDateString(), 'Today:', today.toDateString(), 'Show:', show);
                    break;
                case 'week':
                    // Check if activity is within the last 7 days (including today)
                    const weekAgo = new Date(now.getTime() - (7 * 24 * 60 * 60 * 1000));
                    show = activityDate >= weekAgo;
                    console.log('Week filter - Activity date:', activityDate, 'Week ago:', weekAgo, 'Show:', show);
                    break;
                case 'month':
                    // Check if activity is within the last 30 days (including today)
                    const monthAgo = new Date(now.getTime() - (30 * 24 * 60 * 60 * 1000));
                    show = activityDate >= monthAgo;
                    console.log('Month filter - Activity date:', activityDate, 'Month ago:', monthAgo, 'Show:', show);
                    break;
            }
            
            if (show) {
                activity.style.display = 'flex';
                visibleCount++;
            } else {
                activity.style.display = 'none';
            }
        });
        
        console.log(`Filter complete. Visible activities: ${visibleCount} out of ${activities.length}`);
        
        // Show/hide no results message
        toggleNoResultsMessage(visibleCount === 0 && activities.length > 0);
        
        // Update dropdown button text
        updateButtonText(filter);
        
    } catch (error) {
        console.error('Error in filterActivities:', error);
    }
};

// Helper function to update button text
function updateButtonText(filter) {
    const filterText = filter === 'all' ? 'All Activities' :
                      filter === 'today' ? 'Today' :
                      filter === 'week' ? 'This Week' : 'This Month';
    
    const hrDropdownButton = document.getElementById('activitiesDropdown');
    const employeeDropdownButton = document.getElementById('employeeActivitiesDropdown');
    
    if (hrDropdownButton) {
        hrDropdownButton.innerHTML = `<i class="fas fa-filter me-1"></i> ${filterText}`;
    }
    
    if (employeeDropdownButton) {
        employeeDropdownButton.innerHTML = `<i class="fas fa-filter me-1"></i> ${filterText}`;
    }
}

// Helper function to toggle no results message
function toggleNoResultsMessage(show) {
    const activityContainers = document.querySelectorAll('.recent-activities-card .card-body');
    
    activityContainers.forEach(container => {
        let noResultsMsg = container.querySelector('.no-results-message');
        
        if (show) {
            if (!noResultsMsg) {
                noResultsMsg = document.createElement('div');
                noResultsMsg.className = 'no-results-message text-center py-4';
                noResultsMsg.innerHTML = '<i class="fas fa-filter fa-3x text-muted mb-3"></i><p class="text-muted">No activities found for the selected filter.</p>';
                container.appendChild(noResultsMsg);
            }
            noResultsMsg.style.display = 'block';
        } else if (noResultsMsg) {
            noResultsMsg.style.display = 'none';
        }
    });
}

// Add event listeners for filter options when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, setting up filter listeners');
    
    // Add click event listeners to all filter options
    const filterOptions = document.querySelectorAll('.filter-option');
    console.log('Found filter options:', filterOptions.length);
    
    filterOptions.forEach((option, index) => {
        console.log(`Setting up listener for option ${index}:`, option.textContent);
        option.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const filter = this.getAttribute('data-filter');
            console.log('Filter option clicked:', filter);
            filterActivities(filter);
        });
    });
});


function filterDeadlines(filter) {
    const deadlines = document.querySelectorAll('.deadline-item');
    const now = new Date();
    
    deadlines.forEach(deadline => {
        const badgeText = deadline.querySelector('.badge').textContent;
        let show = true;
        
        switch(filter) {
            case 'urgent':
                show = badgeText.includes('Due Soon') || badgeText.includes('1 day') || badgeText.includes('2 day') || badgeText.includes('3 day');
                break;
            case 'week':
                show = !badgeText.includes('Due Soon') && (badgeText.includes('day') && !badgeText.includes('8 day') && !badgeText.includes('9 day'));
                break;
            case 'month':
                show = true; // Show all for month view
                break;
            case 'all':
            default:
                show = true;
                break;
        }
        
        deadline.style.display = show ? 'block' : 'none';
    });
    
    // Update dropdown button text
    const dropdownButton = document.getElementById('deadlinesDropdown');
    const filterText = filter === 'all' ? 'All Deadlines' : 
                      filter === 'urgent' ? 'Urgent (3 days)' :
                      filter === 'week' ? 'This Week' : 'This Month';
    dropdownButton.innerHTML = `<i class="fas fa-filter me-1"></i> ${filterText}`;
}
</script>
@endsection 