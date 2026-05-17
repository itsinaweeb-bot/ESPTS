<?php

use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    $departments = \App\Models\Department::all();
    return view('auth.slider', compact('departments'));
});

Route::middleware(['auth'])->group(function () {
    // Profile routes
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // User management routes (HR Admin and HR Coordinator)
    Route::middleware(['auth', \App\Http\Middleware\CheckRole::class.':hr_admin,hr_head,hr_coordinator'])->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::get('/users/{user}/certificates', [UserController::class, 'viewCertificates'])->name('users.certificates');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
        Route::get('/users/{user}/reject', [UserController::class, 'reject'])->name('users.reject');
        Route::patch('/users/{user}/profile-picture', [UserController::class, 'updateProfilePicture'])->name('users.update-profile-picture');
        Route::post('/users/{user}/certificates', [UserController::class, 'addCertificate'])->name('users.add-certificate');
        Route::post('/users/{user}/certificates/manual', [App\Http\Controllers\CertificateController::class, 'addManual'])->name('users.add-manual-certificate');
        Route::get('/certificates/{certificate}/download', [App\Http\Controllers\CertificateController::class, 'downloadManual'])->name('certificates.download-manual');
        Route::patch('/certificates/{certificate}/revoke', [App\Http\Controllers\CertificateController::class, 'revoke'])->name('certificates.revoke');
    });

    // HR Coordinator and HR Head: view assigned departments and analytics (must be BEFORE dynamic {department} routes)
    Route::middleware(['auth', \App\Http\Middleware\CheckRole::class.':hr_coordinator,hr_head,hr_admin'])->group(function () {
        Route::get('/departments/my', [DepartmentController::class, 'myDepartments'])->name('departments.my');
        // Allow coordinators, heads, and admins to view department details
        Route::get('/departments/{department}', [DepartmentController::class, 'show'])->name('departments.show');
        Route::get('/departments/{department}/analytics', [DepartmentController::class, 'analytics'])->name('departments.analytics');
    });

    // Department routes (HR Admin and HR Head)
    Route::middleware(['auth', \App\Http\Middleware\CheckRole::class.':hr_admin,hr_head'])->group(function () {
        Route::get('/departments/pending', [DepartmentController::class, 'pending'])->name('departments.pending');
        Route::post('/departments/{department}/approve', [DepartmentController::class, 'approve'])->name('departments.approve');
        Route::post('/departments/{department}/reject', [DepartmentController::class, 'reject'])->name('departments.reject');
        Route::resource('departments', DepartmentController::class)->except(['show']);
    });
    

    // Training routes (accessible to all authenticated users)
    Route::get('/trainings', [TrainingController::class, 'index'])->name('trainings.index');
    // IMPORTANT: Define create BEFORE the dynamic {training} route to avoid collision
    // HR Admin, HR Coordinator, and HR Head can create trainings
    Route::middleware([\App\Http\Middleware\CheckRole::class.':hr_admin,hr_coordinator,hr_head'])->group(function () {
        Route::get('/trainings/create', [TrainingController::class, 'create'])->name('trainings.create');
        Route::post('/trainings', [TrainingController::class, 'store'])->name('trainings.store');
    });
    Route::get('/trainings/my-trainings', [TrainingController::class, 'myTrainings'])->name('trainings.my-trainings');
    Route::get('/trainings/assigned-trainings', [TrainingController::class, 'assignedTrainings'])->name('trainings.assigned-trainings');
    Route::get('/trainings/to-facilitate', [TrainingController::class, 'trainingsToFacilitate'])->name('trainings.to-facilitate');
    Route::get('/trainings/{training}', [TrainingController::class, 'show'])->name('trainings.show');
    Route::get('/trainings/{training}/modules/{moduleId}', [TrainingController::class, 'module'])->whereNumber('moduleId')->name('trainings.modules.show');
    Route::get('/trainings/{training}/modules/{moduleId}/view', [TrainingController::class, 'viewModule'])->whereNumber('moduleId')->name('trainings.modules.view');
    Route::post('/trainings/{training}/modules/{moduleId}/complete', [TrainingController::class, 'completeModule'])->whereNumber('moduleId')->name('trainings.modules.complete');
    Route::post('/trainings/{training}/complete', [TrainingController::class, 'complete'])->name('trainings.complete');
    Route::get('/trainings/{training}/modules/{moduleId}/quiz', [TrainingController::class, 'takeModuleQuiz'])->whereNumber('moduleId')->name('trainings.modules.quiz');
    Route::post('/trainings/{training}/modules/{moduleId}/quiz', [TrainingController::class, 'submitModuleQuiz'])->whereNumber('moduleId')->name('trainings.modules.quiz.submit');
    Route::post('/trainings/{training}/modules/{moduleId}/quiz/retake', [TrainingController::class, 'retakeModuleQuiz'])->whereNumber('moduleId')->name('trainings.modules.quiz.retake');
    Route::post('/trainings/{training}/modules/{moduleId}/track-time', [TrainingController::class, 'trackTime'])->whereNumber('moduleId')->name('trainings.modules.track-time');
    Route::get('/trainings/{training}/materials/{material}/download', [TrainingController::class, 'download'])->name('trainings.materials.download');
    Route::get('/trainings/{training}/materials/{material}/view', [TrainingController::class, 'view'])->name('trainings.materials.view');

    // Module quiz import (HR Admin + Coordinator)
    Route::middleware(['auth', \App\Http\Middleware\CheckRole::class.':hr_admin,hr_head,hr_coordinator'])->group(function () {
        Route::get('/trainings/{training}/modules/{moduleId}/quiz/import', [TrainingController::class, 'importModuleQuizForm'])->whereNumber('moduleId')->name('trainings.modules.quiz.import.form');
        Route::post('/trainings/{training}/modules/{moduleId}/quiz/import', [TrainingController::class, 'importModuleQuizStore'])->whereNumber('moduleId')->name('trainings.modules.quiz.import.store');
        Route::get('/trainings/{training}/modules/{moduleId}/quiz/template', [TrainingController::class, 'downloadModuleQuizTemplate'])->whereNumber('moduleId')->name('trainings.modules.quiz.import.template');
    });

    // HR Admin, HR Head, and HR Coordinator training management routes
    Route::middleware(['auth', \App\Http\Middleware\CheckRole::class.':hr_admin,hr_head,hr_coordinator'])->group(function () {
        Route::get('/trainings/{training}/edit', [TrainingController::class, 'edit'])->name('trainings.edit');
        Route::put('/trainings/{training}', [TrainingController::class, 'update'])->name('trainings.update');
        Route::delete('/trainings/{training}', [TrainingController::class, 'destroy'])->name('trainings.destroy');
        Route::post('/trainings/{training}/assign-employees', [TrainingController::class, 'assignEmployees'])->name('trainings.assign-employees');
        Route::post('/trainings/{training}/assign-facilitators', [TrainingController::class, 'assignFacilitators'])->name('trainings.assign-facilitators');
        Route::delete('/trainings/{training}/employees/{employeeId}', [TrainingController::class, 'removeEmployee'])->name('trainings.remove-employee');
        Route::delete('/trainings/{training}/facilitators/{facilitatorId}', [TrainingController::class, 'removeFacilitator'])->name('trainings.remove-facilitator');
        Route::get('/trainings/{training}/modules/create', [TrainingController::class, 'createModule'])->name('trainings.modules.create');
        Route::post('/trainings/{training}/modules', [TrainingController::class, 'storeModule'])->name('trainings.modules.store');
        Route::get('/trainings/{training}/modules/{module}/edit', [TrainingController::class, 'editModule'])->whereNumber('module')->name('trainings.modules.edit');
        Route::put('/trainings/{training}/modules/{module}', [TrainingController::class, 'updateModule'])->whereNumber('module')->name('trainings.modules.update');
        Route::post('/trainings/{training}/modules/reorder', [TrainingController::class, 'reorderModules'])->name('trainings.modules.reorder');
        Route::post('/trainings/{id}/restore', [TrainingController::class, 'restore'])->name('trainings.restore');
        
        // Enrollment management routes
        Route::get('/trainings/pending-enrollments', [TrainingController::class, 'pendingEnrollments'])->name('trainings.pending-enrollments');
        Route::post('/trainings/{training}/enrollments/{enrollment}/approve', [TrainingController::class, 'approveEnrollment'])->name('trainings.enrollments.approve');
        Route::post('/trainings/{training}/enrollments/{enrollment}/reject', [TrainingController::class, 'rejectEnrollment'])->name('trainings.enrollments.reject');
    });

    // Exam routes
    Route::middleware(['auth'])->group(function () {
        Route::get('/exams/{exam}/take', [ExamController::class, 'take'])->name('exams.take');
        Route::post('/exams/{exam}/submit', [ExamController::class, 'submit'])->name('exams.submit');
        Route::get('/exams/result/{attempt}', [ExamController::class, 'result'])->name('exams.result');
        Route::get('/exams/{exam}', [ExamController::class, 'show'])->name('exams.show');
        Route::middleware([\App\Http\Middleware\CheckRole::class.':hr_admin,hr_coordinator,hr_head'])->group(function () {
            Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
            Route::get('/trainings/{training}/exam/create', [ExamController::class, 'create'])->name('exams.create');
            Route::post('/trainings/{training}/exam', [ExamController::class, 'store'])->name('exams.store');
            Route::get('/exams/{exam}/edit', [ExamController::class, 'edit'])->name('exams.edit');
            Route::put('/exams/{exam}', [ExamController::class, 'update'])->name('exams.update');
            Route::delete('/exams/{exam}', [ExamController::class, 'destroy'])->name('exams.destroy');
            Route::post('/exams/{exam}/reset-attempts', [ExamController::class, 'resetAttempts'])->name('exams.reset-attempts');
            Route::get('/trainings/{training}/exam/import', [ExamController::class, 'importForm'])->name('exams.import.form');
            Route::post('/trainings/{training}/exam/import', [ExamController::class, 'importStore'])->name('exams.import.store');
            Route::post('/trainings/{training}/exam/import/preview', [ExamController::class, 'importPreview'])->name('exams.import.preview');
            Route::post('/trainings/{training}/exam/import/confirm', [ExamController::class, 'importConfirm'])->name('exams.import.confirm');
            Route::get('/exams/template/csv', [ExamController::class, 'downloadTemplate'])->name('exams.import.template');
            Route::get('/exams/template/xlsx', [ExamController::class, 'downloadTemplateXlsx'])->name('exams.import.template.xlsx');
            Route::post('/trainings/{training}/exam/generate-quiz', [ExamController::class, 'generateQuiz'])->name('exams.generate-quiz');
        });
    });

    // Certificates
    Route::get('/certificates', [App\Http\Controllers\CertificateController::class, 'index'])->name('certificates.index');
    Route::get('/certificates/{training}/view-pdf', [App\Http\Controllers\CertificateController::class, 'viewPdf'])->name('certificates.view-pdf');
    Route::get('/certificates/{training}/download-pdf', [App\Http\Controllers\CertificateController::class, 'generatePdf'])->name('certificates.download-pdf');
    Route::get('/certificates/{training}/html', [TrainingController::class, 'certificateShow'])->name('certificates.show');
    
    // HR Admin/Head/Coordinator can view any user's certificates
    Route::middleware(['auth', \App\Http\Middleware\CheckRole::class.':hr_admin,hr_head,hr_coordinator'])->group(function () {
        Route::get('/certificates/{user}/{training}/view-pdf', [App\Http\Controllers\CertificateController::class, 'viewPdfForUser'])->name('certificates.view-pdf-for-user');
        Route::get('/certificates/{user}/{training}/download-pdf', [App\Http\Controllers\CertificateController::class, 'generatePdfForUser'])->name('certificates.download-pdf-for-user');
    });

    // Dashboard route (needed for employee redirect)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // DEBUG ROUTE: View all enrollments for a user and training
    Route::get('/debug/enrollments/{user}/{training}', function($user, $training) {
        $enrollments = \App\Models\TrainingEnrollment::where('user_id', $user)
            ->where('training_id', $training)
            ->get();
        return response()->json($enrollments);
    });

    // DEBUG ROUTE: Check current user's enrollment status
    Route::get('/debug/my-enrollment/{training}', function($training) {
        if (!auth()->check()) {
            return response()->json(['error' => 'Not authenticated']);
        }
        
        $user = auth()->user();
        $enrollment = \App\Models\TrainingEnrollment::where('user_id', $user->id)
            ->where('training_id', $training)
            ->first();
            
        return response()->json([
            'user_id' => $user->id,
            'user_role' => $user->role,
            'training_id' => $training,
            'enrollment' => $enrollment,
            'is_hr_admin' => $user->isHrAdmin(),
            'is_hr_coordinator' => $user->isHrCoordinator(),
            'is_employee' => $user->isEmployee(),
        ]);
    });

    // Notification routes
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/mark-read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
});

require __DIR__.'/auth.php';
