@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Preview Imported Exam</h5>
                    <a href="{{ route('exams.import.form', $training) }}" class="btn btn-light btn-sm">Back</a>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('exams.import.confirm', $training) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="tmp_path" value="{{ $tmpPath }}">

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Title</label>
                                <input type="text" name="title" class="form-control" value="{{ $meta['title'] }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Passing Score (%)</label>
                                <input type="number" name="passing_score" class="form-control" min="0" max="100" value="{{ $meta['passing_score'] }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="2" required>{{ $meta['description'] }}</textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Time Limit (minutes)</label>
                                <input type="number" name="time_limit_minutes" class="form-control" min="1" max="1440" value="{{ $meta['time_limit_minutes'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Max Attempts</label>
                                <input type="number" name="max_attempts" class="form-control" min="1" max="50" value="{{ $meta['max_attempts'] ?? '' }}">
                            </div>
                            <div class="col-md-4 d-flex align-items-end gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="randomize_questions" value="1" {{ !empty($meta['randomize_questions']) ? 'checked' : '' }}>
                                    <label class="form-check-label">Randomize Questions</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="shuffle_options" value="1" {{ !empty($meta['shuffle_options']) ? 'checked' : '' }}>
                                    <label class="form-check-label">Shuffle Options</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label"># Random Questions</label>
                                <input type="number" name="num_random_questions" class="form-control" min="1" value="{{ $meta['num_random_questions'] ?? '' }}">
                            </div>
                        </div>

                        <hr>

                        <h6 class="mb-3">Questions (add images if needed)</h6>
                        @foreach($questions as $i => $q)
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div class="fw-semibold">Q{{ $i + 1 }}. {{ $q['question'] }}</div>
                                        <span class="badge bg-secondary">{{ $q['points'] ?? 1 }} pt</span>
                                    </div>
                                    <ul class="mt-2 mb-2">
                                        <li>A) {{ $q['options'][0] ?? '' }}</li>
                                        <li>B) {{ $q['options'][1] ?? '' }}</li>
                                        <li>C) {{ $q['options'][2] ?? '' }}</li>
                                        <li>D) {{ $q['options'][3] ?? '' }}</li>
                                    </ul>
                                    <div class="mb-2">
                                        <label class="form-label">Question Image (optional)</label>
                                        <input type="file" name="images[{{ $i }}]" class="form-control" accept="image/*">
                                        <small class="text-muted">Max 5MB. JPG, PNG, GIF, WEBP.</small>
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('exams.import.form', $training) }}" class="btn btn-secondary">Back</a>
                            <button type="submit" class="btn btn-primary">Confirm & Save Exam</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection




