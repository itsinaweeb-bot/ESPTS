@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Header Section -->
            <div class="d-flex align-items-center mb-4">
                <div class="me-3">
                    @if($user->profile_picture)
                        <img src="{{ asset('storage/' . $user->profile_picture) }}" 
                             alt="{{ $user->name }}" 
                             class="rounded-circle" 
                             style="width: 50px; height: 50px; object-fit: cover;">
                    @else
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <span class="text-white fs-4 fw-bold">{{ substr($user->name, 0, 1) }}</span>
                        </div>
                    @endif
                </div>
                <div>
                    <h1 class="h3 mb-0">Edit User</h1>
                    <p class="text-muted mb-0">Update user information and permissions</p>
                </div>
            </div>

            <!-- Form Card -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-edit text-primary me-2"></i>
                        User Information
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('users.update', $user) }}" id="userForm">
                        @csrf
                        @method('PUT')

                        <!-- Basic Information Section -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary fw-semibold mb-3">
                                    <i class="fas fa-user me-2"></i>
                                    Basic Information
                                </h6>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label fw-semibold">
                                        <i class="fas fa-user text-muted me-1"></i>
                                        Full Name
                                        <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" 
                                           name="name" 
                                           id="name"
                                           class="form-control @error('name') is-invalid @enderror" 
                                           value="{{ old('name', $user->name) }}" 
                                           placeholder="Enter full name"
                                           required>
                                    @error('name')
                                        <div class="invalid-feedback">
                                            <i class="fas fa-exclamation-circle me-1"></i>
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label fw-semibold">
                                        <i class="fas fa-envelope text-muted me-1"></i>
                                        Email Address
                                        <span class="text-danger">*</span>
                                    </label>
                                    <input type="email" 
                                           name="email" 
                                           id="email"
                                           class="form-control @error('email') is-invalid @enderror" 
                                           value="{{ old('email', $user->email) }}" 
                                           placeholder="Enter email address"
                                           required>
                                    @error('email')
                                        <div class="invalid-feedback">
                                            <i class="fas fa-exclamation-circle me-1"></i>
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Role and Department Section -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary fw-semibold mb-3">
                                    <i class="fas fa-shield-alt me-2"></i>
                                    Role & Department
                                </h6>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="role" class="form-label fw-semibold">
                                        <i class="fas fa-user-tag text-muted me-1"></i>
                                        Role
                                        <span class="text-danger">*</span>
                                    </label>
                                    <select name="role" 
                                            id="role"
                                            class="form-select @error('role') is-invalid @enderror" 
                                            required>
                                        <option value="">Select a role</option>
                                        <option value="hr_admin" {{ old('role', $user->role) == 'hr_admin' ? 'selected' : '' }}
                                                @if(auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) disabled @endif>
                                            HR Administrator
                                        </option>
                                        <option value="hr_head" {{ old('role', $user->role) == 'hr_head' ? 'selected' : '' }}
                                                @if(auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) disabled @endif>
                                            HR Head
                                        </option>
                                        <option value="hr_coordinator" {{ old('role', $user->role) == 'hr_coordinator' ? 'selected' : '' }}>
                                            HR Coordinator
                                        </option>
                                        <option value="employee" {{ old('role', $user->role) == 'employee' ? 'selected' : '' }}>
                                            Employee
                                        </option>
                                    </select>
                                    @error('role')
                                        <div class="invalid-feedback">
                                            <i class="fas fa-exclamation-circle me-1"></i>
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="department_id" class="form-label fw-semibold">
                                        <i class="fas fa-building text-muted me-1"></i>
                                        Department
                                        <span class="text-danger">*</span>
                                    </label>
                                    <select name="department_id" 
                                            id="department_id"
                                            class="form-select @error('department_id') is-invalid @enderror" 
                                            required>
                                        <option value="">Select a department</option>
                                        @foreach($departments ?? [] as $department)
                                            <option value="{{ $department->id }}" 
                                                    {{ old('department_id', $user->department_id) == $department->id ? 'selected' : '' }}>
                                                {{ $department->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('department_id')
                                        <div class="invalid-feedback">
                                            <i class="fas fa-exclamation-circle me-1"></i>
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Password Section -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary fw-semibold mb-3">
                                    <i class="fas fa-lock me-2"></i>
                                    Password (Optional)
                                </h6>
                                <p class="text-muted small mb-3">Leave blank to keep current password</p>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password" class="form-label fw-semibold">
                                        <i class="fas fa-key text-muted me-1"></i>
                                        New Password
                                    </label>
                                    <input type="password" 
                                           name="password" 
                                           id="password"
                                           class="form-control @error('password') is-invalid @enderror" 
                                           placeholder="Enter new password">
                                    @error('password')
                                        <div class="invalid-feedback">
                                            <i class="fas fa-exclamation-circle me-1"></i>
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password_confirmation" class="form-label fw-semibold">
                                        <i class="fas fa-key text-muted me-1"></i>
                                        Confirm Password
                                    </label>
                                    <input type="password" 
                                           name="password_confirmation" 
                                           id="password_confirmation"
                                           class="form-control" 
                                           placeholder="Confirm new password">
                                </div>
                            </div>
                        </div>

                        <!-- Status Section -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary fw-semibold mb-3">
                                    <i class="fas fa-check-circle me-2"></i>
                                    Account Status
                                </h6>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           name="is_approved" 
                                           id="is_approved" 
                                           value="1" 
                                           {{ old('is_approved', $user->is_approved) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_approved">
                                        <i class="fas fa-check-circle text-success me-1"></i>
                                        Account Approved
                                    </label>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Approved users can access the system. Uncheck to disable access.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex gap-3 pt-3 border-top">
                            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary btn-lg px-4">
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
    .form-control:focus, .form-select:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
    }
    
    .form-check-input:checked {
        background-color: #0d6efd;
        border-color: #0d6efd;
    }
    
    .form-check-input:focus {
        box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
    }
    
    .card {
        transition: all 0.3s ease;
    }
    
    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
    }
    
    .form-switch .form-check-input:checked {
        background-color: #198754;
        border-color: #198754;
    }
    
    .form-switch .form-check-input:focus {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23fff'/%3e%3c/svg%3e");
    }
</style>

<!-- JavaScript for form validation -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('userForm');
    const password = document.getElementById('password');
    const passwordConfirmation = document.getElementById('password_confirmation');
    
    // Password confirmation validation
    function validatePassword() {
        if (password.value !== passwordConfirmation.value) {
            passwordConfirmation.setCustomValidity('Passwords do not match');
        } else {
            passwordConfirmation.setCustomValidity('');
        }
    }
    
    password.addEventListener('input', validatePassword);
    passwordConfirmation.addEventListener('input', validatePassword);
    
    // Form submission
    form.addEventListener('submit', function(e) {
        validatePassword();
        if (!form.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        form.classList.add('was-validated');
    });
});
</script>
@endsection 