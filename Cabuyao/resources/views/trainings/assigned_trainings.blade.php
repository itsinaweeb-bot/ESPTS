@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="fw-bold mb-0">Trainings to Facilitate</h1>
    </div>

    <div class="list-group">
        @forelse($enrollments as $enrollment)
            @php $training = $enrollment->training; @endphp
            <div class="list-group-item d-flex flex-column flex-lg-row justify-content-between align-items-start">
                <div class="me-3 flex-grow-1" style="min-width: 280px;">
                    <div class="fw-semibold d-flex align-items-center flex-wrap">
                        {{ $training->title }}
                        @if($enrollment->status === 'completed')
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
                </div>
            </div>
        @empty
            <div class="alert alert-info text-center">No trainings to facilitate at the moment.</div>
        @endforelse
    </div>
</div>

@push('styles')
<style>
    .card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    .progress {
        background-color: #e9ecef;
    }
    .progress-bar {
        background: linear-gradient(90deg, #007bff 0%, #0056b3 100%);
    }
</style>
@endpush
@endsection







