@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="border rounded" style="border-color: var(--border-soft); background: var(--surface-card)">
                <div class="p-3 d-flex justify-content-between align-items-center border-bottom">
                    <h4 class="mb-0">Departments</h4>
                </div>
                <div class="p-3">
                    @if($departments->isEmpty())
                        <p class="text-center">No departments found.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th>Status</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($departments as $department)
                                        <tr>
                                            <td>{{ $department->name }}</td>
                                            <td>{{ $department->description }}</td>
                                            <td>
                                                @if($department->status === 'approved')
                                                    <span class="badge bg-success">Approved</span>
                                                @elseif($department->status === 'pending')
                                                    <span class="badge bg-warning">Pending</span>
                                                @else
                                                    <span class="badge bg-danger">Rejected</span>
                                                @endif
                                            </td>
                                            <td>{{ $department->created_at->format('M d, Y') }}</td>
                                            <td>
                                                <div class="btn-group">
                                                    <a href="{{ route('departments.show', $department) }}" class="btn btn-sm btn-info">View</a>
                                                    <a href="{{ route('departments.edit', $department) }}" class="btn btn-sm btn-primary">Edit</a>
                                                    <form action="{{ route('departments.destroy', $department) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this department?')">Delete</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-center mt-4">
                            {{ $departments->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 