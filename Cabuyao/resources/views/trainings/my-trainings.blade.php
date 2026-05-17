@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">My Trainings</h5>
                </div>

                <div class="card-body">
                    @if($enrollments->isEmpty())
                        <div class="text-center py-5">
                            <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No trainings assigned yet</h5>
                            <p class="text-muted">You will be notified when trainings are assigned to you.</p>
                        </div>
                    @else
                        <div class="row">
                            @foreach($enrollments as $enrollment)
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h5 class="card-title">{{ $enrollment->training->title }}</h5>
                                            <h6 class="card-subtitle mb-2 text-muted">{{ $enrollment->training->applies_to_all ? 'All Departments' : ($enrollment->training->department->name ?? 'N/A') }}</h6>
                                            
                                            <p class="card-text">{{ Str::limit($enrollment->training->description, 100) }}</p>
                                            
                                            <div class="mb-3">
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar-alt me-1"></i>
                                                    {{ $enrollment->training->start_date->format('M d, Y') }} - {{ $enrollment->training->end_date->format('M d, Y') }}
                                                </small>
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center">
                                                <a href="{{ route('trainings.show', $enrollment->training) }}" class="btn btn-primary btn-sm">
                                                    View Details
                                                </a>

                                                @if($enrollment->training->exam && !$enrollment->training->exam->isCompletedBy(auth()->user()))
                                                    <a href="{{ route('exams.take', $enrollment->training->exam) }}" class="btn btn-success btn-sm">
                                                        Take Exam
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="d-flex justify-content-center mt-4">
                            {{ $enrollments->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 