@props(['module' => null, 'training' => null])

<div class="module-content-dropdown">
    <div class="btn-group w-100" role="group">
        <button type="button" class="btn btn-outline-primary btn-lg py-3" data-bs-toggle="dropdown" aria-expanded="false" style="border-radius: 12px; font-weight: 600;">
            <i class="fas fa-cog me-3"></i>
            Module Content
            <i class="fas fa-chevron-down ms-3"></i>
        </button>
        <ul class="dropdown-menu w-100">
            <li>
                <a class="dropdown-item" href="#" data-content-type="info">
                    <i class="fas fa-info-circle me-2 text-info"></i>
                    <strong>Information</strong>
                    <small class="text-muted d-block">View module content and materials</small>
                </a>
            </li>
        </ul>
    </div>
</div>

<style>
.module-content-dropdown .dropdown-menu {
    min-width: 300px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    border: none;
    border-radius: 12px;
    padding: 0.5rem;
    margin-top: 0.5rem;
}

.module-content-dropdown .dropdown-item {
    padding: 1rem 1.25rem;
    border-radius: 8px;
    margin-bottom: 0.25rem;
    transition: all 0.3s ease;
    border: none;
}

.module-content-dropdown .dropdown-item:last-child {
    margin-bottom: 0;
}

.module-content-dropdown .dropdown-item:hover {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    transform: translateX(5px);
}

.module-content-dropdown .dropdown-item:hover i {
    color: white !important;
}

.module-content-dropdown .dropdown-item i {
    width: 24px;
    text-align: center;
    font-size: 1.1rem;
}

.module-content-dropdown .dropdown-item strong {
    display: block;
    margin-bottom: 0.25rem;
}

.module-content-dropdown .dropdown-item small {
    font-size: 0.85rem;
    opacity: 0.8;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dropdownItems = document.querySelectorAll('.module-content-dropdown .dropdown-item[data-content-type]');
    
    dropdownItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const contentType = this.getAttribute('data-content-type');
            const moduleId = {{ $module ? $module->id : 'null' }};
            const trainingId = {{ $training ? $training->id : 'null' }};
            
            if (contentType === 'info') {
                // Navigate to module info view
                window.location.href = `/trainings/${trainingId}/modules/${moduleId}`;
            }
        });
    });
});
</script>

