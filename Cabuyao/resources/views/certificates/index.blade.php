@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="fw-bold mb-0">My Certificates</h1>
        <div class="btn-group">
            <button class="btn btn-outline-primary" onclick="window.print()">
                <i class="fas fa-print me-1"></i>Print All
            </button>
        </div>
    </div>

    @if($trainingCertificates->isEmpty() && $manualCertificates->isEmpty())
        <div class="alert alert-info">You don't have any certificates yet.</div>
    @else
        <!-- Training Completion Certificates -->
        @if($trainingCertificates->isNotEmpty())
            <div class="mb-5">
                <h3 class="fw-semibold mb-3 text-primary">
                    <i class="fas fa-graduation-cap me-2"></i>Training Completion Certificates
                </h3>
                <div class="row g-4">
                    @foreach($trainingCertificates as $certificate)
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 shadow-sm border-0">
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px;">
                                            <i class="fas fa-certificate text-white"></i>
                                        </div>
                                        <h5 class="card-title fw-semibold mb-0">{{ $certificate->title }}</h5>
                                    </div>
                                    <p class="text-muted mb-1">Completed on {{ $certificate->issued_date->format('M d, Y') }}</p>
                                    
                                    <div class="mt-auto">
                                        <div class="btn-group w-100" role="group">
                                            <a class="btn btn-outline-primary btn-sm" href="{{ route('certificates.view-pdf', $certificate->training) }}" target="_blank">
                                                <i class="fas fa-eye me-1"></i>View
                                            </a>
                                            <a class="btn btn-primary btn-sm" href="{{ route('certificates.download-pdf', $certificate->training) }}">
                                                <i class="fas fa-download me-1"></i>Download PDF
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Manual Certificates -->
        @if($manualCertificates->isNotEmpty())
            <div class="mb-5">
                <h3 class="fw-semibold mb-3 text-success">
                    <i class="fas fa-file-alt me-2"></i>Additional Certificates
                </h3>
                <div class="row g-4">
                    @foreach($manualCertificates as $certificate)
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 shadow-sm border-0">
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="bg-success rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px;">
                                            <i class="fas fa-file-pdf text-white"></i>
                                        </div>
                                        <h5 class="card-title fw-semibold mb-0">{{ $certificate->title }}</h5>
                                    </div>
                                    <p class="text-muted mb-1">Issued on {{ $certificate->issued_date->format('M d, Y') }}</p>
                                    <div class="mt-auto">
                                        <a class="btn btn-success w-100" href="{{ route('certificates.download-manual', $certificate->id) }}">
                                            <i class="fas fa-download me-1"></i>Download Certificate
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif
</div>

@push('styles')
<style>
    @media print {
        .btn-group, .btn { display: none !important; }
        .card { break-inside: avoid; }
    }
</style>
@endpush
@endsection



