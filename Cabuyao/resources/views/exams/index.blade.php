@extends('layouts.app')

@section('content')
<div class="container">
	<div class="row justify-content-center">
		<div class="col-md-10">
			<div class="card shadow-sm">
				<div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
					<h5 class="mb-0">Exams</h5>
					<form method="GET" class="d-flex gap-2">
						<input type="text" class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Search exams or trainings">
						<button class="btn btn-light btn-sm" type="submit">Search</button>
					</form>
				</div>
				<div class="card-body p-0">
					<table class="table mb-0">
						<thead>
							<tr>
								<th>Exam</th>
								<th>Training</th>
								<th class="text-end">Actions</th>
							</tr>
						</thead>
						<tbody>
							@forelse($exams as $exam)
								<tr>
									<td>{{ $exam->title }}</td>
									<td>
										<a href="{{ route('trainings.show', $exam->training) }}">{{ $exam->training->title }}</a>
									</td>
									<td class="text-end">
										<a href="{{ route('trainings.show', $exam->training) }}" class="btn btn-outline-primary btn-sm">Open Training</a>
									</td>
								</tr>
							@empty
								<tr>
									<td colspan="3" class="text-center text-muted">No exams found.</td>
								</tr>
							@endforelse
						</tbody>
					</table>
				</div>
				@if($exams->hasPages())
					<div class="card-footer">
						{{ $exams->links() }}
					</div>
				@endif
			</div>
		</div>
	</div>
</div>
@endsection 