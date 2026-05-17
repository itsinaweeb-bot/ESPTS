<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Training;
use App\Models\User;
use App\Models\TrainingEnrollment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class CertificateController extends Controller
{
    /**
     * Display all certificates for the authenticated user
     */
    public function index()
    {
        $user = Auth::user();
        
        // Backfill: ensure certificates exist for all completed trainings
        try {
            $completedEnrollments = TrainingEnrollment::where('user_id', $user->id)
                ->where('status', 'completed')
                ->with(['training.department', 'training.modules'])
                ->get();

            foreach ($completedEnrollments as $enrollment) {
                $exists = Certificate::where('user_id', $user->id)
                    ->where('training_id', $enrollment->training_id)
                    ->where('type', 'training_completion')
                    ->exists();
                if (!$exists && $enrollment->training) {
                    Certificate::create([
                        'user_id' => $user->id,
                        'training_id' => $enrollment->training_id,
                        'title' => $enrollment->training->title,
                        'type' => 'training_completion',
                        'issued_date' => $enrollment->completed_at ?? now(),
                        'issued_by' => $user->id, // self-issued on demand
                        'status' => 'active',
                        'metadata' => [
                            'completion_date' => $enrollment->completed_at,
                            'training_duration' => $enrollment->training->modules->sum('duration'),
                            'department' => $enrollment->training->department->name ?? 'All Departments',
                        ]
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // non-fatal; still render page
            \Log::warning('Certificate backfill failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
        }

        // Get training completion certificates
        $trainingCertificates = Certificate::where('user_id', $user->id)
            ->where('type', 'training_completion')
            ->with(['training', 'issuer'])
            ->latest('issued_date')
            ->get();

        // Get manual certificates from database
        $manualCertificates = Certificate::where('user_id', $user->id)
            ->where('type', 'manual')
            ->with(['issuer'])
            ->latest('issued_date')
            ->get();

        return view('certificates.index', compact('trainingCertificates', 'manualCertificates'));
    }

    /**
     * Generate and download PDF certificate for training completion
     */
    public function generatePdf(Training $training)
    {
        $user = Auth::user();
        
        // Check if user completed the training
        $enrollment = TrainingEnrollment::where('training_id', $training->id)
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->first();

        if (!$enrollment) {
            return redirect()->back()->with('error', 'You have not completed this training.');
        }

        // Check if PDF certificate already exists
        $certificate = Certificate::where('user_id', $user->id)
            ->where('training_id', $training->id)
            ->where('type', 'training_completion')
            ->first();

        if (!$certificate) {
            // Create new certificate record
            $certificate = Certificate::create([
                'user_id' => $user->id,
                'training_id' => $training->id,
                'title' => $training->title,
                'type' => 'training_completion',
                'issued_date' => $enrollment->completed_at ?? now(),
                'issued_by' => Auth::id(),
                'status' => 'active',
                'metadata' => [
                    'completion_date' => $enrollment->completed_at,
                    'training_duration' => $training->modules->sum('duration'),
                    'department' => $training->department->name ?? 'All Departments',
                ]
            ]);
        }

        // Generate PDF with error handling
        return $this->generatePdfResponse($training, $user, $certificate, 'download');
    }

    /**
     * View PDF certificate in browser
     */
    public function viewPdf(Training $training)
    {
        $user = Auth::user();
        
        $enrollment = TrainingEnrollment::where('training_id', $training->id)
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->first();

        if (!$enrollment) {
            return redirect()->back()->with('error', 'You have not completed this training.');
        }

        $certificate = Certificate::where('user_id', $user->id)
            ->where('training_id', $training->id)
            ->where('type', 'training_completion')
            ->first();

        if (!$certificate) {
            $certificate = Certificate::create([
                'user_id' => $user->id,
                'training_id' => $training->id,
                'title' => $training->title,
                'type' => 'training_completion',
                'issued_date' => $enrollment->completed_at ?? now(),
                'issued_by' => Auth::id(),
                'status' => 'active',
                'metadata' => [
                    'completion_date' => $enrollment->completed_at,
                    'training_duration' => $training->modules->sum('duration'),
                    'department' => $training->department->name ?? 'All Departments',
                ]
            ]);
        }

        return $this->generatePdfResponse($training, $user, $certificate, 'stream');
    }

    /**
     * Add manual certificate (for HR staff)
     */
    public function addManual(Request $request, User $user)
    {
        // Check authorization
        if (!Auth::user()->isHrAdmin() && !Auth::user()->isHrHead() && 
            !(Auth::user()->isHrCoordinator() && Auth::user()->coordinatedDepartments()->where('departments.id', $user->department_id)->exists())) {
            return back()->with('error', 'You are not authorized to add certificates for this user.');
        }

        $request->validate([
            'certificate_title' => 'required|string|max:255',
            'certificate_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'issued_date' => 'nullable|date',
        ]);

        // Store certificate file
        $filePath = $request->file('certificate_file')->store('certificates', 'public');

        // Create certificate record
        $certificate = Certificate::create([
            'user_id' => $user->id,
            'title' => $request->certificate_title,
            'type' => 'manual',
            'file_path' => $filePath,
            'issued_date' => $request->issued_date ?? now(),
            'issued_by' => Auth::id(),
            'status' => 'active',
            'metadata' => [
                'original_filename' => $request->file('certificate_file')->getClientOriginalName(),
                'file_size' => $request->file('certificate_file')->getSize(),
            ]
        ]);

        return back()->with('success', 'Certificate added successfully.');
    }

    /**
     * Download manual certificate file
     */
    public function downloadManual(Certificate $certificate)
    {
        if ($certificate->user_id !== Auth::id() && !Auth::user()->isHrAdmin() && !Auth::user()->isHrHead()) {
            abort(403, 'Unauthorized');
        }

        if (!$certificate->file_path || !Storage::disk('public')->exists($certificate->file_path)) {
            abort(404, 'Certificate file not found');
        }

        return Storage::disk('public')->download($certificate->file_path, $certificate->title . '.pdf');
    }

    /**
     * Revoke a certificate
     */
    public function revoke(Certificate $certificate)
    {
        if (!Auth::user()->isHrAdmin() && !Auth::user()->isHrHead()) {
            abort(403, 'Unauthorized');
        }

        $certificate->update(['status' => 'revoked']);

        return back()->with('success', 'Certificate revoked successfully.');
    }

    /**
     * View PDF certificate for a specific user (HR Admin/Head/Coordinator)
     */
    public function viewPdfForUser(User $user, Training $training)
    {
        // Check authorization
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrHead() && !(auth()->user()->isHrCoordinator() && auth()->user()->coordinatedDepartments()->where('departments.id', $user->department_id)->exists())) {
            return redirect()->route('users.index')->with('error', 'You are not authorized to view certificates for this user.');
        }
        
        $enrollment = TrainingEnrollment::where('training_id', $training->id)
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->first();

        if (!$enrollment) {
            return redirect()->back()->with('error', 'This user has not completed this training.');
        }

        $certificate = Certificate::where('user_id', $user->id)
            ->where('training_id', $training->id)
            ->where('type', 'training_completion')
            ->first();

        if (!$certificate) {
            $certificate = Certificate::create([
                'user_id' => $user->id,
                'training_id' => $training->id,
                'title' => $training->title,
                'type' => 'training_completion',
                'issued_date' => $enrollment->completed_at ?? now(),
                'issued_by' => auth()->id(),
                'status' => 'active',
                'metadata' => [
                    'completion_date' => $enrollment->completed_at,
                    'training_duration' => $training->modules->sum('duration'),
                    'department' => $training->department->name ?? 'All Departments',
                ]
            ]);
        }

        return $this->generatePdfResponse($training, $user, $certificate, 'stream');
    }

    /**
     * Download PDF certificate for a specific user (HR Admin/Head/Coordinator)
     */
    public function generatePdfForUser(User $user, Training $training)
    {
        // Check authorization
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrHead() && !(auth()->user()->isHrCoordinator() && auth()->user()->coordinatedDepartments()->where('departments.id', $user->department_id)->exists())) {
            return redirect()->route('users.index')->with('error', 'You are not authorized to download certificates for this user.');
        }
        
        $enrollment = TrainingEnrollment::where('training_id', $training->id)
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->first();

        if (!$enrollment) {
            return redirect()->back()->with('error', 'This user has not completed this training.');
        }

        $certificate = Certificate::where('user_id', $user->id)
            ->where('training_id', $training->id)
            ->where('type', 'training_completion')
            ->first();

        if (!$certificate) {
            $certificate = Certificate::create([
                'user_id' => $user->id,
                'training_id' => $training->id,
                'title' => $training->title,
                'type' => 'training_completion',
                'issued_date' => $enrollment->completed_at ?? now(),
                'issued_by' => auth()->id(),
                'status' => 'active',
                'metadata' => [
                    'completion_date' => $enrollment->completed_at,
                    'training_duration' => $training->modules->sum('duration'),
                    'department' => $training->department->name ?? 'All Departments',
                ]
            ]);
        }

        return $this->generatePdfResponse($training, $user, $certificate, 'download');
    }

    /**
     * Generate PDF response with error handling
     */
    private function generatePdfResponse(Training $training, User $user, Certificate $certificate, $action = 'download')
    {
        try {
            if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
                $pdf = Pdf::loadView('certificates.pdf-template', [
                    'training' => $training,
                    'user' => $user,
                    'certificate' => $certificate,
                    'issuedAt' => $certificate->issued_date,
                ]);
                $pdf->setPaper('A4', 'landscape');
                
                $filename = "certificate-{$training->id}-{$user->id}.pdf";
                
                if ($action === 'download') {
                    return $pdf->download($filename);
                } else {
                    return $pdf->stream($filename);
                }
            }
        } catch (\Exception $e) {
            \Log::error('PDF generation failed', [
                'error' => $e->getMessage(),
                'training_id' => $training->id,
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'Failed to generate PDF. Please try again or contact support.');
        }

        // Fallback to HTML view if PDF generation fails
        return view('certificates.pdf-template', [
            'training' => $training,
            'user' => $user,
            'certificate' => $certificate,
            'issuedAt' => $certificate->issued_date,
        ]);
    }
}