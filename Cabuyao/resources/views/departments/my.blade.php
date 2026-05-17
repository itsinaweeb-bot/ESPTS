@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="fw-bold mb-0">Assigned Departments</h1>
        <div>
            <a href="{{ route('departments.index') }}" class="btn btn-outline-secondary btn-sm">All Departments</a>
        </div>
    </div>

    <div class="row g-4">
        @forelse($departments as $department)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-semibold mb-1">{{ $department->name }}</h5>
                        <p class="text-muted mb-2">{{ Str::limit($department->description, 100) }}</p>
                        <div class="d-flex gap-2">
                            <a href="{{ route('departments.show', $department) }}" class="btn btn-primary flex-fill">View</a>
                            @if(auth()->user()->isHrAdmin() || (auth()->user()->isHrHead() && auth()->user()->department_id === $department->id))
                                <a href="{{ route('departments.edit', $department) }}" class="btn btn-outline-secondary flex-fill">
                                    <i class="fas fa-edit me-1"></i>Edit
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-info">No assigned departments.</div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $departments->links() }}
    </div>
</div>
@endsection





