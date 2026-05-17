@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Header Section -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-gradient-primary text-white">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-file-signature fa-2x me-3"></i>
                                <div>
                                    <h3 class="mb-1 fw-bold">{{ $exam->title }}</h3>
                                    <p class="mb-0 opacity-75">{{ $exam->description }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sticky Timer -->
            @if($exam->time_limit_minutes)
            <div class="sticky-timer">
                <div class="timer-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="timer-label">Time Remaining:</span>
                        <div id="countdown" class="badge bg-warning text-dark fs-6"></div>
                    </div>
                    <div class="progress mt-1" style="height: 4px;">
                        <div id="timeProgress" class="progress-bar bg-warning" role="progressbar" style="width: 100%"></div>
                    </div>
                </div>
            </div>
            @endif

            <form id="examForm" method="POST" action="{{ route('exams.submit', $exam) }}">
                @csrf
                
                <!-- Questions Section -->
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0">
                            <i class="fas fa-question-circle me-2 text-primary"></i>Exam Questions
                            <span class="badge bg-primary ms-2">{{ $exam->questions->count() }} Questions</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        @php $index = 1; @endphp
                        @foreach($exam->questions as $question)
                            <div class="card border-0 bg-light mb-4">
                                <div class="card-body">
                                    <div class="d-flex align-items-start">
                                        <div class="question-number me-3">
                                            <span class="badge bg-primary fs-6 px-3 py-2">{{ $index++ }}</span>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <h6 class="fw-bold mb-0">{{ $question->question }}</h6>
                                                @if(!empty($question->points))
                                                    <span class="badge bg-secondary ms-2">{{ $question->points }} pts</span>
                                                @endif
                                            </div>
                                            
                                            @if(!empty($question->image_path))
                                                @php
                                                    $imgPath = $question->image_path;
                                                    if (\Illuminate\Support\Str::startsWith($imgPath, 'public/')) {
                                                        $imgPath = substr($imgPath, 7);
                                                    }
                                                @endphp
                                                <div class="text-center mb-3">
                                                    <img src="{{ asset('storage/' . ltrim($imgPath, '/')) }}" 
                                                         alt="Question Image" 
                                                         class="img-fluid rounded shadow-sm" 
                                                         style="max-height: 300px; max-width: 100%;">
                                                </div>
                                            @endif
                                            
                                            @if(is_array($question->options))
                                                <div class="row g-2">
                                                    @foreach(['A', 'B', 'C', 'D'] as $option)
                                                        @php 
                                                            $idx = array_search($option, ['A','B','C','D']);
                                                            $optVal = is_array($question->options) ? ($question->options[$option] ?? ($question->options[$idx] ?? '')) : '';
                                                        @endphp
                                                        @if($optVal !== '')
                                                            <div class="col-md-6">
                                                                <div class="option-item p-3 border rounded bg-white">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="radio" 
                                                                               name="answers[{{ $question->id }}]" 
                                                                               id="q{{ $question->id }}_o{{ $option }}" 
                                                                               value="{{ $option }}" required>
                                                                        <label class="form-check-label d-flex align-items-center" for="q{{ $question->id }}_o{{ $option }}">
                                                                            <span class="badge bg-secondary me-2">{{ $option }}</span>
                                                                            <span>{{ $optVal }}</span>
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Submit Section -->
                <div class="card shadow-sm border-0 mt-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="{{ route('trainings.show', $exam->training) }}" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg" onclick="return confirm('Are you sure you want to submit your exam?')">
                                <i class="fas fa-paper-plane me-2"></i>Submit Exam
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Prevent accidental navigation away from the exam
window.onbeforeunload = function() {
    return "Are you sure you want to leave? Your answers will not be saved.";
};

// Remove the warning when submitting the form
document.getElementById('examForm').onsubmit = function() {
    window.onbeforeunload = null;
};

@if($exam->time_limit_minutes)
// Countdown timer functionality (server-sourced end time to avoid reset)
const totalSeconds = {{ $exam->time_limit_minutes * 60 }};
const serverNow = Number({{ isset($serverNowUnix) ? $serverNowUnix : now()->timestamp }}) * 1000;
const clientNow = Date.now();
const skewMs = clientNow - serverNow; // positive if client ahead of server
const endTimestamp = (Number({{ isset($endAtUnix) ? $endAtUnix : (now()->addMinutes($exam->time_limit_minutes)->timestamp) }}) * 1000) + skewMs;
const countdownElement = document.getElementById('countdown');
const timeProgressElement = document.getElementById('timeProgress');
const examForm = document.getElementById('examForm');

function formatTime(seconds) {
    const m = Math.floor(seconds / 60);
    const s = Math.max(0, seconds % 60);
    return `${m}:${String(s).padStart(2, '0')}`;
}

function tick() {
    const now = Date.now();
    let remaining = Math.ceil((endTimestamp - now) / 1000);
    if (!Number.isFinite(remaining)) { remaining = 0; }
    remaining = Math.max(0, remaining);

    countdownElement.textContent = formatTime(remaining);

    const progressPercent = totalSeconds > 0 ? (remaining / totalSeconds) * 100 : 0;
    timeProgressElement.style.width = Math.max(0, Math.min(100, progressPercent)) + '%';

    if (remaining <= 300) {
        timeProgressElement.className = 'progress-bar bg-danger';
        countdownElement.className = 'badge bg-danger text-white fs-6';
        
        // Show warning notification for last 5 minutes
        if (remaining === 300) {
            showTimeWarning('5 minutes remaining!');
        }
    } else if (remaining <= 600) {
        timeProgressElement.className = 'progress-bar bg-warning text-dark';
        countdownElement.className = 'badge bg-warning text-dark fs-6';
        
        // Show warning notification for last 10 minutes
        if (remaining === 600) {
            showTimeWarning('10 minutes remaining!');
        }
    }
    
    // Show warning for last minute
    if (remaining === 60) {
        showTimeWarning('1 minute remaining!');
    }
    
    // Show warning for last 30 seconds
    if (remaining === 30) {
        showTimeWarning('30 seconds remaining!');
    }

    if (remaining <= 0) {
        countdownElement.textContent = 'TIME\'S UP!';
        timeProgressElement.style.width = '0%';
        
        // Show auto-submit notification
        showAutoSubmitNotification();
        
        // Disable all form inputs to prevent further changes
        disableExamForm();
        
        // Auto-submit after a brief delay to show the notification
        setTimeout(() => {
            try {
                // Remove the beforeunload warning for auto-submit
                window.onbeforeunload = null;
                
                // Auto-submit the form
                examForm.submit();
            } catch (e) {
                console.error('Auto-submit failed:', e);
                // As a fallback, try to navigate to submit route
                window.location.href = examForm.action;
            }
        }, 2000); // 2 second delay to show notification
        
        return;
    }

    setTimeout(tick, 1000);
}

tick();

// Helper functions for auto-submit
function showTimeWarning(message) {
    // Create warning notification
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #ffc107;
        color: #000;
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        z-index: 9998;
        font-weight: bold;
        animation: slideIn 0.3s ease-out;
    `;
    
    notification.innerHTML = `
        <div style="display: flex; align-items: center;">
            <span style="font-size: 20px; margin-right: 10px;">⚠️</span>
            <span>${message}</span>
        </div>
    `;
    
    // Add CSS animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
    
    document.body.appendChild(notification);
    
    // Remove notification after 5 seconds
    setTimeout(() => {
        notification.style.animation = 'slideIn 0.3s ease-out reverse';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 5000);
}

function showAutoSubmitNotification() {
    // Create notification overlay
    const notification = document.createElement('div');
    notification.id = 'autoSubmitNotification';
    notification.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.8);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 9999;
        color: white;
        font-family: Arial, sans-serif;
    `;
    
    notification.innerHTML = `
        <div style="background: #dc3545; padding: 30px; border-radius: 10px; text-align: center; max-width: 400px;">
            <div style="font-size: 48px; margin-bottom: 20px;">⏰</div>
            <h2 style="margin-bottom: 15px;">Time's Up!</h2>
            <p style="margin-bottom: 20px;">Your exam will be automatically submitted in 2 seconds.</p>
            <div style="font-size: 24px; font-weight: bold;">Submitting...</div>
        </div>
    `;
    
    document.body.appendChild(notification);
}

function disableExamForm() {
    // Disable all form inputs
    const inputs = examForm.querySelectorAll('input, select, textarea, button');
    inputs.forEach(input => {
        input.disabled = true;
        input.style.opacity = '0.6';
    });
    
    // Add visual indicator
    examForm.style.opacity = '0.6';
    examForm.style.pointerEvents = 'none';
}

@endif

// Add confirmation for form submission
document.addEventListener('DOMContentLoaded', function() {
    const submitButton = document.querySelector('button[type="submit"]');
    if (submitButton) {
        submitButton.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to submit your exam? You cannot change your answers after submission.')) {
                e.preventDefault();
            } else {
                window.onbeforeunload = null;
            }
        });
    }
});
</script>
@endpush

@push('styles')
<style>
/* Cache bust: {{ time() }} */
/* Sticky Timer */
.sticky-timer {
    position: sticky;
    top: 20px;
    z-index: 1000;
    margin-bottom: 20px;
}

.timer-card {
    background: #fff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 12px 16px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.timer-label {
    font-weight: 500;
    color: #495057;
}

/* Header styling */
.bg-gradient-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

/* Option styling */
.option-item {
    transition: all 0.2s ease;
    cursor: pointer;
}

.option-item:hover {
    background-color: #f8f9fa !important;
    border-color: #007bff !important;
}

.option-item .form-check-input:checked + .form-check-label {
    color: #007bff;
    font-weight: 500;
}

.option-item .form-check-input:checked + .form-check-label .badge {
    background-color: #007bff !important;
}

/* Ensure proper spacing */
.container-fluid {
    background-color: #f8f9fa;
    min-height: 100vh;
    padding: 20px 0;
}

/* Responsive Design */
@media (max-width: 768px) {
    .option-item {
        margin-bottom: 8px;
    }
    
    .card-body {
        padding: 16px;
    }
}
</style>
@endpush
@endsection