@props(['module', 'showProgress' => true])

<div class="card module-card mb-3 {{ $module->is_priority ? 'border-danger' : '' }}">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            @if($module->is_priority)
                <x-badge type="priority" icon="star" size="sm" class="me-2">Priority</x-badge>
            @endif
            <h6 class="mb-0">{{ $module->title }}</h6>
        </div>
        <div class="d-flex gap-2">
            @php
                $completionBadge = $module->completion_badge;
            @endphp
            <x-badge :type="str_replace('badge-', '', $completionBadge['class'])" :icon="$completionBadge['icon']" size="sm">
                {{ $completionBadge['text'] }}
            </x-badge>
            
            @if($module->exam_badge)
                @php
                    $examBadge = $module->exam_badge;
                @endphp
                <x-badge :type="str_replace('badge-', '', $examBadge['class'])" :icon="$examBadge['icon']" size="sm">
                    {{ $examBadge['text'] }}
                </x-badge>
            @endif
        </div>
    </div>
    
    <div class="card-body">
        <p class="card-text text-muted">{{ Str::limit($module->description, 150) }}</p>
        
        <div class="row mb-3">
            <div class="col-md-4">
                <small class="text-muted">Duration:</small>
                <div class="fw-bold">
                    @if($module->duration)
                        {{ $module->duration }} minutes
                    @else
                        N/A
                    @endif
                </div>
            </div>
            <div class="col-md-4">
                <small class="text-muted">Type:</small>
                <div class="fw-bold text-capitalize">{{ $module->module_type ?? 'Reading' }}</div>
            </div>
            <div class="col-md-4">
                <small class="text-muted">Difficulty:</small>
                <div class="fw-bold text-capitalize">{{ $module->difficulty_level ?? 'Beginner' }}</div>
            </div>
        </div>

        @if($showProgress && $module->time_spent > 0)
            <div class="mb-3">
                <small class="text-muted">Time Spent:</small>
                <div class="progress mt-1" style="height: 6px;">
                    @php
                        $duration = $module->duration ?: 60; // Default to 60 minutes if no duration
                        $progress = min(100, ($module->time_spent / $duration) * 100);
                    @endphp
                    <div class="progress-bar bg-info" role="progressbar" 
                         style="width: {{ $progress }}%" 
                         aria-valuenow="{{ $progress }}" 
                         aria-valuemin="0" 
                         aria-valuemax="100">
                    </div>
                </div>
                <small class="text-muted">{{ $module->time_spent }} / {{ $duration }} minutes</small>
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex gap-2">
                @if($module->has_exam)
                    <x-badge type="info" icon="clipboard-check" size="sm">Exam Available</x-badge>
                @endif
                @if($module->has_exercise)
                    <x-badge type="warning" icon="dumbbell" size="sm">Exercise</x-badge>
                @endif
                @if($module->has_discussion)
                    <x-badge type="primary" icon="comments" size="sm">Discussion</x-badge>
                @endif
            </div>
            <div>
                <a href="{{ route('trainings.modules.view', ['training' => $module->training_id, 'module' => $module->id]) }}" 
                   class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-play me-1"></i> Start Module
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.module-card {
    transition: all 0.3s ease;
}

.module-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.module-card.border-danger {
    border-left: 4px solid #dc3545;
}
</style>
