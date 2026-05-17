@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-10">
            <div class="card shadow-sm mb-4" style="border: 1px solid #000; overflow: hidden; border-radius: .5rem;">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 42px; height: 42px;">
                            <i class="fas fa-book-open text-white"></i>
                        </div>
                        <div>
                            <h5 class="mb-0">{{ $module->title }}</h5>
                            <small class="text-muted">Part of: {{ $training->title }}</small>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('trainings.show', $training) }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-arrow-left me-1"></i> Back to Training
                        </a>
                        @if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead() || (auth()->user()->isHrCoordinator() && !$training->employees->contains(auth()->id())))
                            <a href="{{ route('trainings.modules.edit', [$training, $module]) }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-edit me-1"></i> Edit Module
                            </a>
                        @endif
                    </div>
                </div>
                    
                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-12 col-lg-8">
                            @if($module->content)
                                <div class="module-content p-3 border rounded" style="background: var(--surface-card); border: 1px solid #000;">
                                    {!! $module->content !!}
                                </div>
                            @endif
                            
                            @if($module->materials->count() > 0)
                                <div class="mt-4">
                                    <h6 class="text-muted mb-3 d-flex align-items-center">
                                        <i class="fas fa-folder me-2"></i>
                                        Module Materials
                                    </h6>
                                    <ul class="list-group list-group-flush rounded border">
                                        @foreach($module->materials as $material)
                                            <li class="list-group-item d-flex align-items-center">
                                                <i class="fas fa-file text-muted me-2"></i>
                                                <a href="{{ route('trainings.materials.view', [$training, $material]) }}" target="_blank" class="text-decoration-none">
                                                    {{ $material->original_name ?? basename($material->file_path) }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                                
            @if(auth()->user()->isEmployee())
                        <div class="col-12 col-lg-4">

                            <div class="card shadow-sm sticky-top" style="top: 90px; border: 1px solid #000; overflow: hidden; border-radius: .5rem;">
                                <div class="card-header bg-white border-0">
                                    <h6 class="mb-0">Actions</h6>
                </div>
                <div class="card-body">
                    @php
                        $alreadyCompleted = $module->isCompletedByUser(auth()->id());
                        $canComplete = !$alreadyCompleted;
                        $examMessage = '';
                        
                        if ($canComplete && $module->has_exam && $module->exam) {
                            $latestAttempt = $module->exam->attempts()
                                ->where('user_id', auth()->id())
                                ->latest()
                                ->first();
                            
                            if (!$latestAttempt || !$latestAttempt->is_passed) {
                                $canComplete = false;
                                $examMessage = 'You must pass the module exam before completing this module.';
                            }
                        }
                    @endphp
                    
                    @if($alreadyCompleted)
                        <div class="alert alert-success d-flex align-items-center" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <div>This module is completed.</div>
                        </div>
                        <button class="btn btn-success w-100" disabled>
                            <i class="fas fa-check me-2"></i> Completed
                        </button>
                    @elseif($canComplete)
                        <form action="{{ route('trainings.modules.complete', [$training, $module]) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-success w-100">
                                <i class="fas fa-check-circle me-2"></i> Mark as Complete
                            </button>
                        </form>
                    @else
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            {{ $examMessage }}
                        </div>
                        @if($module->exam)
                            <a href="{{ route('exams.take', $module->exam) }}" class="btn btn-primary w-100">
                                <i class="fas fa-file-signature me-2"></i> Take Exam
                            </a>
                        @endif
                    @endif
                </div>
            </div>
                </div>
                        @endif
                            </div>
                            </div>
                        </div>
        </div>
    </div>
</div>
@endsection 

@push('styles')
<style>
    .module-content { line-height: 1.6; }
    
    .module-content h1, .module-content h2, .module-content h3, 
    .module-content h4, .module-content h5, .module-content h6 {
        color: #2c3e50;
        margin-top: 1.5rem;
        margin-bottom: 1rem;
    }
    
    .module-content p { margin-bottom: 1rem; }
    
    .module-content ul, .module-content ol {
        margin-bottom: 1rem;
        padding-left: 2rem;
    }
    
    .module-content li {
        margin-bottom: 0.5rem;
    }
</style>
@endpush
