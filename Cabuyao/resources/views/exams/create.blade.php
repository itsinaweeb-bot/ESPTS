@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card" style="border: 1px solid #000; border-radius: 12px;">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-semibold">Create Exam for {{ $training->title }}</h5>
                    <a href="{{ route('trainings.show', $training) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Back to Training
                    </a>
                </div>
                <div class="card-body">
                <form method="POST" action="{{ route('exams.store', $training) }}" id="examForm" enctype="multipart/form-data">
                    @csrf
                    <h6 class="text-muted mb-2"><i class="fas fa-file-alt me-2"></i>Details</h6>
                    <div class="mb-3">
                        <label for="title" class="form-label">Exam Title</label>
                        <input type="text" class="form-control @error('title') is-invalid @enderror" 
                               id="title" name="title" value="{{ old('title') }}" required>
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" 
                                  id="description" name="description" rows="3" required>{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="module_id" class="form-label">Link to Module</label>
                        <select class="form-select @error('module_id') is-invalid @enderror" 
                                id="module_id" name="module_id" required>
                            <option value="">Select a module to link this exam to</option>
                            @foreach($training->modules as $module)
                                <option value="{{ $module->id }}" {{ old('module_id') == $module->id ? 'selected' : '' }}>
                                    {{ $module->title }}
                                </option>
                            @endforeach
                        </select>
                        @error('module_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="passing_score" class="form-label">Passing Score (%)</label>
                            <input type="number" class="form-control @error('passing_score') is-invalid @enderror" 
                                   id="passing_score" name="passing_score" value="{{ old('passing_score', 70) }}" 
                                   min="0" max="100" required>
                            @error('passing_score')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="time_limit_minutes" class="form-label">Time Limit (minutes)</label>
                            <input type="number" class="form-control @error('time_limit_minutes') is-invalid @enderror" 
                                   id="time_limit_minutes" name="time_limit_minutes" value="{{ old('time_limit_minutes') }}" 
                                   min="1" max="1440" placeholder="Optional">
                            @error('time_limit_minutes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="max_attempts" class="form-label">Max Attempts</label>
                            <input type="number" class="form-control @error('max_attempts') is-invalid @enderror" 
                                   id="max_attempts" name="max_attempts" value="{{ old('max_attempts') }}" 
                                   min="1" max="50" placeholder="Optional">
                            @error('max_attempts')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" value="1" id="randomize_questions" name="randomize_questions" {{ old('randomize_questions') ? 'checked' : '' }}>
                                <label class="form-check-label" for="randomize_questions">Randomize Questions</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="num_random_questions" class="form-label"># Random Questions</label>
                            <input type="number" class="form-control @error('num_random_questions') is-invalid @enderror" 
                                   id="num_random_questions" name="num_random_questions" value="{{ old('num_random_questions') }}" 
                                   min="1" placeholder="Optional">
                            @error('num_random_questions')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" value="1" id="shuffle_options" name="shuffle_options" {{ old('shuffle_options') ? 'checked' : '' }}>
                                <label class="form-check-label" for="shuffle_options">Shuffle Options</label>
                            </div>
                        </div>
                    </div>

                    <div id="questions-container" class="mt-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-semibold">Questions</h6>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="add-question">
                                <i class="fas fa-plus me-1"></i>Add Question
                            </button>
                        </div>
                        
                        <!-- Import Questions Option -->
                        <div class="mb-3">
                            <div class="d-flex gap-2 align-items-center">
                                <button type="button" class="btn btn-outline-primary btn-sm" id="import-questions-btn">
                                    <i class="fas fa-file-import me-1"></i>Import Questions from CSV
                                </button>
                                <a href="#" class="btn btn-outline-secondary btn-sm" id="download-exam-template-btn">
                                    <i class="fas fa-download me-1"></i>Download Template
                                </a>
                            </div>
                            <input type="file" class="form-control mt-2" id="questions-import-file" accept=".csv" style="display: none;">
                        </div>
                        
                        <div id="questions">
                            <!-- Questions will be added here dynamically -->
                        </div>
                    </div>

                    <div class="d-flex justify-content-between pt-3 border-top mt-4">
                        <a href="{{ route('trainings.show', $training) }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Create Exam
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
let questionCount = 0;

// Show/hide random questions field based on checkbox
document.addEventListener('DOMContentLoaded', function() {
    const randomizeCheckbox = document.getElementById('randomize_questions');
    const numRandomField = document.getElementById('num_random_questions');
    const importQuestionsBtn = document.getElementById('import-questions-btn');
    const downloadTemplateBtn = document.getElementById('download-exam-template-btn');
    const questionsImportFile = document.getElementById('questions-import-file');
    
    function toggleRandomQuestions() {
        if (randomizeCheckbox.checked) {
            numRandomField.parentElement.style.display = 'block';
        } else {
            numRandomField.parentElement.style.display = 'none';
            numRandomField.value = '';
        }
    }
    
    randomizeCheckbox.addEventListener('change', toggleRandomQuestions);
    toggleRandomQuestions(); // Initial call

    // Import questions functionality
    importQuestionsBtn.addEventListener('click', function() {
        questionsImportFile.click();
    });

    downloadTemplateBtn.addEventListener('click', function(e) {
        e.preventDefault();
        // Create and download CSV template for exam questions
        const csvContent = "question,option_A,option_B,option_C,option_D,correct_answer,points\n" +
                          "What is 2+2?,4,3,2,1,A,1\n" +
                          "What is the capital of Philippines?,Manila,Cebu,Davao,Quezon City,A,1\n" +
                          "Which programming language is used for web development?,JavaScript,Python,Java,C++,A,2\n";
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'exam_questions_template.csv';
        a.click();
        window.URL.revokeObjectURL(url);
    });

    questionsImportFile.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                try {
                    const csv = e.target.result;
                    const lines = csv.split('\n');
                    const questions = [];
                    
                    // Skip header row
                    for (let i = 1; i < lines.length; i++) {
                        const line = lines[i].trim();
                        if (line) {
                            const columns = line.split(',');
                            if (columns.length >= 6) {
                                questions.push({
                                    question: columns[0],
                                    options: {
                                        A: columns[1],
                                        B: columns[2],
                                        C: columns[3],
                                        D: columns[4]
                                    },
                                    correct_answer: columns[5].toUpperCase(),
                                    points: columns[6] || 1
                                });
                            }
                        }
                    }
                    
                    if (questions.length > 0) {
                        // Clear existing questions
                        document.getElementById('questions').innerHTML = '';
                        questionCount = 0;
                        
                        // Add imported questions
                        questions.forEach(q => {
                            addQuestionFromData(q);
                        });
                        
                        alert(`Successfully imported ${questions.length} questions!`);
                    } else {
                        alert('No valid questions found in the CSV file.');
                    }
                } catch (error) {
                    alert('Error reading CSV file: ' + error.message);
                }
            };
            reader.readAsText(file);
        }
    });
});

function addQuestionFromData(questionData = null) {
    const questionsDiv = document.getElementById('questions');
    const questionDiv = document.createElement('div');
    questionDiv.className = 'border rounded p-3 mb-3 question-card';
    questionDiv.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">Question ${questionCount + 1}</h6>
                <button type="button" class="btn btn-danger btn-sm remove-question">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="mb-3">
                <label class="form-label">Question Text</label>
                <textarea class="form-control" name="questions[${questionCount}][question]" required>${questionData ? questionData.question : ''}</textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Question Image (optional)</label>
                <input type="file" class="form-control" name="questions[${questionCount}][image]" accept="image/*">
                <small class="text-muted">Max 5MB. Supported: JPG, PNG, GIF, WEBP.</small>
                <div class="mt-2">
                    <img src="#" alt="Preview" class="img-thumbnail d-none" style="max-height: 160px;" />
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Option A</label>
                    <input type="text" class="form-control" name="questions[${questionCount}][options][]" value="${questionData ? (questionData.options.A || '') : ''}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Option B</label>
                    <input type="text" class="form-control" name="questions[${questionCount}][options][]" value="${questionData ? (questionData.options.B || '') : ''}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Option C</label>
                    <input type="text" class="form-control" name="questions[${questionCount}][options][]" value="${questionData ? (questionData.options.C || '') : ''}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Option D</label>
                    <input type="text" class="form-control" name="questions[${questionCount}][options][]" value="${questionData ? (questionData.options.D || '') : ''}" required>
                </div>
            </div>
            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <label class="form-label">Correct Answer</label>
                    <select class="form-select" name="questions[${questionCount}][correct_answer]" required>
                        <option value="">Select correct answer</option>
                        <option value="A" ${questionData && questionData.correct_answer === 'A' ? 'selected' : ''}>A</option>
                        <option value="B" ${questionData && questionData.correct_answer === 'B' ? 'selected' : ''}>B</option>
                        <option value="C" ${questionData && questionData.correct_answer === 'C' ? 'selected' : ''}>C</option>
                        <option value="D" ${questionData && questionData.correct_answer === 'D' ? 'selected' : ''}>D</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Points</label>
                    <input type="number" class="form-control" name="questions[${questionCount}][points]" min="1" max="100" value="${questionData ? (questionData.points || 1) : 1}">
                </div>
            </div>
    `;

    questionsDiv.appendChild(questionDiv);
    questionCount++;

    // Add event listener for remove button
    questionDiv.querySelector('.remove-question').addEventListener('click', function() {
        questionDiv.remove();
        updateQuestionNumbers();
    });
}

function addQuestion() {
    addQuestionFromData();
}

function updateQuestionNumbers() {
    const questions = document.querySelectorAll('.question-card');
    questions.forEach((question, index) => {
        question.querySelector('.card-title').textContent = `Question ${index + 1}`;
        const inputs = question.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            const name = input.getAttribute('name');
            if (name) {
                input.setAttribute('name', name.replace(/questions\[\d+\]/, `questions[${index}]`));
            }
        });
    });
    questionCount = questions.length;
}

document.getElementById('add-question').addEventListener('click', addQuestion);

// Add first question by default
addQuestion();

// Preview handler for question images
document.addEventListener('change', function(e) {
    if (e.target && e.target.matches('input[type="file"][name^="questions"][name$="[image]"]')) {
        const input = e.target;
        const img = input.closest('.mb-3').querySelector('img');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(ev) {
                img.src = ev.target.result;
                img.classList.remove('d-none');
            };
            reader.readAsDataURL(input.files[0]);
        } else {
            img.src = '#';
            img.classList.add('d-none');
        }
    }
});
</script>
@endpush
@endsection 