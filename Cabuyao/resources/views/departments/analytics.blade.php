@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="fw-bold mb-0">{{ $department->name }} — Analytics</h1>
        @php $user = auth()->user(); @endphp
        @if($user->isHrAdmin())
            <a href="{{ route('departments.index') }}" class="btn btn-secondary">Back</a>
        @else
            <a href="{{ route('departments.my') }}" class="btn btn-secondary">Back</a>
        @endif
    </div>

    @if($department->trainings->count() > 0)
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card" style="border: 1px solid #000; border-radius: .5rem;">
                <div class="card-body">
                    <label for="trainingFilter" class="form-label fw-bold">Filter by Training</label>
                    <select id="trainingFilter" class="form-select">
                        <option value="">All Trainings</option>
                        @foreach($department->trainings as $training)
                            <option value="{{ $training->id }}" {{ request('training_id') == $training->id ? 'selected' : '' }}>
                                {{ $training->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        @if($selectedTraining)
        <div class="col-md-6">
            <div class="card" style="border: 1px solid #000; border-radius: .5rem;">
                <div class="card-body">
                    <h6 class="fw-bold text-primary mb-2">Selected Training</h6>
                    <p class="mb-1"><strong>{{ $selectedTraining->title }}</strong></p>
                    <p class="mb-0 text-muted small">{{ $selectedTraining->description }}</p>
                </div>
            </div>
        </div>
        @endif
    </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card h-100" style="border: 1px solid #000; border-radius: .5rem;"><div class="card-body">
                <div class="text-muted">Completion Rate</div>
                <div class="h3 mb-0">{{ $completionRate }}%</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100" style="border: 1px solid #000; border-radius: .5rem;"><div class="card-body">
                <div class="text-muted">On‑time Rate</div>
                <div class="h3 mb-0">{{ $onTimeRate }}%</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100" style="border: 1px solid #000; border-radius: .5rem;"><div class="card-body">
                <div class="text-muted">Assigned</div>
                <div class="h3 mb-0">{{ $totalAssigned }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100" style="border: 1px solid #000; border-radius: .5rem;"><div class="card-body">
                <div class="text-muted">Completed</div>
                <div class="h3 mb-0">{{ $totalCompleted }}</div>
            </div></div>
        </div>
    </div>

    <!-- Overall Department Leaderboard -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card h-100" style="border: 1px solid #000; border-radius: .5rem; overflow: hidden;">
                <div class="card-header bg-transparent"><h5 class="mb-0">Overall Top Performers</h5></div>
                <div class="card-body">
                    @if($overallLeaderboard->isEmpty())
                        <div class="text-muted">No exam data yet.</div>
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach($overallLeaderboard as $row)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center">
                                        <span class="me-3">{{ $userMap[$row['user_id']]->name ?? ('User #'.$row['user_id']) }}</span>
                                        <a href="{{ route('users.show', $row['user_id']) }}" class="btn btn-sm btn-outline-primary me-3" title="View Profile">
                                            <i class="fas fa-user"></i>
                                        </a>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="fw-semibold">
                                            Avg: {{ $row['avg_score'] }} | Total: {{ $row['total_score'] }} ({{ $row['attempts'] }} attempts)
                                        </span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100" style="border: 1px solid #000; border-radius: .5rem; overflow: hidden;">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Needs Support</h5>
                    <span class="badge bg-warning text-dark">{{ $needsHelp->count() }} users</span>
                </div>
                <div class="card-body">
                    @if($needsHelp->isEmpty())
                        <div class="text-center text-muted py-3">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <div>All users are performing well!</div>
                        </div>
                    @else
                        <div class="mb-3">
                            <small class="text-muted">Users with low pass rates or high attempt counts</small>
                        </div>
                        <ul class="list-group list-group-flush">
                            @foreach($needsHelp as $row)
                                @php
                                    $user = $userMap[$row['user_id']] ?? null;
                                    $supportLevel = $row['pass_rate'] < 50 ? 'critical' : ($row['pass_rate'] < 70 ? 'high' : 'medium');
                                    $supportColors = [
                                        'critical' => 'danger',
                                        'high' => 'warning', 
                                        'medium' => 'info'
                                    ];
                                @endphp
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="d-flex align-items-center">
                                            <span class="me-2">{{ $user->name ?? ('User #'.$row['user_id']) }}</span>
                                            <a href="{{ route('users.show', $row['user_id']) }}" class="btn btn-sm btn-outline-primary me-2" title="View Profile">
                                                <i class="fas fa-user"></i>
                                            </a>
                                            <span class="badge bg-{{ $supportColors[$supportLevel] }}">{{ ucfirst($supportLevel) }}</span>
                                        </div>
                                        <div class="text-end">
                                            <div class="fw-semibold small">
                                                Pass Rate: {{ $row['pass_rate'] }}%
                                            </div>
                                            <div class="text-muted small">
                                                Avg Attempts: {{ $row['avg_attempts'] }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        @if($supportLevel === 'critical')
                                            <small class="text-danger">
                                                <i class="fas fa-exclamation-triangle"></i> Immediate intervention needed
                                            </small>
                                        @elseif($supportLevel === 'high')
                                            <small class="text-warning">
                                                <i class="fas fa-clock"></i> Schedule additional support
                                            </small>
                                        @else
                                            <small class="text-info">
                                                <i class="fas fa-lightbulb"></i> Consider extra practice materials
                                            </small>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-3">
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i> 
                                Support levels: <span class="badge bg-danger">Critical</span> < 50% | 
                                <span class="badge bg-warning">High</span> 50-69% | 
                                <span class="badge bg-info">Medium</span> 70-99%
                            </small>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Per-Exam Leaderboards -->
    @if($perExamLeaderboards && count($perExamLeaderboards) > 0)
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold mb-0">Top Performers by Exam</h4>
                <div class="d-flex gap-2">
                    <select id="examFilter" class="form-select form-select-sm" style="width: auto;">
                        <option value="">All Exams</option>
                        @foreach($availableExams as $exam)
                            <option value="{{ $exam->id }}">{{ $exam->title }} ({{ $exam->training->title }})</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="toggleExamView">
                        <i class="fas fa-th"></i> Grid View
                    </button>
                </div>
            </div>
        </div>
        @foreach($perExamLeaderboards as $examId => $leaderboard)
            @php $exam = $availableExams->where('id', $examId)->first(); @endphp
            @if($exam && $leaderboard->count() > 0)
            <div class="col-md-6 col-lg-4 exam-card" data-exam-id="{{ $exam->id }}">
                <div class="card h-100" style="border: 1px solid #000; border-radius: .5rem; overflow: hidden;">
                    <div class="card-header bg-transparent">
                        <h6 class="mb-0">{{ $exam->title }}</h6>
                        <small class="text-muted">{{ $exam->training->title }} • {{ $leaderboard->count() }} performers</small>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            @foreach($leaderboard as $row)
                                <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                                    <div class="d-flex align-items-center">
                                        <span class="small me-2">{{ $userMap[$row['user_id']]->name ?? ('User #'.$row['user_id']) }}</span>
                                        <a href="{{ route('users.show', $row['user_id']) }}" class="btn btn-xs btn-outline-primary" title="View Profile">
                                            <i class="fas fa-user" style="font-size: 0.7rem;"></i>
                                        </a>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-semibold small">Avg: {{ $row['avg_score'] }}</div>
                                        <div class="text-muted small">Total: {{ $row['total_score'] }} ({{ $row['attempts'] }})</div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
            @endif
        @endforeach
    </div>
    @endif

    <div class="row g-4 mt-1">
        <div class="col-lg-7">
            <div class="card h-100" style="border: 1px solid #000; border-radius: .5rem; overflow: hidden;">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Pass Rate by Training</h5>
                </div>
                <div class="card-body">
                    <canvas id="chartPassRate"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100" style="border: 1px solid #000; border-radius: .5rem; overflow: hidden;">
                <div class="card-header bg-transparent"><h5 class="mb-0">Assignments vs Completions</h5></div>
                <div class="card-body">
                    <canvas id="chartAssignedCompleted"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-filter functionality for training
    const trainingFilter = document.getElementById('trainingFilter');
    if (trainingFilter) {
        trainingFilter.addEventListener('change', function() {
            const selectedTrainingId = this.value;
            const currentUrl = new URL(window.location);
            
            if (selectedTrainingId) {
                currentUrl.searchParams.set('training_id', selectedTrainingId);
            } else {
                currentUrl.searchParams.delete('training_id');
            }
            
            window.location.href = currentUrl.toString();
        });
    }
    
    // Exam filtering functionality
    const examFilter = document.getElementById('examFilter');
    const examCards = document.querySelectorAll('.exam-card');
    const toggleExamView = document.getElementById('toggleExamView');
    let isGridView = true;
    
    if (examFilter) {
        examFilter.addEventListener('change', function() {
            const selectedExamId = this.value;
            
            examCards.forEach(card => {
                if (!selectedExamId || card.dataset.examId === selectedExamId) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }
    
    // Toggle between grid and list view
    if (toggleExamView) {
        toggleExamView.addEventListener('click', function() {
            isGridView = !isGridView;
            
            examCards.forEach(card => {
                if (isGridView) {
                    card.className = 'col-md-6 col-lg-4 exam-card';
                    this.innerHTML = '<i class="fas fa-th"></i> Grid View';
                } else {
                    card.className = 'col-12 exam-card';
                    this.innerHTML = '<i class="fas fa-list"></i> List View';
                }
            });
        });
    }
    const passData = @json($passRateByTraining);
    const labels = passData.map(r => r.training);
    const rates = passData.map(r => r.pass_rate ?? 0);

    const ctx1 = document.getElementById('chartPassRate');
    if (ctx1 && labels.length > 0) {
        new Chart(ctx1, {
            type: 'bar',
            data: { labels, datasets: [{
                label: 'Pass Rate %',
                data: rates,
                backgroundColor: 'rgba(178,34,34,0.2)',
                borderColor: 'rgba(178,34,34,1)',
                borderWidth: 1,
            }]},
            options: { responsive: true, scales: { y: { beginAtZero: true, max: 100 } } }
        });
    }

    const ctx2 = document.getElementById('chartAssignedCompleted');
    if (ctx2) {
        new Chart(ctx2, {
            type: 'doughnut',
            data: { labels: ['Assigned','Completed'], datasets: [{
                data: [{{ $totalAssigned }}, {{ $totalCompleted }}],
                backgroundColor: ['#B22222', '#28A745']
            }]},
            options: { responsive: true }
        });
    }
});
</script>
@endpush
@endsection
