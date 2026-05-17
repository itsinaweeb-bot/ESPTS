@extends('layouts.app')

@section('content')
<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<div class="mb-4">
				<nav class="breadcrumb-nav mb-2" aria-label="breadcrumb">
					<ol class="breadcrumb mb-0">
						<li class="breadcrumb-item"><a href="{{ route('trainings.index') }}">Trainings</a></li>
						<li class="breadcrumb-item"><a href="{{ route('trainings.show', $training) }}">{{ $training->title }}</a></li>
						<li class="breadcrumb-item active" aria-current="page">Edit</li>
					</ol>
				</nav>
			</div>

			<div class="card" style="border: 1px solid #000; border-radius: 12px;">
				<div class="card-header bg-white d-flex justify-content-between align-items-center">
					<h5 class="mb-0 fw-semibold">Edit Training</h5>
					<a href="{{ route('trainings.show', $training) }}" class="btn btn-outline-secondary btn-sm">
						<i class="fas fa-arrow-left me-1"></i>Back to Training
					</a>
				</div>

				<div class="card-body">
					@if ($errors->any())
						<div class="alert alert-danger">
							<ul class="mb-0">
								@foreach ($errors->all() as $error)
									<li>{{ $error }}</li>
								@endforeach
							</ul>
						</div>
					@endif

					<form method="POST" action="{{ route('trainings.update', $training) }}" enctype="multipart/form-data">
						@csrf
						@method('PUT')

						<h6 class="text-muted mb-3"><i class="fas fa-info-circle me-2"></i>Basic Information</h6>

						<div class="mb-3">
							<label for="title" class="form-label">Training Title</label>
							<input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $training->title) }}" required>
							@error('title')
								<div class="invalid-feedback">{{ $message }}</div>
							@enderror
						</div>

						<div class="mb-3">
							<label for="description" class="form-label">Description</label>
							<textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="4" required>{{ old('description', $training->description) }}</textarea>
							@error('description')
								<div class="invalid-feedback">{{ $message }}</div>
							@enderror
						</div>

						<div class="row mb-3">
							<div class="col-md-6">
								<label for="department_id" class="form-label">Department</label>
								<select class="form-select @error('department_id') is-invalid @enderror" id="department_id" name="department_id" required>
									@foreach(\App\Models\Department::where('status', 'approved')->get() as $department)
										<option value="{{ $department->id }}" {{ old('department_id', $training->department_id) == $department->id ? 'selected' : '' }}>
											{{ $department->name }}
										</option>
									@endforeach
								</select>
								@error('department_id')
									<div class="invalid-feedback">{{ $message }}</div>
								@enderror
							</div>
							<div class="col-md-6">
								<label for="grace_period_days" class="form-label">Grace Period (days)</label>
								<input type="number" min="0" max="60" class="form-control @error('grace_period_days') is-invalid @enderror" id="grace_period_days" name="grace_period_days" value="{{ old('grace_period_days', $training->grace_period_days) }}">
								@error('grace_period_days')
									<div class="invalid-feedback">{{ $message }}</div>
								@enderror
							</div>
						</div>

						<div class="row mb-3">
							<div class="col-md-6">
								<label for="start_date" class="form-label">Start Date</label>
								<input type="date" class="form-control @error('start_date') is-invalid @enderror" id="start_date" name="start_date" value="{{ old('start_date', optional($training->start_date)->format('Y-m-d')) }}">
								@error('start_date')
									<div class="invalid-feedback">{{ $message }}</div>
								@enderror
							</div>
							<div class="col-md-6">
								<label for="end_date" class="form-label">End Date</label>
								<input type="date" class="form-control @error('end_date') is-invalid @enderror" id="end_date" name="end_date" value="{{ old('end_date', optional($training->end_date)->format('Y-m-d')) }}">
								@error('end_date')
									<div class="invalid-feedback">{{ $message }}</div>
								@enderror
							</div>
						</div>


						<div class="d-flex justify-content-between pt-3 border-top mt-4">
							<a href="{{ route('trainings.show', $training) }}" class="btn btn-outline-secondary">Cancel</a>
							<button type="submit" class="btn btn-primary">
								<i class="fas fa-save me-1"></i>Save Changes
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
@endsection 