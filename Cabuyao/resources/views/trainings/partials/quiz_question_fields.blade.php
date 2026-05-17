<div class="card mb-3 question-card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="card-title mb-0">Question {{ isset($index) ? $index + 1 : '' }}</h6>
            <button type="button" class="btn btn-danger btn-sm remove-question-btn">Remove</button>
        </div>
        <div class="mb-3">
            <label for="quiz_questions_{{ $index }}_question" class="form-label">Question</label>
            <input type="text" class="form-control" id="quiz_questions_{{ $index }}_question" name="quiz_questions[{{ $index }}][question]" value="{{ $question['question'] ?? '' }}" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Options</label>
            @php
                $options = ['A', 'B', 'C', 'D'];
            @endphp
            @foreach($options as $optionKey)
                <div class="input-group mb-2">
                    <span class="input-group-text">{{ $optionKey }}</span>
                    <input type="text" class="form-control" name="quiz_questions[{{ $index }}][options][{{ $optionKey }}]" value="{{ $question['options'][$optionKey] ?? '' }}" required>
                </div>
            @endforeach
        </div>
        <div class="mb-3">
            <label for="quiz_questions_{{ $index }}_correct_answer" class="form-label">Correct Answer</label>
            <select class="form-select" id="quiz_questions_{{ $index }}_correct_answer" name="quiz_questions[{{ $index }}][correct_answer]" required>
                <option value="">Select Correct Answer</option>
                <option value="A" {{ (isset($question['correct_answer']) && $question['correct_answer'] === 'A') ? 'selected' : '' }}>A</option>
                <option value="B" {{ (isset($question['correct_answer']) && $question['correct_answer'] === 'B') ? 'selected' : '' }}>B</option>
                <option value="C" {{ (isset($question['correct_answer']) && $question['correct_answer'] === 'C') ? 'selected' : '' }}>C</option>
                <option value="D" {{ (isset($question['correct_answer']) && $question['correct_answer'] === 'D') ? 'selected' : '' }}>D</option>
            </select>
        </div>
    </div>
</div> 