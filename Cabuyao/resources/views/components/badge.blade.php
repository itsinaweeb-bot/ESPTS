@props(['type' => 'secondary', 'icon' => null, 'size' => 'sm'])

@php
    $classes = [
        'badge' => true,
        'badge-' . $type => true,
        'badge-' . $size => $size !== 'md',
    ];
    
    $classString = implode(' ', array_filter($classes, function($value) {
        return $value === true;
    }));
@endphp

<span {{ $attributes->merge(['class' => $classString]) }}>
    @if($icon)
        <i class="fas fa-{{ $icon }} me-1"></i>
    @endif
    {{ $slot }}
</span>

<style>
.badge {
    display: inline-flex;
    align-items: center;
    padding: 0.2rem 0.5rem;
    font-size: 0.72rem;
    font-weight: 500;
    line-height: 1;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: 999px;
    border: 1px solid rgba(0,0,0,.12);
    transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
}

.badge-sm {
    padding: 0.125rem 0.375rem;
    font-size: 0.625rem;
}

.badge-lg {
    padding: 0.375rem 0.75rem;
    font-size: 0.875rem;
}

.badge-primary {
    color: #fff;
    background-color: #0d6efd;
}

.badge-secondary {
    color: #fff;
    background-color: #6c757d;
}

.badge-success {
    color: #fff;
    background-color: #198754;
}

.badge-danger {
    color: #fff;
    background-color: #dc3545;
    box-shadow: inset 0 0 0 1px rgba(255,255,255,.15);
}

.badge-warning {
    color: #000;
    background-color: #ffc107;
}

.badge-info {
    color: #0c5460;
    background-color: #d1f7ff;
    border-color: #9ae7fb;
}

/* Enhanced priority badge with premium look */
.badge-priority {
    color: #b8860b;
    background: linear-gradient(135deg, #ffd700, #ffed4e, #ffd700);
    border: 1px solid #daa520;
    box-shadow: 
        0 2px 4px rgba(218, 165, 32, 0.3),
        0 1px 2px rgba(0, 0, 0, 0.1),
        inset 0 1px 0 rgba(255, 255, 255, 0.8),
        inset 0 -1px 0 rgba(218, 165, 32, 0.3);
    font-weight: 600;
    text-shadow: 0 1px 0 rgba(255, 255, 255, 0.5);
    position: relative;
    overflow: hidden;
    animation: priorityGlow 2s ease-in-out infinite alternate;
}

.badge-priority::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
    animation: priorityShine 3s ease-in-out infinite;
}

.badge-priority i {
    color: #b8860b !important;
    text-shadow: 0 1px 0 rgba(255, 255, 255, 0.5);
    animation: priorityPulse 1.5s ease-in-out infinite;
}

@keyframes priorityGlow {
    0% {
        box-shadow: 
            0 2px 4px rgba(218, 165, 32, 0.3),
            0 1px 2px rgba(0, 0, 0, 0.1),
            inset 0 1px 0 rgba(255, 255, 255, 0.8),
            inset 0 -1px 0 rgba(218, 165, 32, 0.3);
    }
    100% {
        box-shadow: 
            0 2px 8px rgba(218, 165, 32, 0.5),
            0 1px 4px rgba(0, 0, 0, 0.15),
            inset 0 1px 0 rgba(255, 255, 255, 0.9),
            inset 0 -1px 0 rgba(218, 165, 32, 0.4);
    }
}

@keyframes priorityShine {
    0% {
        left: -100%;
    }
    50% {
        left: 100%;
    }
    100% {
        left: 100%;
    }
}

@keyframes priorityPulse {
    0%, 100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.1);
    }
}

.badge-light {
    color: #000;
    background-color: #f8f9fa;
}

.badge-dark {
    color: #fff;
    background-color: #212529;
}
</style>

