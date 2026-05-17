<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Training;
use App\Models\TrainingEnrollment;
use App\Models\ExamAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Support\Facades\Storage;

class ExamController extends Controller
{
    public function __construct()
    {
        // Remove middleware from constructor as it will be handled in routes
    }

    public function index(Request $request)
    {
        $query = Exam::with(['training'])->orderByDesc('created_at');
        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->where(function($w) use ($q) {
                $w->where('title', 'like', "%{$q}%")
                  ->orWhereHas('training', function($t) use ($q) {
                      $t->where('title', 'like', "%{$q}%");
                  });
            });
        }
        $exams = $query->paginate(15)->withQueryString();
        return view('exams.index', compact('exams'));
    }

    public function create(Training $training)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to create exams.');
        }
        // HR Head: restrict to trainings in their own department or trainings they are assigned to facilitate
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator()) {
            $isInSameDepartment = $training->department_id === auth()->user()->department_id;
            $isAssignedAsFacilitator = $training->enrollments()
                ->where('user_id', auth()->id())
                ->where('role', 'facilitator')
                ->exists();
            
            if (!$isInSameDepartment && !$isAssignedAsFacilitator) {
                return redirect()->route('trainings.show', $training)
                    ->with('error', 'You can only add exams for trainings in your department or trainings you are assigned to facilitate.');
            }
        }
        return view('exams.create', compact('training'));
    }

    public function store(Request $request, Training $training)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to create exams.');
        }
        // HR Head: restrict to trainings in their own department or trainings they are assigned to facilitate
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator()) {
            $isInSameDepartment = $training->department_id === auth()->user()->department_id;
            $isAssignedAsFacilitator = $training->enrollments()
                ->where('user_id', auth()->id())
                ->where('role', 'facilitator')
                ->exists();
            
            if (!$isInSameDepartment && !$isAssignedAsFacilitator) {
                return redirect()->route('trainings.show', $training)
                    ->with('error', 'You can only add exams for trainings in your department or trainings you are assigned to facilitate.');
            }
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'module_id' => 'required|exists:training_modules,id',
            'passing_score' => 'required|integer|min:0|max:100',
            'time_limit_minutes' => 'nullable|integer|min:1|max:1440',
            'max_attempts' => 'nullable|integer|min:1|max:50',
            'randomize_questions' => 'nullable|boolean',
            'num_random_questions' => 'required_if:randomize_questions,1|nullable|integer|min:1',
            'shuffle_options' => 'nullable|boolean',
            'questions' => 'required|array|min:1',
            'questions.*.question' => 'required|string',
            'questions.*.image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'questions.*.options' => 'required|array|size:4',
            'questions.*.options.*' => 'required|string',
            'questions.*.correct_answer' => 'required|string|in:A,B,C,D',
            'questions.*.points' => 'nullable|integer|min:1|max:100',
        ]);

        // If random subset is requested, ensure it doesn't exceed total
        if (($validated['randomize_questions'] ?? false) && isset($validated['num_random_questions'])) {
            if ($validated['num_random_questions'] > count($validated['questions'])) {
                return back()->withInput()->withErrors(['num_random_questions' => 'Number of random questions cannot exceed total questions.']);
            }
        }

        return DB::transaction(function () use ($validated, $training, $request) {
            $exam = $training->exam()->create([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'passing_score' => $validated['passing_score'],
                'created_by' => auth()->id(),
                'is_approved' => true,
                'time_limit_minutes' => $validated['time_limit_minutes'] ?? null,
                'max_attempts' => $validated['max_attempts'] ?? null,
                'randomize_questions' => (bool)($validated['randomize_questions'] ?? false),
                'num_random_questions' => $validated['num_random_questions'] ?? null,
                'shuffle_options' => (bool)($validated['shuffle_options'] ?? false),
            ]);

            if (auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator()) {
                $exam->update(['approved_by' => auth()->id()]);
            }

            foreach ($validated['questions'] as $index => $question) {
                $imagePath = null;
                if ($request->hasFile("questions.$index.image")) {
                    $imagePath = $request->file("questions.$index.image")->store('exam_questions', 'public');
                }

                $exam->questions()->create([
                    'question' => $question['question'],
                    'image_path' => $imagePath,
                    'options' => $question['options'],
                    'correct_answer' => $question['correct_answer'],
                    'points' => $question['points'] ?? 1,
                ]);
            }

            // Link the exam to the selected module
            $module = \App\Models\TrainingModule::find($validated['module_id']);
            if ($module) {
                $module->update([
                    'exam_id' => $exam->id,
                    'has_exam' => true
                ]);
            }

            return redirect()->route('trainings.show', $training)
                ->with('success', 'Exam created successfully and linked to module.');
        });
    }

    public function show(Exam $exam)
    {
        // For HR users, show full exam details
        if (auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator() || auth()->user()->isHrHead()) {
            $exam->load('questions');
        } else {
            // For employees, show exam preview and create an attempt to prevent going back to training
            $exam->load(['questions' => function ($query) {
                $query->select('id', 'exam_id', 'question', 'options');
            }]);
            
            // Do not auto-create attempts on preview. Attempts are created on Take.
            // Normalize options to ensure A-D keys exist to avoid undefined index in views
            $exam->questions->each(function ($q) {
                $options = is_array($q->options) ? $q->options : [];
                $letterKeys = ['A','B','C','D'];
                $normalized = [];
                foreach ($letterKeys as $i => $letter) {
                    if (array_key_exists($letter, $options)) {
                        $normalized[$letter] = (string)($options[$letter] ?? '');
                    } elseif (array_key_exists($i, $options)) {
                        $normalized[$letter] = (string)($options[$i] ?? '');
                    } else {
                        $normalized[$letter] = '';
                    }
                }
                $q->options = $normalized;
            });
        }
        
        return view('exams.show', compact('exam'));
    }

    public function edit(Exam $exam)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')->with('error', 'You are not authorized to edit exams.');
        }
        $exam->load('questions');
        return view('exams.edit', compact('exam'));
    }

    public function update(Request $request, Exam $exam)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')->with('error', 'You are not authorized to update exams.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'passing_score' => 'required|integer|min:0|max:100',
            'time_limit_minutes' => 'nullable|integer|min:1|max:1440',
            'max_attempts' => 'nullable|integer|min:1|max:50',
            'randomize_questions' => 'nullable|boolean',
            'num_random_questions' => 'nullable|integer|min:1',
            'shuffle_options' => 'nullable|boolean',
            'questions' => 'required|array|min:1',
            'questions.*.id' => 'nullable|exists:exam_questions,id',
            'questions.*.question' => 'required|string',
            'questions.*.image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'questions.*.options' => 'required|array|size:4',
            'questions.*.options.*' => 'required|string',
            'questions.*.correct_answer' => 'required|string|in:A,B,C,D',
            'questions.*.points' => 'nullable|integer|min:1|max:100',
            'deleted_question_ids' => 'nullable|string',
        ]);

        DB::transaction(function () use ($exam, $validated, $request) {
            $exam->update([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'passing_score' => $validated['passing_score'],
                'time_limit_minutes' => $validated['time_limit_minutes'] ?? null,
                'max_attempts' => $validated['max_attempts'] ?? null,
                'randomize_questions' => (bool)($validated['randomize_questions'] ?? false),
                'num_random_questions' => $validated['num_random_questions'] ?? null,
                'shuffle_options' => (bool)($validated['shuffle_options'] ?? false),
            ]);

            // Delete requested questions
            if (!empty($validated['deleted_question_ids'])) {
                $ids = array_filter(array_map('intval', explode(',', $validated['deleted_question_ids'])));
                if (!empty($ids)) {
                    $exam->questions()->whereIn('id', $ids)->delete();
                }
            }

            foreach ($validated['questions'] as $index => $q) {
                $imagePath = null;
                if ($request->hasFile("questions.$index.image")) {
                    $imagePath = $request->file("questions.$index.image")->store('exam_questions', 'public');
                }

                if (!empty($q['id'])) {
                    $question = $exam->questions()->where('id', $q['id'])->first();
                    if ($question) {
                        $data = [
                            'question' => $q['question'],
                            'options' => $q['options'],
                            'correct_answer' => $q['correct_answer'],
                            'points' => $q['points'] ?? 1,
                        ];
                        if ($imagePath) {
                            $data['image_path'] = $imagePath;
                        }
                        $question->update($data);
                    }
                } else {
                    $exam->questions()->create([
                        'question' => $q['question'],
                        'image_path' => $imagePath,
                        'options' => $q['options'],
                        'correct_answer' => $q['correct_answer'],
                        'points' => $q['points'] ?? 1,
                    ]);
                }
            }
        });

        return redirect()->route('exams.show', $exam)->with('success', 'Exam updated successfully.');
    }

    public function destroy(Exam $exam)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')->with('error', 'You are not authorized to delete exams.');
        }
        $training = $exam->training;
        $exam->delete();
        return redirect()->route('trainings.show', $training)->with('success', 'Exam deleted.');
    }

    public function take(Exam $exam)
    {
        // Check authorization using TrainingPolicy (same logic as quiz)
        $this->authorize('takeQuiz', $exam->training);
        
        // Check if user is enrolled in the training
        $enrollment = TrainingEnrollment::where('user_id', auth()->id())
            ->where('training_id', $exam->training_id)
            ->first();

        if (!$enrollment) {
            return redirect()->route('trainings.show', $exam->training)
                ->with('error', 'You must be enrolled in this training to take the exam.');
        }

        // Validate attempts at the time of taking
        $existingAttempt = $exam->attempts()->where('user_id', auth()->id())->latest()->first();
        if ($existingAttempt && $existingAttempt->is_passed) {
            return redirect()->route('exams.show', $exam)->with('info', 'You have already passed this exam.');
        }

        $attemptCount = $exam->attempts()->where('user_id', auth()->id())->count();
        $existingAnswers = $existingAttempt ? (array) ($existingAttempt->answers ?? []) : [];
        $wasSubmitted = $existingAttempt && isset($existingAnswers['_submitted']) && $existingAnswers['_submitted'];
        $hasInProgress = $existingAttempt && !$existingAttempt->is_passed && !$wasSubmitted;

        // Only enforce max attempts when starting a NEW attempt (no in-progress existing one)
        if ((!$hasInProgress && $wasSubmitted) || !$existingAttempt) {
            if ($exam->max_attempts && $attemptCount >= $exam->max_attempts) {
                return redirect()->route('trainings.show', $exam->training)
                    ->with('error', 'You have reached the maximum number of attempts for this exam. Please contact your administrator for a retake.');
            }
        }

        // Create a new attempt only if there is none OR the latest one was already submitted/finished
        if (!$existingAttempt || $wasSubmitted) {
            $existingAttempt = $exam->attempts()->create([
                'user_id' => auth()->id(),
                'score' => 0,
                'answers' => [],
                'is_passed' => false
            ]);
            session()->flash('attempt_started', 'Your exam attempt has started. Complete the exam to get your score.');
        }

        // Compute remaining time if time limit is set, based on attempt start time
        $remainingSeconds = null;
        $endAtUnix = null;
        $serverNowUnix = now()->timestamp;
        if ($exam->time_limit_minutes) {
            $startedAt = $existingAttempt->created_at ?? now();
            $elapsed = now()->diffInSeconds($startedAt);
            $total = $exam->time_limit_minutes * 60;
            $remainingSeconds = max(0, $total - $elapsed);
            $endAtUnix = $startedAt->copy()->addMinutes($exam->time_limit_minutes)->timestamp;
        }

        // Check if user has already completed the training
        if ($enrollment->status === 'completed') {
            return redirect()->route('trainings.show', $exam->training)
                ->with('error', 'You have already completed this training and exam.');
        }


        // Check if exam has questions
        if ($exam->questions()->count() === 0) {
            return redirect()->back()->with('error', 'This exam has no questions available.');
        }

        // Load and optionally randomize/limit questions, then set relation
        $questionsQuery = $exam->questions()->select('id', 'exam_id', 'question', 'options', 'points', 'correct_answer', 'image_path');
        if ($exam->randomize_questions) {
            $questionsQuery->inRandomOrder();
            if ($exam->num_random_questions) {
                $questionsQuery->take($exam->num_random_questions);
            }
        }
        $questions = $questionsQuery->get();
        // Normalize options to consistent A-D keys even when not shuffled
        $questions->each(function ($question) {
            $options = is_array($question->options) ? $question->options : [];
            $letterKeys = ['A','B','C','D'];
            $normalized = [];
            foreach ($letterKeys as $i => $letter) {
                if (array_key_exists($letter, $options)) {
                    $normalized[$letter] = (string)($options[$letter] ?? '');
                } elseif (array_key_exists($i, $options)) {
                    $normalized[$letter] = (string)($options[$i] ?? '');
                } else {
                    $normalized[$letter] = '';
                }
            }
            $question->options = $normalized;
        });
        
        // Apply shuffle options if enabled
        if ($exam->shuffle_options) {
            $questions->each(function ($question) {
                $options = $question->options ?? [];
                $correctAnswer = strtoupper((string) ($question->correct_answer ?? 'A'));

                // Normalize to numeric index 0..3 for processing
                $normalized = [];
                $letterKeys = ['A','B','C','D'];
                $isLetterKeyed = false;
                foreach ($letterKeys as $letter) {
                    if (array_key_exists($letter, $options)) { $isLetterKeyed = true; break; }
                }

                if ($isLetterKeyed) {
                    foreach ($letterKeys as $i => $letter) {
                        $normalized[$i] = $options[$letter] ?? null;
                    }
                } else {
                    for ($i = 0; $i < 4; $i++) {
                        $normalized[$i] = $options[$i] ?? null;
                    }
                }

                // Build a list of indices that have non-null options
                $availableIndices = [];
                for ($i = 0; $i < 4; $i++) {
                    if (array_key_exists($i, $normalized) && $normalized[$i] !== null && $normalized[$i] !== '') {
                        $availableIndices[] = $i;
                    }
                }
                if (empty($availableIndices)) {
                    // Nothing to shuffle
                    $question->options = array_combine($letterKeys, array_pad([], 4, ''));
                    $question->correct_answer = 'A';
                    return;
                }

                // Determine the original correct index
                $correctIndex = max(0, min(3, ord($correctAnswer) - 65));
                
                // Check if the correct answer index is valid
                if (!in_array($correctIndex, $availableIndices)) {
                    // If correct answer is not in available indices, use first available
                    $correctIndex = $availableIndices[0];
                }

                // Shuffle the available indices
                shuffle($availableIndices);

                // Create shuffled options with letter keys
                $shuffledOptions = [];
                $newCorrectAnswer = 'A';
                
                // Map shuffled indices to letter positions
                foreach ($availableIndices as $newPos => $oldIdx) {
                    $letter = chr(65 + $newPos); // A, B, C, D
                    $shuffledOptions[$letter] = $normalized[$oldIdx];
                    
                    // If this old index was the correct answer, mark the new letter as correct
                    if ($oldIdx === $correctIndex) {
                        $newCorrectAnswer = $letter;
                    }
                }

                // Ensure we always have 4 keys A-D, fill empty slots
                foreach ($letterKeys as $letter) {
                    if (!array_key_exists($letter, $shuffledOptions)) {
                        $shuffledOptions[$letter] = '';
                    }
                }

                ksort($shuffledOptions);

                $question->options = $shuffledOptions;
                $question->correct_answer = $newCorrectAnswer;
            });
        }
        
        $exam->setRelation('questions', $questions);

        // Persist per-question correct letters for this attempt to ensure grading matches shuffled view
        try {
            $attemptMeta = is_array($existingAttempt->answers) ? $existingAttempt->answers : [];
            $correctLetters = [];
            foreach ($questions as $q) {
                $correctLetters[$q->id] = strtoupper((string) ($q->correct_answer ?? 'A'));
            }
            $attemptMeta['_correct'] = $correctLetters;
            $existingAttempt->answers = $attemptMeta;
            $existingAttempt->save();
        } catch (\Throwable $e) {
            \Log::warning('Failed to persist exam attempt correct letters', [
                'attempt_id' => $existingAttempt->id ?? null,
                'error' => $e->getMessage()
            ]);
        }

        return view('exams.take', compact('exam', 'remainingSeconds', 'endAtUnix', 'serverNowUnix'));
    }

    public function submit(Request $request, Exam $exam)
    {
        try {
            // Check authorization using TrainingPolicy (same logic as quiz)
            $this->authorize('takeQuiz', $exam->training);
            
            // Check if user is enrolled in the training
            $enrollment = TrainingEnrollment::where('user_id', auth()->id())
                ->where('training_id', $exam->training_id)
                ->first();

            if (!$enrollment) {
                return redirect()->route('trainings.show', $exam->training)
                    ->with('error', 'You must be enrolled in this training to take the exam.');
            }

            // Server-side timer validation
            if ($exam->time_limit_minutes) {
                $existingAttempt = $exam->attempts()->where('user_id', auth()->id())->latest()->first();
                
                if ($existingAttempt) {
                    $startedAt = $existingAttempt->created_at;
                    $elapsed = now()->diffInSeconds($startedAt);
                    $total = $exam->time_limit_minutes * 60;
                    
                    // If time has expired, auto-submit with current answers
                    if ($elapsed > $total) {
                        \Log::info('Exam auto-submitted due to time expiration', [
                            'exam_id' => $exam->id,
                            'user_id' => auth()->id(),
                            'elapsed_seconds' => $elapsed,
                            'time_limit_seconds' => $total
                        ]);
                        
                        // Process submission with current answers (even if empty)
                        return $this->processExamSubmission($request, $exam, $enrollment, $existingAttempt, true);
                    }
                }
            }

            // Process the exam submission
            $existingAttempt = $exam->attempts()->where('user_id', auth()->id())->latest()->first();
            return $this->processExamSubmission($request, $exam, $enrollment, $existingAttempt, false);
        } catch (\Exception $e) {
            \Log::error('Error submitting exam: ' . $e->getMessage(), [
                'exception' => $e,
                'exam_id' => $exam->id,
                'user_id' => auth()->id()
            ]);
            return redirect()->back()
                ->with('error', 'An error occurred while submitting the exam. Please try again.');
        }
    }

    /**
     * Process exam submission (used for both manual and auto-submit)
     */
    private function processExamSubmission(Request $request, Exam $exam, TrainingEnrollment $enrollment, $existingAttempt = null, $isAutoSubmit = false)
    {
        $validated = $request->validate([
            'answers' => 'nullable|array',
            'answers.*' => 'nullable|in:A,B,C,D'
        ]);
        
        if (!isset($validated['answers']) || !is_array($validated['answers'])) {
            $validated['answers'] = [];
        }
        
        // Mark as submitted
        $validated['answers']['_submitted'] = true;
        if ($isAutoSubmit) {
            $validated['answers']['_auto_submitted'] = true;
        }

        // Determine the exact set/order of questions used for this attempt
        // Prefer IDs captured during take() in the attempt meta; otherwise rebuild consistently
        $attemptForMapping = $exam->attempts()->where('user_id', auth()->id())->latest()->first();
        $answersMeta = $attemptForMapping ? (array) ($attemptForMapping->answers ?? []) : [];
        $questionIdsFromMeta = isset($answersMeta['_question_ids']) && is_array($answersMeta['_question_ids'])
            ? array_values(array_filter($answersMeta['_question_ids']))
            : null;

        if ($questionIdsFromMeta && !empty($questionIdsFromMeta)) {
            // Load questions preserving order captured earlier
            $questions = \App\Models\ExamQuestion::whereIn('id', $questionIdsFromMeta)->get();
            $questions = $questions->sortBy(function($q) use ($questionIdsFromMeta) {
                return array_search($q->id, $questionIdsFromMeta);
            })->values();
        } else {
            // Fallback: replicate take() logic to build the question set
            $questionsQuery = $exam->questions()->select('id', 'exam_id', 'question', 'options', 'points', 'correct_answer', 'image_path');
            if ($exam->randomize_questions) {
                $questionsQuery->inRandomOrder();
                if ($exam->num_random_questions) {
                    $questionsQuery->take($exam->num_random_questions);
                }
            }
            $questions = $questionsQuery->get();
            // Normalize options
            $questions->each(function ($question) {
                $options = is_array($question->options) ? $question->options : [];
                $letterKeys = ['A','B','C','D'];
                $normalized = [];
                foreach ($letterKeys as $i => $letter) {
                    if (array_key_exists($letter, $options)) {
                        $normalized[$letter] = (string)($options[$letter] ?? '');
                    } elseif (array_key_exists($i, $options)) {
                        $normalized[$letter] = (string)($options[$i] ?? '');
                    } else {
                        $normalized[$letter] = '';
                    }
                }
                $question->options = $normalized;
            });
            if ($exam->shuffle_options) {
                $questions->each(function ($question) {
                    $options = $question->options ?? [];
                    $correctAnswer = strtoupper((string) ($question->correct_answer ?? 'A'));
                    $normalized = [];
                    $letterKeys = ['A','B','C','D'];
                    $isLetterKeyed = false;
                    foreach ($letterKeys as $letter) {
                        if (array_key_exists($letter, $options)) { $isLetterKeyed = true; break; }
                    }
                    if ($isLetterKeyed) {
                        foreach ($letterKeys as $i => $letter) {
                            $normalized[$i] = $options[$letter] ?? null;
                        }
                    } else {
                        for ($i = 0; $i < 4; $i++) { $normalized[$i] = $options[$i] ?? null; }
                    }
                    $availableIndices = [];
                    for ($i = 0; $i < 4; $i++) {
                        if (array_key_exists($i, $normalized) && $normalized[$i] !== null && $normalized[$i] !== '') {
                            $availableIndices[] = $i;
                        }
                    }
                    if (empty($availableIndices)) {
                        $question->options = array_combine($letterKeys, array_pad([], 4, ''));
                        $question->correct_answer = 'A';
                        return;
                    }
                    $correctIndex = max(0, min(3, ord($correctAnswer) - 65));
                    if (!in_array($correctIndex, $availableIndices)) { $correctIndex = $availableIndices[0]; }
                    shuffle($availableIndices);
                    $shuffledOptions = [];
                    $newCorrectAnswer = 'A';
                    foreach ($availableIndices as $newPos => $oldIdx) {
                        $letter = chr(65 + $newPos);
                        $shuffledOptions[$letter] = $normalized[$oldIdx];
                        if ($oldIdx === $correctIndex) { $newCorrectAnswer = $letter; }
                    }
                    foreach ($letterKeys as $letter) {
                        if (!array_key_exists($letter, $shuffledOptions)) { $shuffledOptions[$letter] = ''; }
                    }
                    ksort($shuffledOptions);
                    $question->options = $shuffledOptions;
                    $question->correct_answer = $newCorrectAnswer;
                });
            }
        }

        // Store the question IDs that were actually used in this attempt
        $questionIds = $questions->pluck('id')->toArray();
        $validated['answers']['_question_ids'] = $questionIds;

        $score = 0;
        $totalPoints = 0;

        // Retrieve mapping stored during take()
        $correctMap = isset($answersMeta['_correct']) && is_array($answersMeta['_correct']) ? $answersMeta['_correct'] : [];

        foreach ($questions as $question) {
            $points = (int) ($question->points ?? 1);
            $totalPoints += $points;
            $expectedLetter = strtoupper((string) ($correctMap[$question->id] ?? $question->correct_answer));
            $userAnswer = isset($validated['answers'][$question->id]) ? strtoupper((string)$validated['answers'][$question->id]) : null;
            $isCorrect = $userAnswer === $expectedLetter;
            
            if ($isCorrect) {
                $score += $points;
            }
            
            // Debug logging for shuffled answers
            \Log::info('Exam question grading', [
                'question_id' => $question->id,
                'question_text' => substr($question->question, 0, 50) . '...',
                'options' => $question->options,
                'original_correct_answer' => $question->correct_answer,
                'expected_letter_from_map' => $expectedLetter,
                'user_answer' => $userAnswer,
                'is_correct' => $isCorrect,
                'points' => $points,
                'correct_map' => $correctMap,
                'is_auto_submit' => $isAutoSubmit
            ]);
        }

        $percentage = $totalPoints > 0 ? ($score / $totalPoints) * 100 : 0;
        $isPassed = $percentage >= $exam->passing_score;

        \Log::info('Submitting exam attempt', [
            'exam_id' => $exam->id,
            'user_id' => auth()->id(),
            'score' => $score,
            'total_points' => $totalPoints,
            'percentage' => $percentage,
            'passing_score' => $exam->passing_score,
            'is_passed' => $isPassed,
            'is_auto_submit' => $isAutoSubmit
        ]);

        if ($existingAttempt) {
            // Update existing attempt
            $existingAttempt->update([
                'score' => $score,
                'answers' => $validated['answers'],
                'is_passed' => $isPassed
            ]);
            $attempt = $existingAttempt;
        } else {
            // Create new attempt
            $attempt = $exam->attempts()->create([
                'user_id' => auth()->id(),
                'score' => $score,
                'answers' => $validated['answers'],
                'is_passed' => $isPassed
            ]);
        }

        \Log::info('Exam attempt created', [
            'attempt_id' => $attempt->id,
            'created_at' => $attempt->created_at,
            'is_auto_submit' => $isAutoSubmit
        ]);

        if ($isPassed) {
            // Check if all exams for this training are now passed
            $training = $exam->training;
            $allExams = $training->exams()->where('is_approved', true)->get();
            $allExamsPassed = true;
            
            foreach ($allExams as $trainingExam) {
                if (!$trainingExam->hasPassingAttempt()) {
                    $allExamsPassed = false;
                    break;
                }
            }
            
            // Only mark training as completed if ALL exams are passed
            if ($allExamsPassed) {
                $enrollment->update([
                    'status' => 'completed',
                    'completed_at' => now()
                ]);
            }
        }

        $message = $isAutoSubmit ? 'Exam automatically submitted due to time expiration.' : 'Exam submitted successfully.';
        return redirect()->route('exams.result', $attempt)
            ->with('success', $message);
    }

    public function result($attemptId)
    {
        $attempt = ExamAttempt::with(['exam'])->findOrFail($attemptId);
        
        // Check if the attempt belongs to the current user
        if ($attempt->user_id !== auth()->id() && !auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to view this result.');
        }
        
        // Get the question IDs that were actually used in this attempt
        $answers = $attempt->answers ?? [];
        $questionIds = $answers['_question_ids'] ?? [];
        
        // Load only the questions that were used in this attempt
        if (!empty($questionIds)) {
            $questions = \App\Models\ExamQuestion::whereIn('id', $questionIds)->get();
            // Sort questions by the order they appeared in the exam
            $questions = $questions->sortBy(function($question) use ($questionIds) {
                return array_search($question->id, $questionIds);
            })->values();
        } else {
            // Fallback: load all questions if no specific IDs stored (for older attempts)
            $questions = $attempt->exam->questions;
        }
        
        return view('exams.result', compact('attempt', 'questions'));
    }


    public function resetAttempts($id)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->back()->with('error', 'You do not have permission to reset exam attempts.');
        }

        $exam = Exam::findOrFail($id);
        $userId = request('user_id');
        $userIds = request('user_ids');

        if (!$userId && (!is_array($userIds) || empty($userIds))) {
            return redirect()->back()->with('error', 'Please select at least one user to reset attempts.');
        }

        // HR Head restriction: only manage attempts for trainings in their department
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator()) {
            if ($exam->training && $exam->training->department_id !== auth()->user()->department_id) {
                return redirect()->back()->with('error', 'You can only manage attempts for trainings in your department.');
            }
        }

        // Collect IDs to reset
        $idsToReset = [];
        if ($userId) { $idsToReset[] = (int)$userId; }
        if (is_array($userIds)) {
            foreach ($userIds as $id) { $idsToReset[] = (int)$id; }
        }
        $idsToReset = array_values(array_unique(array_filter($idsToReset)));

        if (empty($idsToReset)) {
            return redirect()->back()->with('error', 'No valid users selected.');
        }

        // Delete all attempts for the selected users
        $deletedCount = $exam->attempts()->whereIn('user_id', $idsToReset)->delete();

        if ($deletedCount > 0) {
            $countUsers = count($idsToReset);
            return redirect()->back()->with('success', "Reset {$deletedCount} attempts across {$countUsers} user(s). They can now retake the exam.");
        }

        return redirect()->back()->with('error', 'No attempts found to reset for the selected user(s).');
    }

    public function importForm(Training $training)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to import exams.');
        }
        // HR Head: restrict to trainings in their own department or trainings they are assigned to facilitate
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator()) {
            $isInSameDepartment = $training->department_id === auth()->user()->department_id;
            $isAssignedAsFacilitator = $training->enrollments()
                ->where('user_id', auth()->id())
                ->where('role', 'facilitator')
                ->exists();
            
            if (!$isInSameDepartment && !$isAssignedAsFacilitator) {
                return redirect()->route('trainings.show', $training)
                    ->with('error', 'You can only add exams for trainings in your department or trainings you are assigned to facilitate.');
            }
        }
        return view('exams.import', compact('training'));
    }

    public function importStore(Request $request, Training $training)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to import exams.');
        }
        // HR Head: restrict to trainings in their own department or trainings they are assigned to facilitate
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator()) {
            $isInSameDepartment = $training->department_id === auth()->user()->department_id;
            $isAssignedAsFacilitator = $training->enrollments()
                ->where('user_id', auth()->id())
                ->where('role', 'facilitator')
                ->exists();
            
            if (!$isInSameDepartment && !$isAssignedAsFacilitator) {
                return redirect()->route('trainings.show', $training)
                    ->with('error', 'You can only add exams for trainings in your department or trainings you are assigned to facilitate.');
            }
        }

        $validated = $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'passing_score' => 'required|integer|min:0|max:100',
            'time_limit_minutes' => 'nullable|integer|min:1|max:1440',
            'max_attempts' => 'nullable|integer|min:1|max:50',
            'randomize_questions' => 'nullable|boolean',
            'num_random_questions' => 'required_if:randomize_questions,1|nullable|integer|min:1',
            'shuffle_options' => 'nullable|boolean',
        ]);

        try {
            $path = $request->file('file')->getRealPath();
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true); // keys 'A','B','C','D' ...

            // Expect header row
            $header = array_shift($rows);
            $normalizedHeader = [];
            foreach ($header as $colLetter => $value) {
                $normalizedHeader[$colLetter] = strtolower(trim((string)$value));
            }

            // Map logical names to column letters
            $map = [
                'question_text' => array_search('question_text', $normalizedHeader, true),
                'question_type' => array_search('question_type', $normalizedHeader, true),
                'choice_a' => array_search('choice_a', $normalizedHeader, true),
                'choice_b' => array_search('choice_b', $normalizedHeader, true),
                'choice_c' => array_search('choice_c', $normalizedHeader, true),
                'choice_d' => array_search('choice_d', $normalizedHeader, true),
                'correct_answer' => array_search('correct_answer', $normalizedHeader, true),
                'points' => array_search('points', $normalizedHeader, true),
            ];

            foreach (['question_text','question_type','correct_answer'] as $required) {
                if ($map[$required] === false || $map[$required] === null) {
                    return back()->withErrors(['file' => 'Missing required column: ' . $required])->withInput();
                }
            }

            $get = function(array $row, $colLetter): string {
                if (!$colLetter) return '';
                return trim((string)($row[$colLetter] ?? ''));
            };

            $questions = [];
            foreach ($rows as $row) {
                $qType = strtolower($get($row, $map['question_type']));
                $qText = $get($row, $map['question_text']);
                $correct = $get($row, $map['correct_answer']);
                $pointsRaw = $get($row, $map['points']);
                $points = is_numeric($pointsRaw) ? (int)$pointsRaw : 1;

                if ($qText === '') {
                    continue;
                }

                if ($qType === 'multiple_choice' || $qType === 'mcq') {
                    $opts = [
                        $get($row, $map['choice_a']),
                        $get($row, $map['choice_b']),
                        $get($row, $map['choice_c']),
                        $get($row, $map['choice_d']),
                    ];
                    if (count(array_filter($opts, fn($v) => $v !== '')) !== 4) {
                        return back()->withErrors(['file' => 'Each MCQ must have 4 choices (A-D).'])->withInput();
                    }
                    $letter = strtoupper($correct);
                    if (!in_array($letter, ['A','B','C','D'])) {
                        return back()->withErrors(['file' => 'MCQ correct_answer must be A, B, C, or D.'])->withInput();
                    }
                    $questions[] = [
                        'question' => $qText,
                        'options' => $opts,
                        'correct_answer' => $letter,
                        'points' => max(1, $points),
                    ];
                } elseif ($qType === 'true_false' || $qType === 'tf' || $qType === 'truefalse') {
                    $letter = in_array(strtoupper($correct), ['TRUE','T']) ? 'A' : 'B';
                    $questions[] = [
                        'question' => $qText,
                        'options' => ['TRUE', 'FALSE', '', ''],
                        'correct_answer' => $letter,
                        'points' => max(1, $points),
                    ];
                } elseif ($qType === 'short_answer' || $qType === 'short' || $qType === 'text') {
                    $questions[] = [
                        'question' => $qText,
                        'options' => [trim($correct), '', '', ''],
                        'correct_answer' => 'A',
                        'points' => max(1, $points),
                    ];
                } else {
                    return back()->withErrors(['file' => 'Unsupported question_type: ' . $qType])->withInput();
                }
            }

            if (empty($questions)) {
                return back()->withErrors(['file' => 'No valid questions found in the file.'])->withInput();
            }

            DB::transaction(function () use ($training, $validated, $questions) {
                $exam = $training->exam()->create([
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'passing_score' => $validated['passing_score'],
                    'created_by' => auth()->id(),
                    'is_approved' => true,
                    'time_limit_minutes' => $validated['time_limit_minutes'] ?? null,
                    'max_attempts' => $validated['max_attempts'] ?? null,
                    'randomize_questions' => (bool)($validated['randomize_questions'] ?? false),
                    'num_random_questions' => $validated['num_random_questions'] ?? null,
                    'shuffle_options' => (bool)($validated['shuffle_options'] ?? false),
                ]);

                if (auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator()) {
                    $exam->update(['approved_by' => auth()->id()]);
                }

                foreach ($questions as $q) {
                    $exam->questions()->create($q);
                }
            });

            return redirect()->route('trainings.show', $training)
                ->with('success', 'Exam imported successfully.');
        } catch (\Throwable $e) {
            \Log::error('Import error: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->withErrors(['file' => 'Failed to import: '.$e->getMessage()])->withInput();
        }
    }

    public function importPreview(Request $request, Training $training)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to import exams.');
        }
        // HR Head: restrict to trainings in their own department or trainings they are assigned to facilitate
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator()) {
            $isInSameDepartment = $training->department_id === auth()->user()->department_id;
            $isAssignedAsFacilitator = $training->enrollments()
                ->where('user_id', auth()->id())
                ->where('role', 'facilitator')
                ->exists();
            
            if (!$isInSameDepartment && !$isAssignedAsFacilitator) {
                return redirect()->route('trainings.show', $training)
                    ->with('error', 'You can only add exams for trainings in your department or trainings you are assigned to facilitate.');
            }
        }

        $validated = $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'passing_score' => 'required|integer|min:0|max:100',
            'time_limit_minutes' => 'nullable|integer|min:1|max:1440',
            'max_attempts' => 'nullable|integer|min:1|max:50',
            'randomize_questions' => 'nullable|boolean',
            'num_random_questions' => 'nullable|integer|min:1',
            'shuffle_options' => 'nullable|boolean',
        ]);

        // Persist uploaded file temporarily for confirm step
        $ext = $request->file('file')->getClientOriginalExtension();
        $tmpPath = $request->file('file')->storeAs('tmp/exams', uniqid('import_').".$ext");

        // Parse the file (same rules as importStore)
        $path = Storage::path($tmpPath);
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);
        $header = array_shift($rows);
        $normalizedHeader = [];
        foreach ($header as $colLetter => $value) {
            $normalizedHeader[$colLetter] = strtolower(trim((string)$value));
        }
        $map = [
            'question_text' => array_search('question_text', $normalizedHeader, true),
            'question_type' => array_search('question_type', $normalizedHeader, true),
            'choice_a' => array_search('choice_a', $normalizedHeader, true),
            'choice_b' => array_search('choice_b', $normalizedHeader, true),
            'choice_c' => array_search('choice_c', $normalizedHeader, true),
            'choice_d' => array_search('choice_d', $normalizedHeader, true),
            'correct_answer' => array_search('correct_answer', $normalizedHeader, true),
            'points' => array_search('points', $normalizedHeader, true),
        ];

        foreach (['question_text','question_type','correct_answer'] as $required) {
            if ($map[$required] === false || $map[$required] === null) {
                return back()->withErrors(['file' => 'Missing required column: ' . $required])->withInput();
            }
        }

        $get = function(array $row, $colLetter): string {
            if (!$colLetter) return '';
            return trim((string)($row[$colLetter] ?? ''));
        };

        $questions = [];
        foreach ($rows as $row) {
            $qType = strtolower($get($row, $map['question_type']));
            $qText = $get($row, $map['question_text']);
            $correct = $get($row, $map['correct_answer']);
            $pointsRaw = $get($row, $map['points']);
            $points = is_numeric($pointsRaw) ? (int)$pointsRaw : 1;
            if ($qText === '') {
                continue;
            }
            if ($qType === 'multiple_choice' || $qType === 'mcq') {
                $opts = [
                    $get($row, $map['choice_a']),
                    $get($row, $map['choice_b']),
                    $get($row, $map['choice_c']),
                    $get($row, $map['choice_d']),
                ];
                $letter = strtoupper($correct);
                $questions[] = [
                    'question' => $qText,
                    'options' => $opts,
                    'correct_answer' => in_array($letter, ['A','B','C','D']) ? $letter : 'A',
                    'points' => max(1, $points),
                ];
            } elseif ($qType === 'true_false' || $qType === 'tf' || $qType === 'truefalse') {
                $letter = in_array(strtoupper($correct), ['TRUE','T']) ? 'A' : 'B';
                $questions[] = [
                    'question' => $qText,
                    'options' => ['TRUE', 'FALSE', '', ''],
                    'correct_answer' => $letter,
                    'points' => max(1, $points),
                ];
            } elseif ($qType === 'short_answer' || $qType === 'short' || $qType === 'text') {
                $questions[] = [
                    'question' => $qText,
                    'options' => [trim($correct), '', '', ''],
                    'correct_answer' => 'A',
                    'points' => max(1, $points),
                ];
            }
        }

        if (empty($questions)) {
            return back()->withErrors(['file' => 'No valid questions found in the file.'])->withInput();
        }

        return view('exams.import_preview', [
            'training' => $training,
            'meta' => $validated,
            'questions' => $questions,
            'tmpPath' => $tmpPath,
        ]);
    }

    public function importConfirm(Request $request, Training $training)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('trainings.index')
                ->with('error', 'You are not authorized to import exams.');
        }

        $validated = $request->validate([
            'tmp_path' => 'required|string',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'passing_score' => 'required|integer|min:0|max:100',
            'time_limit_minutes' => 'nullable|integer|min:1|max:1440',
            'max_attempts' => 'nullable|integer|min:1|max:50',
            'randomize_questions' => 'nullable|boolean',
            'num_random_questions' => 'nullable|integer|min:1',
            'shuffle_options' => 'nullable|boolean',
        ]);

        if (!Storage::exists($validated['tmp_path'])) {
            return back()->withErrors(['file' => 'Temporary file not found. Please re-upload.']);
        }

        // Re-parse file to ensure consistency
        $path = Storage::path($validated['tmp_path']);
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);
        $header = array_shift($rows);
        $normalizedHeader = [];
        foreach ($header as $colLetter => $value) {
            $normalizedHeader[$colLetter] = strtolower(trim((string)$value));
        }
        $map = [
            'question_text' => array_search('question_text', $normalizedHeader, true),
            'question_type' => array_search('question_type', $normalizedHeader, true),
            'choice_a' => array_search('choice_a', $normalizedHeader, true),
            'choice_b' => array_search('choice_b', $normalizedHeader, true),
            'choice_c' => array_search('choice_c', $normalizedHeader, true),
            'choice_d' => array_search('choice_d', $normalizedHeader, true),
            'correct_answer' => array_search('correct_answer', $normalizedHeader, true),
            'points' => array_search('points', $normalizedHeader, true),
        ];

        $get = function(array $row, $colLetter): string {
            if (!$colLetter) return '';
            return trim((string)($row[$colLetter] ?? ''));
        };

        $questions = [];
        foreach ($rows as $row) {
            $qType = strtolower($get($row, $map['question_type']));
            $qText = $get($row, $map['question_text']);
            $correct = $get($row, $map['correct_answer']);
            $pointsRaw = $get($row, $map['points']);
            $points = is_numeric($pointsRaw) ? (int)$pointsRaw : 1;
            if ($qText === '') continue;
            if ($qType === 'multiple_choice' || $qType === 'mcq') {
                $opts = [
                    $get($row, $map['choice_a']),
                    $get($row, $map['choice_b']),
                    $get($row, $map['choice_c']),
                    $get($row, $map['choice_d']),
                ];
                $letter = strtoupper($correct);
                $questions[] = [
                    'question' => $qText,
                    'options' => $opts,
                    'correct_answer' => in_array($letter, ['A','B','C','D']) ? $letter : 'A',
                    'points' => max(1, $points),
                ];
            } elseif ($qType === 'true_false' || $qType === 'tf' || $qType === 'truefalse') {
                $letter = in_array(strtoupper($correct), ['TRUE','T']) ? 'A' : 'B';
                $questions[] = [
                    'question' => $qText,
                    'options' => ['TRUE', 'FALSE', '', ''],
                    'correct_answer' => $letter,
                    'points' => max(1, $points),
                ];
            } elseif ($qType === 'short_answer' || $qType === 'short' || $qType === 'text') {
                $questions[] = [
                    'question' => $qText,
                    'options' => [trim($correct), '', '', ''],
                    'correct_answer' => 'A',
                    'points' => max(1, $points),
                ];
            }
        }

        // Create exam and questions, attach optional images from confirm form
        DB::transaction(function () use ($training, $validated, $questions, $request) {
            $exam = $training->exam()->create([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'passing_score' => $validated['passing_score'],
                'created_by' => auth()->id(),
                'is_approved' => true,
                'time_limit_minutes' => $validated['time_limit_minutes'] ?? null,
                'max_attempts' => $validated['max_attempts'] ?? null,
                'randomize_questions' => (bool)($validated['randomize_questions'] ?? false),
                'num_random_questions' => $validated['num_random_questions'] ?? null,
                'shuffle_options' => (bool)($validated['shuffle_options'] ?? false),
            ]);

            if (auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator()) {
                $exam->update(['approved_by' => auth()->id()]);
            }

            foreach ($questions as $i => $q) {
                $imagePath = null;
                if ($request->hasFile("images.$i")) {
                    $imagePath = $request->file("images.$i")->store('exam_questions', 'public');
                }
                $exam->questions()->create([
                    'question' => $q['question'],
                    'image_path' => $imagePath,
                    'options' => $q['options'],
                    'correct_answer' => $q['correct_answer'],
                    'points' => $q['points'] ?? 1,
                ]);
            }
        });

        // Clean up temp file
        Storage::delete($validated['tmp_path']);

        return redirect()->route('trainings.show', $training)
            ->with('success', 'Exam imported and saved successfully.');
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="exam_template.csv"',
        ];

        $callback = function () {
            $output = fopen('php://output', 'w');
            // Header row
            fputcsv($output, [
                'question_text','question_type','choice_a','choice_b','choice_c','choice_d','correct_answer','points'
            ]);
            // Sample rows
            fputcsv($output, [
                'What is PPE?','multiple_choice','Personal Protective Equipment','Public Protective Event','Primary Protection Element','Protective Personal Equipment','A','1'
            ]);
            fputcsv($output, [
                'Fire exits must be clear.','true_false','TRUE','FALSE','','','TRUE','1'
            ]);
            fputcsv($output, [
                'Define "hazard".','short_answer','','','','','A potential source of harm','2'
            ]);
            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function downloadTemplateXlsx()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Headers
        $headers = ['question_text','question_type','choice_a','choice_b','choice_c','choice_d','correct_answer','points'];
        $col = 1;
        foreach ($headers as $header) {
            $sheet->setCellValueByColumnAndRow($col, 1, $header);
            $col++;
        }

        // Sample rows
        $rows = [
            ['What is PPE?','multiple_choice','Personal Protective Equipment','Public Protective Event','Primary Protection Element','Protective Personal Equipment','A','1'],
            ['Fire exits must be clear.','true_false','TRUE','FALSE','','','TRUE','1'],
            ['Define "hazard".','short_answer','','','','','A potential source of harm','2'],
        ];
        $r = 2;
        foreach ($rows as $row) {
            $c = 1;
            foreach ($row as $value) {
                $sheet->setCellValueByColumnAndRow($c, $r, $value);
                $c++;
            }
            $r++;
        }

        // Stream file to browser
        $writer = new Xlsx($spreadsheet);
        $filename = 'exam_template.xlsx';
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ]);
    }

    private function colKey($index)
    {
        // Deprecated: no longer used
        if ($index === false || $index === null) return null;
        return null;
    }

    private function letters()
    {
        // Deprecated: no longer used
        return [];
    }

    public function generateQuiz(Request $request, Training $training)
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'module_ids' => 'required|array|min:1',
            'module_ids.*' => 'integer|exists:training_modules,id'
        ]);

        try {
            $selectedModules = $training->modules()->whereIn('id', $request->module_ids)->get();
            
            if ($selectedModules->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'No valid modules found'], 400);
            }

            $generatedQuestions = [];

            foreach ($selectedModules as $module) {
                // Generate questions based on module content
                $questions = $this->generateQuestionsFromModule($module);
                $generatedQuestions = array_merge($generatedQuestions, $questions);
            }

            // Shuffle questions and limit to reasonable number
            shuffle($generatedQuestions);
            $generatedQuestions = array_slice($generatedQuestions, 0, 20); // Max 20 questions

            return response()->json([
                'success' => true,
                'questions' => $generatedQuestions,
                'message' => 'Quiz generated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false, 
                'message' => 'Error generating quiz: ' . $e->getMessage()
            ], 500);
        }
    }

    private function generateQuestionsFromModule($module)
    {
        $questions = [];
        
        // Extract key concepts from module content
        $content = strip_tags($module->content);
        $sentences = preg_split('/[.!?]+/', $content);
        $sentences = array_filter(array_map('trim', $sentences));
        
        // Generate questions based on module type and content
        if ($module->module_type === 'video') {
            $questions = $this->generateVideoQuestions($module, $sentences);
        } elseif ($module->module_type === 'reading') {
            $questions = $this->generateReadingQuestions($module, $sentences);
        } elseif ($module->module_type === 'assessment') {
            $questions = $this->generateAssessmentQuestions($module, $sentences);
        } else {
            $questions = $this->generateGeneralQuestions($module, $sentences);
        }

        return $questions;
    }

    private function generateVideoQuestions($module, $sentences)
    {
        $questions = [];
        
        // Generate questions about video content
        if (!empty($sentences)) {
            $keySentence = $sentences[0];
            $questions[] = [
                'question' => "What is the main topic discussed in the '{$module->title}' video?",
                'options' => [
                    $keySentence,
                    "A different topic",
                    "Multiple topics",
                    "No specific topic"
                ],
                'correct_answer' => 'A',
                'points' => 1
            ];
        }

        return $questions;
    }

    private function generateReadingQuestions($module, $sentences)
    {
        $questions = [];
        
        if (count($sentences) >= 2) {
            $questions[] = [
                'question' => "According to the '{$module->title}' reading material, what is the primary focus?",
                'options' => [
                    $sentences[0],
                    $sentences[1] ?? "Alternative content",
                    "General information",
                    "No specific focus"
                ],
                'correct_answer' => 'A',
                'points' => 1
            ];
        }

        return $questions;
    }

    private function generateAssessmentQuestions($module, $sentences)
    {
        $questions = [];
        
        $questions[] = [
            'question' => "What should you have learned from the '{$module->title}' assessment module?",
            'options' => [
                "Key concepts and skills",
                "Only basic information",
                "Nothing specific",
                "Everything about the topic"
            ],
            'correct_answer' => 'A',
            'points' => 1
        ];

        return $questions;
    }

    private function generateGeneralQuestions($module, $sentences)
    {
        $questions = [];
        
        $questions[] = [
            'question' => "What is the main purpose of the '{$module->title}' module?",
            'options' => [
                "To provide learning content",
                "To test knowledge",
                "To entertain",
                "To waste time"
            ],
            'correct_answer' => 'A',
            'points' => 1
        ];

        if (!empty($module->learning_objectives)) {
            $objective = $module->learning_objectives[0] ?? "Learn key concepts";
            $questions[] = [
                'question' => "Which of the following is a learning objective for '{$module->title}'?",
                'options' => [
                    $objective,
                    "Complete the module quickly",
                    "Skip difficult parts",
                    "Memorize everything"
                ],
                'correct_answer' => 'A',
                'points' => 1
            ];
        }

        return $questions;
    }
}
