@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">{{ $module->title }} - Quiz</h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('trainings.modules.quiz.submit', [$training, $module]) }}" method="POST">
                        @csrf

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @foreach($module->quizQuestions as $index => $question)
                            <div class="mb-4">
                                <h5 class="mb-3">
                                    <span class="badge bg-primary me-2">Question {{ $index + 1 }}</span>
                                    {{ $question->question }}
                                </h5>
                                <div class="options">
                                    @foreach($question->options as $key => $option)
                                        @php
                                            $option_label = ['A', 'B', 'C', 'D'][$loop->index];
                                        @endphp
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" 
                                                   name="answers[{{ $question->id }}]" 
                                                   id="q{{ $question->id }}_option{{ $loop->index }}" 
                                                   value="{{ $option_label }}" required>
                                            <label class="form-check-label" for="q{{ $question->id }}_option{{ $loop->index }}">
                                                {{ $option_label }}. {{ $option }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <a href="{{ route('trainings.module', [$training, $module]) }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Module
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Submit Quiz
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 