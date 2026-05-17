{{-- Main module content, quizzes, and exam sections --}}
@if($hasRealModule)
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">
            <div class="module-header d-flex justify-content-between align-items-center">
                <h3 class="mb-0">{{ $currentModule->title }}</h3>
                @if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead() || (auth()->user()->isHrCoordinator() && !$training->employees->contains(auth()->id())))
                    <a href="{{ route('trainings.modules.edit', [$training, $currentModule->id]) }}" class="btn btn-light">
                        <i class="fas fa-edit"></i> Edit Module
                    </a>
                @endif
            </div>
        </div>
        <div class="card-body">
            {{-- Module Content --}}
            <div class="module-content mb-4">
                {!! $currentModule->content !!}
            </div>

            {{-- Video Content --}}
            @if($currentModule->video_link)
                <div class="video-container mb-4">
                    <h5 class="border-bottom pb-2">
                        <i class="fas fa-video me-2"></i>Video Content
                    </h5>
                    <div class="d-flex flex-column">
                        <div class="ratio ratio-16x9 mb-3">
                            <iframe src="{{ $currentModule->video_link }}" allowfullscreen></iframe>
                        </div>
                        <div class="d-flex align-items-center">
                            <a href="{{ $currentModule->video_link }}" target="_blank" class="text-primary text-decoration-none">
                                <i class="fas fa-external-link-alt me-1"></i>{{ Str::limit($currentModule->video_link, 50) }}
                            </a>
                            <small class="text-muted ms-2">
                                <i class="fas fa-info-circle me-1"></i>Click to open in new tab
                            </small>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Module Materials --}}
            @if($currentModule->materials->isNotEmpty())
                <div class="materials-section mb-4">
                    <h5 class="border-bottom pb-2">
                        <i class="fas fa-file-alt me-2"></i>Module Materials
                    </h5>
                    <div class="list-group">
                        @foreach($currentModule->materials as $material)
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-file me-2"></i>
                                    <div>
                                        <div class="fw-semibold">{{ $material->original_name }}</div>
                                        <small class="text-muted">{{ round($material->file_size / 1024) }} KB</small>
                                    </div>
                                </div>
                                <div class="btn-group">
                                    @if($material->is_viewable)
                                        <a href="{{ route('trainings.view', [$training, $material]) }}" 
                                           class="btn btn-sm btn-outline-primary" target="_blank"
                                           data-bs-toggle="tooltip" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @endif
                                    @if($material->is_downloadable)
                                        <a href="{{ route('trainings.download', [$training, $material]) }}" 
                                           class="btn btn-sm btn-outline-secondary"
                                           data-bs-toggle="tooltip" title="Download">
                                            <i class="fas fa-download"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Quiz Section --}}
            @if($currentModule->has_exam)
                <div class="quiz-section mb-4">
                    <h5 class="border-bottom pb-2">
                        <i class="fas fa-question-circle me-2"></i>Module Quiz
                    </h5>
                    @if($currentModule->latestQuizAttempt && $currentModule->latestQuizAttempt->is_passed)
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> Quiz completed successfully!
                        </div>
                    @else
                        <div class="quiz-actions">
                            @if(!$currentModule->latestQuizAttempt)
                                <a href="{{ route('trainings.module.quiz.take', [$training, $currentModule]) }}" 
                                   class="btn btn-primary">
                                    <i class="fas fa-pencil-alt"></i> Take Quiz
                                </a>
                            @else
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-circle"></i> You need to pass the quiz to complete this module.
                                </div>
                                <form action="{{ route('trainings.module.quiz.retake', [$training, $currentModule]) }}" 
                                      method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-warning">
                                        <i class="fas fa-redo"></i> Retake Quiz
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            {{-- Module Completion Section --}}
            <div class="module-actions mt-4">
                @if(auth()->user()->isHrCoordinator() && $training->isFacilitatedBy(auth()->id()))
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>You are facilitating this training.</strong> You cannot complete modules for trainings you facilitate.
                    </div>
                @elseif(!$isCompleted)
                    <button type="button" class="btn btn-success complete-module-btn" 
                            data-module-id="{{ $currentModule->id }}"
                            data-training-id="{{ $training->id }}">
                        <i class="fas fa-check"></i> Mark Module as Complete
                    </button>
                @else
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> Module completed
                    </div>
                @endif

                @php
                    $allModulesCompleted = $modules->every(fn($mod) => $mod->isCompletedByUser(auth()->id()));
                    $isTrainingCompleted = $enrollment && $enrollment->status === 'completed';
                @endphp

                @if($allModulesCompleted && !$isTrainingCompleted)
                    @if(auth()->user()->isHrCoordinator() && $training->isFacilitatedBy(auth()->id()))
                        <div class="mt-3">
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>You are facilitating this training.</strong> You cannot complete trainings you facilitate.
                            </div>
                        </div>
                    @else
                        <div class="mt-3">
                            <button type="button" class="btn btn-primary complete-training-btn" 
                                    data-training-id="{{ $training->id }}">
                                <i class="fas fa-graduation-cap"></i> Complete Training
                            </button>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
@else
    <div class="alert alert-info">
        <i class="fas fa-info-circle me-2"></i>No modules yet. Please add a module to get started.
    </div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Module completion handler
    document.querySelectorAll('.complete-module-btn').forEach(button => {
        button.addEventListener('click', function() {
            const moduleId = this.dataset.moduleId;
            const trainingId = this.dataset.trainingId;
            
            // Show loading state
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

            fetch(`/trainings/${trainingId}/modules/${moduleId}/complete`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert(data.error);
                    if (data.quiz_required) {
                        window.location.href = `/trainings/${trainingId}/module/${moduleId}/quiz`;
                    } else {
                        this.disabled = false;
                        this.innerHTML = '<i class="fas fa-check"></i> Mark Module as Complete';
                    }
                } else {
                    // Replace button with success message
                    this.replaceWith(`
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> Module completed successfully
                        </div>
                    `);

                    if (data.next_module) {
                        setTimeout(() => {
                            window.location.href = `/trainings/${trainingId}/module/${data.next_module}`;
                        }, 1500);
                    } else if (data.training_completed) {
                        setTimeout(() => {
                            window.location.href = `/trainings/${trainingId}`;
                        }, 1500);
                    } else {
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while completing the module. Please try again.');
                this.disabled = false;
                this.innerHTML = '<i class="fas fa-check"></i> Mark Module as Complete';
            });
        });
    });

    // Training completion handler
    document.querySelectorAll('.complete-training-btn').forEach(button => {
        button.addEventListener('click', function() {
            const trainingId = this.dataset.trainingId;
            
            if (confirm('Are you sure you want to complete this training? This action cannot be undone.')) {
                // Show loading state
                this.disabled = true;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

                fetch(`/trainings/${trainingId}/complete`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        alert(data.error);
                        this.disabled = false;
                        this.innerHTML = '<i class="fas fa-graduation-cap"></i> Complete Training';
                    } else {
                        // Replace button with success message
                        this.replaceWith(`
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> Training completed successfully
                            </div>
                        `);

                        setTimeout(() => {
                            window.location.href = data.redirect || `/trainings/${trainingId}`;
                        }, 1500);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while completing the training. Please try again.');
                    this.disabled = false;
                    this.innerHTML = '<i class="fas fa-graduation-cap"></i> Complete Training';
                });
            }
        });
    });
});
</script>
@endpush 