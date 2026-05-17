@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-11">
            <!-- Header Section -->
            <div class="d-flex align-items-center mb-4">
                <div class="me-3">
                    <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-building text-white fs-5"></i>
                    </div>
                </div>
                <div>
                    <h1 class="h3 mb-0">Edit Department</h1>
                    <p class="text-muted mb-0">Update department information and assign coordinators</p>
                </div>
            </div>

            <!-- Form Card -->
            <div class="card shadow-sm" style="border: 1px solid #000;">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-edit text-primary me-2"></i>
                        Department Details
                    </h5>
                </div>
                <div class="card-body p-6">
                    <form method="POST" action="{{ route('departments.update', $department) }}" id="departmentForm">
                        @csrf
                        @method('PUT')

                        <!-- Department Name -->
                        <div class="mb-4">
                            <label for="name" class="form-label fw-semibold">
                                <i class="fas fa-tag text-muted me-1"></i>
                                Department Name
                                <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   name="name" 
                                   id="name"
                                   class="form-control form-control-lg @error('name') is-invalid @enderror" 
                                   value="{{ old('name', $department->name) }}" 
                                   placeholder="Enter department name"
                                   required>
                            @error('name')
                                <div class="invalid-feedback">
                                    <i class="fas fa-exclamation-circle me-1"></i>
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <!-- Description -->
                        <div class="mb-4">
                            <label for="description" class="form-label fw-semibold">
                                <i class="fas fa-align-left text-muted me-1"></i>
                                Description
                                <span class="text-danger">*</span>
                            </label>
                            <textarea name="description" 
                                      id="description"
                                      class="form-control @error('description') is-invalid @enderror" 
                                      rows="8" 
                                      placeholder="Enter department description"
                                      required>{{ old('description', $department->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">
                                    <i class="fas fa-exclamation-circle me-1"></i>
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <!-- HR Coordinators Section -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold mb-3">
                                <i class="fas fa-users text-muted me-1"></i>
                                HR Coordinators & HR Heads
                            </label>
                            <div class="border rounded-3 p-4 bg-light" style="max-height: 500px; overflow-y: auto;">
                                <div class="row g-2">
                                    @forelse($coordinators as $coord)
                                    <div class="col-12 col-md-6 col-lg-6 col-xl-4">
                                        <div class="card h-100 border-0 shadow-sm coordinator-card">
                                            <div class="card-body p-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" 
                                                           type="checkbox" 
                                                           name="coordinator_ids[]" 
                                                           id="coord_{{ $coord->id }}" 
                                                           value="{{ $coord->id }}" 
                                                           {{ in_array($coord->id, $assignedCoordinatorIds ?? []) ? 'checked' : '' }}>
                                                    <label class="form-check-label w-100" for="coord_{{ $coord->id }}">
                                                        <div class="d-flex align-items-center">
                                                            <div class="me-2 flex-shrink-0">
                                                                @if($coord->profile_picture)
                                                                    <img src="{{ asset('storage/' . $coord->profile_picture) }}" 
                                                                         alt="{{ $coord->name }}" 
                                                                         class="rounded-circle border" 
                                                                         style="width: 36px; height: 36px; object-fit: cover;">
                                                                @else
                                                                    <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center border" style="width: 36px; height: 36px;">
                                                                        <span class="text-white fw-bold small">{{ substr($coord->name, 0, 1) }}</span>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                            <div class="flex-grow-1">
                                                                <h6 class="mb-1 fw-bold text-dark small">{{ $coord->name }}</h6>
                                                                <p class="mb-1 text-muted" style="font-size: 0.75rem;">{{ $coord->email }}</p>
                                                                <span class="badge {{ $coord->role === 'hr_head' ? 'bg-primary' : 'bg-success' }} text-white" style="font-size: 0.65rem;">
                                                                    <i class="fas {{ $coord->role === 'hr_head' ? 'fa-crown' : 'fa-user-tie' }} me-1"></i>
                                                                    {{ $coord->role === 'hr_head' ? 'HR Head' : 'HR Coordinator' }}
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @empty
                                    <div class="col-12">
                                        <div class="text-center text-muted py-5">
                                            <i class="fas fa-users fa-3x mb-3 text-muted"></i>
                                            <h5 class="text-muted">No HR Coordinators or HR Heads available</h5>
                                            <p class="mb-0">Add HR Coordinators or HR Heads to assign them to this department.</p>
                                        </div>
                                    </div>
                                    @endforelse
                                </div>
                            </div>
                            <div class="form-text mt-3">
                                <i class="fas fa-info-circle me-1"></i>
                                Select one or more HR Coordinators or HR Heads to manage this department.
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex gap-3 pt-3 border-top">
                            <a href="{{ route('departments.index') }}" class="btn btn-outline-secondary btn-lg px-4">
                                <i class="fas fa-arrow-left me-2"></i>
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg px-4">
                                <i class="fas fa-save me-2"></i>
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Custom Styles -->
<style>
    .form-control:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
    }
    
    .form-check-input:checked {
        background-color: #0d6efd;
        border-color: #0d6efd;
    }
    
    .form-check:hover {
        background-color: rgba(13, 110, 253, 0.05);
        border-radius: 0.375rem;
    }
    
    .card {
        transition: all 0.3s ease;
        border: 1px solid #000 !important;
    }
    
    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
    }
    
    /* Make form elements bigger */
    .form-control {
        font-size: 1.1rem;
        padding: 0.75rem 1rem;
    }
    
    .form-control-lg {
        font-size: 1.2rem;
        padding: 1rem 1.25rem;
    }
    
    .btn-lg {
        font-size: 1.1rem;
        padding: 0.75rem 2rem;
    }
    
    /* Increase spacing between form elements */
    .mb-4 {
        margin-bottom: 3rem !important;
    }
    
    /* Make the card even bigger */
    .card {
        min-height: 800px;
    }
    
    .card-body {
        padding: 4rem !important;
    }
    
    /* Increase header padding */
    .card-header {
        padding: 2rem 4rem !important;
    }
    
    /* Coordinator cards styling */
    .coordinator-card {
        transition: all 0.3s ease;
        cursor: pointer;
        min-height: auto;
    }
    
    .coordinator-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.1) !important;
    }
    
    .coordinator-card .form-check-input:checked + .form-check-label .card {
        background-color: rgba(13, 110, 253, 0.1);
        border: 1px solid #0d6efd !important;
    }
    
    .coordinator-card .form-check-input:checked + .form-check-label {
        color: #0d6efd;
    }
    
    .coordinator-card .form-check-input {
        margin-top: 0.25rem;
        margin-right: 0.5rem;
    }
    
    .coordinator-card .badge {
        font-size: 0.65rem;
        padding: 0.25rem 0.5rem;
    }
    
    .coordinator-card .card-body {
        padding: 0.75rem !important;
    }
    
    .coordinator-card .form-check-label {
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    
    .coordinator-card h6 {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }
    
    .coordinator-card p {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }
</style>
@endsection



