@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">
                        <i class="fas fa-user-clock me-2"></i>Pending Enrollment Requests
                    </h5>
                </div>
                <div class="card-body">
                    @if($enrollments->isEmpty())
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>No pending enrollment requests at the moment.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Training</th>
                                        <th>Department</th>
                                        <th>Assigned On</th>
                                        <th>Assigned By</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($enrollments as $enrollment)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div>
                                                        <h6 class="mb-0">{{ $enrollment->user->name }}</h6>
                                                        <small class="text-muted">{{ $enrollment->user->email }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <a href="{{ route('trainings.show', $enrollment->training) }}" class="text-decoration-none">
                                                    {{ $enrollment->training->title }}
                                                </a>
                                            </td>
                                            <td>{{ $enrollment->training->department->name }}</td>
                                            <td>{{ $enrollment->assigned_at ? $enrollment->assigned_at->format('M d, Y H:i') : 'N/A' }}</td>
                                            <td>{{ $enrollment->assignedBy ? $enrollment->assignedBy->name : 'N/A' }}</td>
                                            <td>
                                                <div class="btn-group">
                                                    <form action="{{ route('trainings.enrollments.approve', [$enrollment->training, $enrollment->id]) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-success btn-sm" data-bs-toggle="tooltip" title="Approve">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('trainings.enrollments.reject', [$enrollment->training, $enrollment->id]) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-danger btn-sm" data-bs-toggle="tooltip" title="Reject">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 