@extends('layouts.app')

@section('content')
<div class="container">
	<div class="row justify-content-center">
		<div class="col-md-8">
			<div class="card">
				<div class="card-header d-flex justify-content-between align-items-center">
					<h5 class="mb-0">Import Quiz for: {{ $module->title }}</h5>
					<a href="{{ route('trainings.modules.view', [$training, $module]) }}" class="btn btn-sm btn-secondary">Back</a>
				</div>
				<div class="card-body">
					@if(session('error'))
						<div class="alert alert-danger">{{ session('error') }}</div>
					@endif
					@if(session('success'))
						<div class="alert alert-success">{{ session('success') }}</div>
					@endif

					<p>Upload a CSV with header: <code>question,option_A,option_B,option_C,option_D,correct_answer</code></p>
					<p>
						<a href="{{ route('trainings.modules.quiz.import.template', [$training, $module->id]) }}" class="btn btn-outline-primary btn-sm">Download CSV Template</a>
					</p>

					<form method="POST" action="{{ route('trainings.modules.quiz.import.store', [$training, $module->id]) }}" enctype="multipart/form-data">
						@csrf
						<div class="mb-3">
							<label for="csv" class="form-label">CSV File</label>
							<input type="file" class="form-control @error('csv') is-invalid @enderror" id="csv" name="csv" accept=".csv,text/csv" required>
							@error('csv')
								<div class="invalid-feedback">{{ $message }}</div>
							@enderror
						</div>
						<button type="submit" class="btn btn-primary">Import</button>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
@endsection 