@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card" style="border: 1px solid #000 !important;">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-semibold">Edit Exam</h5>
                    <a href="{{ route('exams.show', $exam) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Back to Preview
                    </a>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('exams.update', $exam) }}" enctype="multipart/form-data" id="examEditForm">
                        @csrf
                        @method('PUT')

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Title</label>
                                <input type="text" name="title" class="form-control" value="{{ old('title', $exam->title) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Passing Score (%)</label>
                                <input type="number" name="passing_score" class="form-control" min="0" max="100" value="{{ old('passing_score', $exam->passing_score) }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="2" required>{{ old('description', $exam->description) }}</textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Time Limit (minutes)</label>
                                <input type="number" name="time_limit_minutes" class="form-control" min="1" max="1440" value="{{ old('time_limit_minutes', $exam->time_limit_minutes) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Max Attempts</label>
                                <input type="number" name="max_attempts" class="form-control" min="1" max="50" value="{{ old('max_attempts', $exam->max_attempts) }}">
                            </div>
                            <div class="col-md-4 d-flex align-items-end gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="randomize_questions" value="1" {{ old('randomize_questions', $exam->randomize_questions) ? 'checked' : '' }}>
                                    <label class="form-check-label">Randomize Questions</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="shuffle_options" value="1" {{ old('shuffle_options', $exam->shuffle_options) ? 'checked' : '' }}>
                                    <label class="form-check-label">Shuffle Options</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label"># Random Questions</label>
                                <input type="number" name="num_random_questions" class="form-control" min="1" value="{{ old('num_random_questions', $exam->num_random_questions) }}">
                            </div>
                        </div>

                        <input type="hidden" name="deleted_question_ids" id="deleted_question_ids" />

                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-semibold">Questions</h6>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addNewQuestion()">
                                <i class="fas fa-plus me-1"></i>Add Question
                            </button>
                        </div>
                        <div id="questions">
                            @foreach($exam->questions as $idx => $q)
                                <div class="card mb-3 question-card" data-id="{{ $q->id }}">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <div class="fw-semibold">Question {{ $loop->iteration }}</div>
                                            <button type="button" class="btn btn-danger btn-sm" onclick="removeQuestion(this, {{ $q->id }})">Remove</button>
                                        </div>
                                        <input type="hidden" name="questions[{{ $idx }}][id]" value="{{ $q->id }}" />
                                        <div class="mb-2">
                                            <label class="form-label">Question Text</label>
                                            <textarea name="questions[{{ $idx }}][question]" class="form-control" required>{{ $q->question }}</textarea>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label">Question Image (optional)</label>
                                            <input type="file" name="questions[{{ $idx }}][image]" class="form-control" accept="image/*">
                                            @if($q->image_path)
                                                <div class="mt-2">
                                                    <img src="{{ Storage::url($q->image_path) }}" class="img-thumbnail" style="max-height: 140px;" />
                                                </div>
                                            @endif
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <label class="form-label">Option A</label>
                                                <input type="text" class="form-control" name="questions[{{ $idx }}][options][]" value="{{ $q->options[0] ?? '' }}" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Option B</label>
                                                <input type="text" class="form-control" name="questions[{{ $idx }}][options][]" value="{{ $q->options[1] ?? '' }}" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Option C</label>
                                                <input type="text" class="form-control" name="questions[{{ $idx }}][options][]" value="{{ $q->options[2] ?? '' }}" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Option D</label>
                                                <input type="text" class="form-control" name="questions[{{ $idx }}][options][]" value="{{ $q->options[3] ?? '' }}" required>
                                            </div>
                                        </div>
                                        <div class="row g-3 mt-1">
                                            <div class="col-md-6">
                                                <label class="form-label">Correct Answer</label>
                                                <select class="form-select" name="questions[{{ $idx }}][correct_answer]" required>
                                                    <option value="A" {{ $q->correct_answer==='A' ? 'selected' : '' }}>A</option>
                                                    <option value="B" {{ $q->correct_answer==='B' ? 'selected' : '' }}>B</option>
                                                    <option value="C" {{ $q->correct_answer==='C' ? 'selected' : '' }}>C</option>
                                                    <option value="D" {{ $q->correct_answer==='D' ? 'selected' : '' }}>D</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Points</label>
                                                <input type="number" class="form-control" name="questions[{{ $idx }}][points]" min="1" max="100" value="{{ $q->points ?? 1 }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="d-flex justify-content-between pt-3 border-top mt-4">
                            <a href="{{ route('exams.show', $exam) }}" class="btn btn-outline-secondary">Cancel</a>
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

@push('scripts')
<script>
function removeQuestion(button, id) {
    const card = button.closest('.question-card');
    card.remove();
    if (id) {
        const hidden = document.getElementById('deleted_question_ids');
        const current = hidden.value ? hidden.value.split(',') : [];
        current.push(String(id));
        hidden.value = current.join(',');
    }
}

let newIndex = {{ count($exam->questions) }};
function addNewQuestion() {
    const container = document.getElementById('questions');
    const wrapper = document.createElement('div');
    wrapper.className = 'card mb-3 question-card';
    wrapper.innerHTML = `
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <div class="fw-semibold">New Question</div>
                <button type="button" class="btn btn-danger btn-sm" onclick="removeQuestion(this)">Remove</button>
            </div>
            <div class="mb-2">
                <label class="form-label">Question Text</label>
                <textarea name="questions[${newIndex}][question]" class="form-control" required></textarea>
            </div>
            <div class="mb-2">
                <label class="form-label">Question Image (optional)</label>
                <input type="file" name="questions[${newIndex}][image]" class="form-control" accept="image/*">
            </div>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Option A</label>
                    <input type="text" class="form-control" name="questions[${newIndex}][options][]" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Option B</label>
                    <input type="text" class="form-control" name="questions[${newIndex}][options][]" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Option C</label>
                    <input type="text" class="form-control" name="questions[${newIndex}][options][]" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Option D</label>
                    <input type="text" class="form-control" name="questions[${newIndex}][options][]" required>
                </div>
            </div>
            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <label class="form-label">Correct Answer</label>
                    <select class="form-select" name="questions[${newIndex}][correct_answer]" required>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Points</label>
                    <input type="number" class="form-control" name="questions[${newIndex}][points]" min="1" max="100" value="1">
                </div>
            </div>
        </div>
    `;
    container.appendChild(wrapper);
    newIndex++;
}
</script>
@endpush
@endsection




