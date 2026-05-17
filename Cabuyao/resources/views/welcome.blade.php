@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 text-center">
            <h1 class="display-4 mb-4">Welcome to the Training Management System</h1>
            <p class="lead mb-5">
                A comprehensive platform for managing employee training, exams, and professional development.
                Join us to enhance your skills and advance your career.
            </p>

            @guest
                <div class="row justify-content-center mb-5">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-body text-center">
                                <h5 class="card-title">Get Started</h5>
                                <p class="card-text">Sign in to your account or create a new one to access training materials and track your progress.</p>
                                <a href="{{ route('auth') }}" class="btn btn-primary btn-lg">Login / Register</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-5">
                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <i class="fas fa-graduation-cap fa-3x mb-3 text-primary"></i>
                                <h5 class="card-title">Training Programs</h5>
                                <p class="card-text">Access a wide range of training materials and courses.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <i class="fas fa-tasks fa-3x mb-3 text-primary"></i>
                                <h5 class="card-title">Exams & Assessments</h5>
                                <p class="card-text">Test your knowledge and track your progress.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <i class="fas fa-certificate fa-3x mb-3 text-primary"></i>
                                <h5 class="card-title">Certifications</h5>
                                <p class="card-text">Earn certificates for completed trainings and exams.</p>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title">Trainings</h5>
                                <p class="card-text">Browse available training programs and enroll in courses.</p>
                                <a href="{{ route('trainings.index') }}" class="btn btn-primary">View Trainings</a>
                            </div>
                        </div>
                    </div>

                    @if(auth()->user()->isHrAdmin())
                        <div class="col-md-4 mb-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h5 class="card-title">Departments</h5>
                                    <p class="card-text">Manage departments and their training requirements.</p>
                                    <a href="{{ route('departments.index') }}" class="btn btn-primary">Manage Departments</a>
                                </div>
                            </div>
                        </div>
                    @endif
                    @if(auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator())
                        <div class="col-md-4 mb-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h5 class="card-title">User Management</h5>
                                    <p class="card-text">Approve new user registrations and manage accounts.</p>
                                    <a href="{{ route('users.index') }}" class="btn btn-primary">Manage Users</a>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endguest
        </div>
    </div>
</div>
@endsection
