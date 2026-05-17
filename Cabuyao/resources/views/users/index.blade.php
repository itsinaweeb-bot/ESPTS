@extends('layouts.app')

@section('content')
<div class="container-fluid">
	<div class="row justify-content-center">
		<div class="col-12">
			<div class="border rounded" style="border-color: var(--border-soft); background: var(--surface-card)">
				<div class="p-3 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center border-bottom">
					<h5 class="mb-2 mb-sm-0">User Management</h5>
					<div>
						<a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">Add New User</a>
					</div>
				</div>

				<div class="p-3">
					<div class="mb-3">
						<form method="GET" class="row g-3" id="filterForm">
							<div class="col-md-4">
								<input type="text" name="search" id="searchInput" class="form-control" placeholder="Search by name or email..." value="{{ request('search') }}">
							</div>
							<div class="col-md-3">
								<select name="department_id" id="departmentSelect" class="form-select">
									<option value="">All Departments</option>
									@foreach(\App\Models\Department::where('status', 'approved')->get() as $department)
										<option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>
											{{ $department->name }}
										</option>
									@endforeach
								</select>
							</div>
							<div class="col-md-3">
								<select name="status" id="statusSelect" class="form-select">
									<option value="">All Status</option>
									<option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
									<option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
									<option value="declined" {{ request('status') == 'declined' ? 'selected' : '' }}>Declined</option>
								</select>
							</div>
							<div class="col-md-2">
								<div class="d-flex gap-2">
									@if(request('search') || request('department_id') || request('status'))
										<a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Clear</a>
									@endif
								</div>
							</div>
						</form>
					</div>

					<div class="table-responsive">
						<table class="table table-striped">
							<thead>
								<tr>
									<th>User ID</th>
									<th>Name</th>
									<th>Email</th>
									<th>Role</th>
									<th>Department</th>
									<th>Status</th>
									<th>Actions</th>
								</tr>
							</thead>
							<tbody>
								@foreach($users as $user)
									<tr>
										<td>
											<code class="bg-light px-2 py-1 rounded">{{ $user->id }}</code>
										</td>
										<td>{{ $user->name }}</td>
										<td>{{ $user->email }}</td>
										<td>
							<span>{{ ucfirst(str_replace('_', ' ', $user->role)) }}</span>
										</td>
										<td>{{ $user->department->name ?? 'N/A' }}</td>
										<td>
											@if($user->status === 'approved')
												<span class="badge bg-success">Approved</span>
											@elseif($user->status === 'declined')
												<span class="badge bg-danger">Declined</span>
											@else
												<span class="badge bg-warning text-dark">Pending</span>
											@endif
										</td>
										<td>
							<div class="btn-group btn-group-sm" role="group">
								@if($user->status === 'approved')
									<a href="{{ route('users.edit', $user) }}" class="btn btn-outline-dark">Edit</a>
									<a href="{{ route('users.show', $user) }}" class="btn btn-outline-dark">View</a>
								@endif
								@if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead() || auth()->user()->isHrCoordinator())
									@if($user->status === 'pending')
										<a href="{{ route('users.approve', $user) }}" class="btn btn-outline-success">Approve</a>
										<a href="{{ route('users.reject', $user) }}" class="btn btn-outline-danger">Decline</a>
									@elseif($user->status === 'approved')
										<a href="{{ route('users.reject', $user) }}" class="btn btn-outline-warning">Unapprove</a>
									@elseif($user->status === 'declined')
										<a href="{{ route('users.approve', $user) }}" class="btn btn-outline-success">Approve</a>
									@endif
								@endif
							</div>
										</td>
									</tr>
								@endforeach
							</tbody>
						</table>
					</div>

					<div class="d-flex justify-content-center">
						{{ $users->links() }}
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const departmentSelect = document.getElementById('departmentSelect');
    const statusSelect = document.getElementById('statusSelect');
    const filterForm = document.getElementById('filterForm');
    
    let searchTimeout;
    
    // Auto-submit on search input with debouncing
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            filterForm.submit();
        }, 500); // 500ms delay to avoid too many requests
    });
    
    // Auto-submit on select changes
    departmentSelect.addEventListener('change', function() {
        filterForm.submit();
    });
    
    statusSelect.addEventListener('change', function() {
        filterForm.submit();
    });
});
</script>
@endsection 