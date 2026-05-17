@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h1 class="h3 mb-0">Exam Results</h1>
            </div>
            <div class="card-body">
                @php
                    // Calculate total points from the questions that were actually shown
                    $totalPoints = $questions->sum('points');
                    $percentage = $totalPoints > 0 ? ($attempt->score / $totalPoints) * 100 : 0;
                @endphp
                
                <div class="alert alert-{{ $attempt->is_passed ? 'success' : 'danger' }}">
                    <h4 class="alert-heading">
                        {{ $attempt->is_passed ? 'Congratulations!' : 'Not Passed' }}
                    </h4>
                    <p class="mb-0">
                        You scored {{ $attempt->score }} out of {{ $totalPoints }} 
                        ({{ number_format($percentage, 1) }}%).
                        The passing score is {{ $attempt->exam->passing_score }}%.
                    </p>
                </div>

                <h4 class="mb-3">Question Review</h4>
                @foreach($questions as $index => $question)
                    <div class="card mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Question {{ $index + 1 }}</h5>
                            <p class="card-text">{{ $question->question }}</p>
                            @php 
                                $userAnswer = $attempt->answers[$question->id] ?? null;
                                // Do not show the correct answer; only indicate correctness
                                $correctMap = is_array($attempt->answers['_correct'] ?? null) ? $attempt->answers['_correct'] : [];
                                $expectedLetter = strtoupper((string) ($correctMap[$question->id] ?? $question->correct_answer ?? 'A'));
                                $isCorrect = strtoupper((string)$userAnswer) === $expectedLetter;
                            @endphp
                            
                            <div class="options">
                                @foreach(['A','B','C','D'] as $option)
                                    @php 
                                        $idx = array_search($option, ['A','B','C','D']);
                                        $optVal = is_array($question->options) ? ($question->options[$option] ?? ($question->options[$idx] ?? '')) : '';
                                        $isUserAnswer = $userAnswer === $option;
                                    @endphp
                                    @if($optVal !== '')
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" disabled
                                                   {{ $isUserAnswer ? 'checked' : '' }}>
                                            <label class="form-check-label {{ $isUserAnswer ? 'fw-semibold' : '' }}">
                                                <span class="badge me-2 bg-secondary">{{ $option }}</span>
                                                {{ $optVal }}
                                            </label>
                                        </div>
                                    @endif
                                @endforeach
                            </div>

                            <div class="mt-3">
                                <span class="badge bg-info">{{ $question->points ?? 1 }} point{{ ($question->points ?? 1) > 1 ? 's' : '' }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach

                <div class="d-flex justify-content-between">
                    <a href="{{ route('trainings.show', $attempt->exam->training) }}" class="btn btn-secondary">
                        Back to Training
                    </a>
                    @if(!$attempt->is_passed)
                        <a href="{{ route('exams.take', $attempt->exam) }}" class="btn btn-primary">
                            Retake Exam
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
.form-check-input[data-correct="true"] {
    background-color: #198754;
    border-color: #198754;
}
/* Neutralize blue highlight for selected radios in results */
.options .form-check-input:checked {
    background-color: #6c757d; /* gray */
    border-color: #6c757d;
    box-shadow: none;
}
.options .form-check-input:focus {
    box-shadow: none;
}
</style>
@endpush
@endsection 