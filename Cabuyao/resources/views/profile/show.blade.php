@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">My Profile</h4>
                    <div class="d-flex gap-2">
                        <a href="{{ route('profile.edit') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit"></i> Edit Profile
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="text-center mb-4">
                                @if($user->profile_picture)
                                    <img src="{{ asset('storage/' . $user->profile_picture) }}" alt="Profile Picture" class="rounded-circle" style="width: 100px; height: 100px; object-fit: cover;">
                                @else
                                    <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 100px; height: 100px;">
                                        <span class="text-white fs-2 fw-bold">{{ substr($user->name, 0, 1) }}</span>
                                    </div>
                                @endif
                                <h5 class="mt-3 mb-1">{{ $user->name }}</h5>
                                <p class="text-muted mb-0">{{ $user->email }}</p>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="row">
                                <div class="col-sm-6 mb-3">
                                    <span class="fw-semibold">Role:</span>
                                    <span class="ms-2">{{ ucfirst(str_replace('_', ' ', $user->role)) }}</span>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <span class="fw-semibold">Status:</span>
                                    @if($user->status === 'approved')
                                        <span class="badge bg-success ms-2">Approved</span>
                                    @elseif($user->status === 'declined')
                                        <span class="badge bg-danger ms-2">Declined</span>
                                    @else
                                        <span class="badge bg-warning text-dark ms-2">Pending Approval</span>
                                    @endif
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <span class="fw-semibold">Department:</span>
                                    <span class="ms-2">{{ $user->department->name ?? 'No Department' }}</span>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <span class="fw-semibold">Joined:</span>
                                    <span class="ms-2">{{ $user->created_at->format('M d, Y') }}</span>
                                </div>
                                @if($user->approved_at)
                                <div class="col-sm-6 mb-3">
                                    <span class="fw-semibold">Approved:</span>
                                    <span class="ms-2">{{ $user->approved_at->format('M d, Y') }}</span>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Training Progress Section -->
            @if($completedEnrollments->count() > 0)
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-graduation-cap me-2"></i>
                        Completed Trainings
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach($completedEnrollments as $enrollment)
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="fas fa-certificate fa-3x text-warning mb-3"></i>
                                        <h6 class="card-title">{{ $enrollment->training->title }}</h6>
                                        <p class="text-muted small mb-2">
                                            {{ $enrollment->training->department->name ?? 'All Departments' }}
                                        </p>
                                        <p class="text-muted small mb-3">
                                            Completed: {{ $enrollment->completed_at->format('M d, Y') }}
                                        </p>
                                        <div class="d-grid gap-2">
                                            <a href="{{ route('certificates.view-pdf', $enrollment->training) }}" 
                                               class="btn btn-outline-primary btn-sm" target="_blank">
                                                <i class="fas fa-eye"></i> View Certificate
                                            </a>
                                            <a href="{{ route('certificates.download-pdf', $enrollment->training) }}" 
                                               class="btn btn-outline-secondary btn-sm">
                                                <i class="fas fa-download"></i> Download PDF
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            <!-- Manual Certificates Section -->
            @if($user->certificates && count($user->certificates) > 0)
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-file-alt me-2"></i>
                        Additional Certificates
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach($user->certificates as $index => $certificate)
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="fas fa-certificate fa-3x text-info mb-3"></i>
                                        <h6 class="card-title">{{ $certificate['title'] ?? 'Certificate ' . ($index + 1) }}</h6>
                                        @if(isset($certificate['issued_date']))
                                            <p class="text-muted small mb-3">
                                                Issued: {{ \Carbon\Carbon::parse($certificate['issued_date'])->format('M d, Y') }}
                                            </p>
                                        @endif
                                        @if(isset($certificate['file_path']))
                                            <div class="d-grid">
                                                <a href="{{ asset('storage/' . $certificate['file_path']) }}" 
                                                   target="_blank" 
                                                   class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-download"></i> View Certificate
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
