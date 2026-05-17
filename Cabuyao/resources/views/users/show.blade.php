@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">User Details</h4>
                    <div class="d-flex gap-2">
                        <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">Back to List</a>
                        @if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead() || (auth()->user()->isHrCoordinator() && auth()->user()->coordinatedDepartments()->where('departments.id', $user->department_id)->exists()))
                            <a href="{{ route('users.edit', $user) }}" class="btn btn-primary btn-sm">Edit User</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="text-center mb-4">
                                @if($user->profile_picture)
                                    <img src="{{ asset('storage/' . $user->profile_picture) }}" alt="Profile Picture" class="rounded-circle" style="width: 100px; height: 100px; object-fit: cover;">
                                @else
                                    <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 100px; height: 100px;">
                                        <span class="text-white fs-2 fw-bold">{{ substr($user->name, 0, 1) }}</span>
                                    </div>
                                @endif
                                <h5 class="mt-3 mb-1">{{ $user->name }}</h5>
                                <p class="text-muted mb-0">{{ $user->email }}</p>
                                
                                @if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead() || (auth()->user()->isHrCoordinator() && auth()->user()->coordinatedDepartments()->where('departments.id', $user->department_id)->exists()))
                                    <button type="button" class="btn btn-sm btn-outline-primary mt-2" data-bs-toggle="modal" data-bs-target="#profilePictureModal">
                                        <i class="fas fa-camera"></i> Upload Photo
                                    </button>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="row">
                                <div class="col-sm-6 mb-3">
                                    <span class="fw-semibold">Role:</span>
                                    <span class="ms-2">{{ ucfirst(str_replace('_', ' ', $user->role)) }}</span>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <span class="fw-semibold">Status:</span>
                                    @if($user->status === 'approved')
                                        <span class="badge bg-success ms-2">Approved</span>
                                    @elseif($user->status === 'declined')
                                        <span class="badge bg-danger ms-2">Declined</span>
                                    @else
                                        <span class="badge bg-warning text-dark ms-2">Pending Approval</span>
                                    @endif
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <span class="fw-semibold">Department:</span>
                                    <span class="ms-2">{{ $user->department->name ?? 'No Department' }}</span>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <span class="fw-semibold">Joined:</span>
                                    <span class="ms-2">{{ $user->created_at->format('M d, Y') }}</span>
                                </div>
                                @if($user->approved_at)
                                <div class="col-sm-6 mb-3">
                                    <span class="fw-semibold">Approved:</span>
                                    <span class="ms-2">{{ $user->approved_at->format('M d, Y') }}</span>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="fw-bold">Training Statistics</h6>
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="border rounded p-2">
                                        <div class="fw-bold text-primary fs-4">{{ $user->enrollments->count() }}</div>
                                        <small class="text-muted">Total Assigned</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="border rounded p-2">
                                        <div class="fw-bold text-success fs-4">{{ $user->enrollments->where('status', 'completed')->count() }}</div>
                                        <small class="text-muted">Completed</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="border rounded p-2">
                                        <div class="fw-bold text-warning fs-4">{{ $user->enrollments->whereIn('status', ['assigned', 'approved', 'pending'])->count() }}</div>
                                        <small class="text-muted">In Progress</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold">Recent Activity</h6>
                            @if($user->enrollments->count() > 0)
                                <div class="list-group list-group-flush">
                                    @foreach($user->enrollments->take(3) as $enrollment)
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <div>
                                                <div class="fw-semibold">{{ $enrollment->training->title }}</div>
                                                <small class="text-muted">{{ $enrollment->training->department->name }}</small>
                                            </div>
                                            <span class="badge bg-{{ $enrollment->status === 'completed' ? 'success' : ($enrollment->status === 'approved' ? 'primary' : 'warning') }}">
                                                {{ ucfirst($enrollment->status) }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-muted">No training enrollments yet.</p>
                            @endif
                        </div>
                    </div>

                    @if($user->enrollments->count() > 0)
                    <hr>
                    <h6 class="fw-bold">All Training Enrollments</h6>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Training</th>
                                    <th>Department</th>
                                    <th>Status</th>
                                    <th>Assigned Date</th>
                                    <th>Completed Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($user->enrollments as $enrollment)
                                    <tr>
                                        <td>{{ $enrollment->training->title }}</td>
                                        <td>{{ $enrollment->training->department->name }}</td>
                                        <td>
                                            <span class="badge bg-{{ $enrollment->status === 'completed' ? 'success' : ($enrollment->status === 'approved' ? 'primary' : 'warning') }}">
                                                {{ ucfirst($enrollment->status) }}
                                            </span>
                                        </td>
                                        <td>{{ $enrollment->assigned_at ? $enrollment->assigned_at->format('M d, Y') : 'N/A' }}</td>
                                        <td>{{ $enrollment->completed_at ? $enrollment->completed_at->format('M d, Y') : 'N/A' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif

                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0">Certificates</h6>
                        @if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead() || (auth()->user()->isHrCoordinator() && auth()->user()->coordinatedDepartments()->where('departments.id', $user->department_id)->exists()))
                            <div class="d-flex gap-2">
                                <a href="{{ route('users.certificates', $user) }}" class="btn btn-info btn-sm">
                                    <i class="fas fa-certificate"></i> View Certificates
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#addCertificateModal">
                                    <i class="fas fa-plus"></i> Add Certificate
                                </button>
                            </div>
                        @endif
                    </div>
                    @if($user->certificates && count($user->certificates) > 0)
                    <div class="row">
                        @foreach($user->certificates as $index => $certificate)
                            <div class="col-md-4 mb-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-certificate fa-3x text-warning mb-2"></i>
                                        <h6 class="card-title">{{ $certificate['title'] ?? 'Certificate ' . ($index + 1) }}</h6>
                                        @if(isset($certificate['issued_date']))
                                            <small class="text-muted">Issued: {{ \Carbon\Carbon::parse($certificate['issued_date'])->format('M d, Y') }}</small>
                                        @endif
                                        @if(isset($certificate['file_path']))
                                            <div class="mt-2">
                                                <a href="{{ asset('storage/' . $certificate['file_path']) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-download"></i> View Certificate
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Profile Picture Upload Modal -->
@if(auth()->user()->isHrAdmin() || (auth()->user()->isHrCoordinator() && auth()->user()->coordinatedDepartments()->where('departments.id', $user->department_id)->exists()))
<div class="modal fade" id="profilePictureModal" tabindex="-1" aria-labelledby="profilePictureModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="profilePictureModalLabel">Upload Profile Picture</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('users.update-profile-picture', $user) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="profile_picture" class="form-label">Select Image</label>
                        <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*" required>
                        <div class="form-text">Supported formats: JPG, PNG, GIF. Max size: 2MB</div>
                    </div>
                    @if($user->profile_picture)
                        <div class="mb-3">
                            <label class="form-label">Current Picture</label>
                            <div>
                                <img src="{{ asset('storage/' . $user->profile_picture) }}" alt="Current Profile Picture" class="img-thumbnail" style="max-width: 150px;">
                            </div>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Upload Picture</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Certificate Modal -->
<div class="modal fade" id="addCertificateModal" tabindex="-1" aria-labelledby="addCertificateModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addCertificateModalLabel">Add Certificate</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('users.add-certificate', $user) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="certificate_title" class="form-label">Certificate Title</label>
                        <input type="text" class="form-control" id="certificate_title" name="certificate_title" required>
                    </div>
                    <div class="mb-3">
                        <label for="certificate_file" class="form-label">Certificate File</label>
                        <input type="file" class="form-control" id="certificate_file" name="certificate_file" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text">Supported formats: PDF, JPG, PNG. Max size: 5MB</div>
                    </div>
                    <div class="mb-3">
                        <label for="issued_date" class="form-label">Issued Date</label>
                        <input type="date" class="form-control" id="issued_date" name="issued_date">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Certificate</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@endsection
