@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold mb-0">{{ $user->name }}'s Certificates</h1>
            <p class="text-muted mb-0">View all certificates for this user</p>
        </div>
        <div>
            <a href="{{ route('users.show', $user) }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to User Profile
            </a>
        </div>
    </div>

    <!-- Training Completion Certificates -->
    @if($trainingCertificates->count() > 0)
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-graduation-cap me-2"></i>
                    Training Completion Certificates
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    @foreach($trainingCertificates as $certificate)
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-certificate fa-3x text-warning mb-3"></i>
                                    <h6 class="card-title">{{ $certificate->title }}</h6>
                                    <p class="text-muted small mb-2">
                                        {{ $certificate->training->department->name ?? 'All Departments' }}
                                    </p>
                                    <p class="text-muted small mb-3">
                                        Issued: {{ $certificate->issued_date->format('M d, Y') }}
                                    </p>
                                    <div class="d-grid gap-2">
                                        <a href="{{ route('certificates.view-pdf-for-user', [$user, $certificate->training]) }}" 
                                           class="btn btn-outline-primary btn-sm" target="_blank">
                                            <i class="fas fa-eye"></i> View Certificate
                                        </a>
                                        <a href="{{ route('certificates.download-pdf-for-user', [$user, $certificate->training]) }}" 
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

    <!-- Manual Certificates -->
    @if($manualCertificates->count() > 0)
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-file-alt me-2"></i>
                    Manual Certificates
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    @foreach($manualCertificates as $index => $certificate)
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

    @if($trainingCertificates->count() == 0 && $manualCertificates->count() == 0)
        <div class="alert alert-info text-center">
            <i class="fas fa-info-circle fa-2x mb-3"></i>
            <h4>No certificates found</h4>
            <p class="mb-0">This user doesn't have any certificates yet.</p>
        </div>
    @endif
</div>
@endsection
