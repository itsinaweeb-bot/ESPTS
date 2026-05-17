@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="certificate-wrapper">
        <div class="certificate">
            <div class="cert-border">
                <div class="cert-inner p-5">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="brand-left">
                            <div class="brand-circle">{{ strtoupper(substr(config('app.name'),0,1)) }}</div>
                        </div>
                        <div class="text-center flex-grow-1">
                            <div class="cert-subtitle">Certificate of Completion</div>
                            <div class="cert-title">{{ $training->title }}</div>
                        </div>
                        <div class="brand-right"></div>
                    </div>

                    <div class="text-center mt-4">
                        <div class="lead text-muted mb-1">This certificate is proudly presented to</div>
                        <div class="recipient">{{ $user->name }}</div>
                        <div class="lead text-muted mt-2">for successfully completing the above training.</div>
                    </div>

                    <div class="row mt-5 align-items-end">
                        <div class="col-md-6 text-center mt-4">
                            <div class="sig-line"></div>
                            <div class="sig-label">HR Coordinator</div>
                        </div>
                        <div class="col-md-6 text-center mt-4">
                            <div class="sig-line"></div>
                            <div class="sig-label">HR Admin</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4 small text-muted">
                        <div>Issued on {{ optional($issuedAt)->format('F d, Y') }}</div>
                        <div>Issued by {{ config('app.name') }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="text-end mt-3 no-print">
            <button class="btn btn-outline-secondary" onclick="window.print()">
                <i class="fas fa-print me-1"></i> Print
            </button>
        </div>
    </div>
</div>

@push('styles')
<style>
.certificate-wrapper { max-width: 900px; margin: 0 auto; }
.certificate { background: #faf7f2; position: relative; }
.cert-border { border: 8px solid #2f4858; padding: 8px; background: linear-gradient(135deg,#ffffff,#f8f6f3); }
.cert-inner { border: 2px dashed #2f4858; background: rgba(255,255,255,0.9); }
.cert-subtitle { letter-spacing: 2px; text-transform: uppercase; color: #6c757d; font-weight: 600; }
.cert-title { font-size: 28px; font-weight: 800; color: #2f4858; }
.recipient { font-size: 26px; font-weight: 700; color: #1f2d3d; }
.sig-line { border-top: 2px solid #2f4858; width: 70%; margin: 0 auto; }
.sig-label { margin-top: 6px; color: #4b5d6b; font-weight: 600; }
.brand-circle { width: 56px; height: 56px; border-radius: 50%; background: #2f4858; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; }
.no-print { display: block; }

/* Print styles */
@media print {
    body { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    .no-print { display: none !important; }
    .container.py-4 { padding: 0 !important; }
    .certificate-wrapper { max-width: 100%; }
}
</style>
@endpush
@endsection



