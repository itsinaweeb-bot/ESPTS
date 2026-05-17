@extends('layouts.app')

@section('content')
<div class="container">
	<div class="row justify-content-center">
		<div class="col-md-10">
			<div class="card shadow-sm">
				<div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
					<h5 class="mb-0">Import Exam (CSV/XLSX)</h5>
					<a href="{{ route('trainings.show', $training) }}" class="btn btn-light btn-sm">Back</a>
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

					<div class="alert alert-secondary d-flex justify-content-between align-items-center">
						<div>
							Use the template to ensure correct headers and sample values.<br>
							<strong>Note:</strong> Images per question are <u>not supported via import</u>. You can add images after import using the Exam editor/preview.
						</div>
						<div class="d-flex gap-2">
							<a href="{{ route('exams.import.template') }}" class="btn btn-outline-primary btn-sm">
								<i class="fas fa-download"></i> CSV Template
							</a>
							<a href="{{ route('exams.import.template.xlsx') }}" class="btn btn-outline-primary btn-sm">
								<i class="fas fa-download"></i> XLSX Template
							</a>
						</div>
					</div>

					<form action="{{ route('exams.import.store', $training) }}" method="POST" enctype="multipart/form-data">
						@csrf

						<div class="row g-3">
							<div class="col-md-6">
								<label for="title" class="form-label">Exam Title</label>
								<input type="text" id="title" name="title" class="form-control" value="{{ old('title') }}" required>
							</div>
							<div class="col-md-6">
								<label for="passing_score" class="form-label">Passing Score (%)</label>
								<input type="number" id="passing_score" name="passing_score" class="form-control" min="0" max="100" value="{{ old('passing_score', 70) }}" required>
							</div>
							<div class="col-12">
								<label for="description" class="form-label">Description</label>
								<textarea id="description" name="description" class="form-control" rows="3" required>{{ old('description') }}</textarea>
							</div>
							<div class="col-md-4">
								<label for="time_limit_minutes" class="form-label">Time Limit (minutes)</label>
								<input type="number" id="time_limit_minutes" name="time_limit_minutes" class="form-control" min="1" max="1440" value="{{ old('time_limit_minutes') }}">
							</div>
							<div class="col-md-4">
								<label for="max_attempts" class="form-label">Max Attempts</label>
								<input type="number" id="max_attempts" name="max_attempts" class="form-control" min="1" max="50" value="{{ old('max_attempts') }}">
							</div>
							<div class="col-md-4 d-flex align-items-end">
								<div class="form-check">
									<input class="form-check-input" type="checkbox" value="1" id="shuffle_options" name="shuffle_options" {{ old('shuffle_options') ? 'checked' : '' }}>
									<label class="form-check-label" for="shuffle_options">Shuffle Options</label>
								</div>
							</div>
							<div class="col-md-6">
								<div class="form-check">
									<input class="form-check-input" type="checkbox" value="1" id="randomize_questions" name="randomize_questions" {{ old('randomize_questions') ? 'checked' : '' }}>
									<label class="form-check-label" for="randomize_questions">Randomize Questions</label>
								</div>
							</div>
							<div class="col-md-6">
								<label for="num_random_questions" class="form-label">Number of Random Questions</label>
								<input type="number" id="num_random_questions" name="num_random_questions" class="form-control" min="1" value="{{ old('num_random_questions') }}">
							</div>

							<div class="col-12">
								<label for="file" class="form-label">File (CSV or XLSX)</label>
								<input type="file" id="file" name="file" class="form-control" accept=".csv, .xlsx, .xls" required>
								<small class="text-muted">Columns required: question_text, question_type, choice_a, choice_b, choice_c, choice_d, correct_answer, points</small>
							</div>
						</div>

						<div class="d-flex justify-content-between mt-4">
							<a href="{{ route('trainings.show', $training) }}" class="btn btn-secondary">Cancel</a>
							<div class="d-flex gap-2">
								<button formaction="{{ route('exams.import.preview', $training) }}" formmethod="POST" class="btn btn-outline-primary">Preview</button>
								<button type="submit" class="btn btn-primary">Import</button>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
@endsection 