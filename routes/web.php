<?php

use App\Http\Controllers\Admin\StaffAccountController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\Staff\CourseToolsController;
use App\Http\Controllers\Staff\LearningManagementController;
use App\Http\Controllers\Staff\QuestionBankController;
use App\Http\Controllers\StaffDashboardController;
use App\Http\Controllers\Student\AssessmentController;
use App\Http\Controllers\Student\CertificateController;
use App\Http\Controllers\Student\CourseEngagementController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{course:slug}', [CourseController::class, 'show'])->name('courses.show');

Route::redirect('/admin/login', '/login')->name('admin.login');
Route::redirect('/staff/login', '/login')->name('staff.login');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:4,1')->name('register.store');
});

Route::middleware(['auth', 'student.active'])->prefix('learn')->name('student.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/courses/{course:slug}/enroll', [CourseController::class, 'enroll'])->name('courses.enroll');
    Route::get('/courses/{course:slug}', [CourseController::class, 'enrolled'])->name('courses.show');
    Route::get('/courses/{course:slug}/lessons/{lesson}', [LessonController::class, 'show'])->name('lessons.show');
    Route::post('/courses/{course:slug}/lessons/{lesson}/complete', [LessonController::class, 'complete'])->name('lessons.complete');
    Route::get('/courses/{course:slug}/lessons/{lesson}/resources/{resource}', [CourseEngagementController::class, 'downloadResource'])->name('resources.download');
    Route::get('/courses/{course:slug}/assignments/{assignment}', [CourseEngagementController::class, 'assignment'])->name('assignments.show');
    Route::post('/courses/{course:slug}/assignments/{assignment}', [CourseEngagementController::class, 'submitAssignment'])->name('assignments.submit');
    Route::get('/courses/{course:slug}/assignments/{assignment}/submission-file', [CourseEngagementController::class, 'downloadSubmission'])->name('assignments.submissions.download');
    Route::post('/courses/{course:slug}/discussions', [CourseEngagementController::class, 'startDiscussion'])->name('discussions.store');
    Route::post('/courses/{course:slug}/discussions/{discussion}/replies', [CourseEngagementController::class, 'reply'])->name('discussions.replies.store');
    Route::get('/courses/{course:slug}/assessments/{assessment}', [AssessmentController::class, 'show'])->name('assessments.show');
    Route::get('/courses/{course:slug}/certificate', [CertificateController::class, 'show'])->name('courses.certificate');
    Route::post('/courses/{course:slug}/assessments/{assessment}/start', [AssessmentController::class, 'start'])->name('assessments.start');
    Route::get('/attempts', [AssessmentController::class, 'history'])->name('assessments.history');
    Route::get('/attempts/{attempt}', [AssessmentController::class, 'attempt'])->name('assessments.attempt');
    Route::post('/attempts/{attempt}', [AssessmentController::class, 'submit'])->name('assessments.submit');
    Route::get('/attempts/{attempt}/result', [AssessmentController::class, 'result'])->name('assessments.result');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/staff', [StaffAccountController::class, 'index'])->name('staff.index');
    Route::get('/staff/create', [StaffAccountController::class, 'create'])->name('staff.create');
    Route::post('/staff', [StaffAccountController::class, 'store'])->name('staff.store');
});

Route::middleware(['auth', 'role:staff,admin'])->prefix('staff')->name('staff.')->group(function (): void {
    Route::get('/', StaffDashboardController::class)->name('dashboard');
    Route::get('/courses/create', [LearningManagementController::class, 'createCourse'])->name('courses.create');
    Route::post('/courses', [LearningManagementController::class, 'storeCourse'])->name('courses.store');
    Route::get('/courses/{course}/edit', [LearningManagementController::class, 'editCourse'])->name('courses.edit');
    Route::put('/courses/{course}', [LearningManagementController::class, 'updateCourse'])->name('courses.update');
    Route::post('/courses/{course}/modules', [LearningManagementController::class, 'storeModule'])->name('courses.modules.store');
    Route::post('/courses/{course}/modules/{module}/lessons', [LearningManagementController::class, 'storeLesson'])->name('courses.lessons.store');
    Route::post('/courses/{course}/lessons/{lesson}/resources', [CourseToolsController::class, 'storeResource'])->name('courses.resources.store');
    Route::post('/courses/{course}/sessions', [CourseToolsController::class, 'storeSession'])->name('courses.sessions.store');
    Route::post('/courses/{course}/assignments', [CourseToolsController::class, 'storeAssignment'])->name('courses.assignments.store');
    Route::post('/courses/{course}/discussions/{discussion}/replies', [CourseToolsController::class, 'replyToDiscussion'])->name('courses.discussions.replies.store');
    Route::post('/courses/{course}/announcements', [LearningManagementController::class, 'storeAnnouncement'])->name('courses.announcements.store');
    Route::get('/questions', [QuestionBankController::class, 'index'])->name('questions.index');
    Route::post('/questions', [QuestionBankController::class, 'store'])->name('questions.store');
    Route::post('/questions/import/preview', [QuestionBankController::class, 'previewPdfImport'])->name('questions.import.preview');
    Route::post('/questions/import', [QuestionBankController::class, 'storePdfImport'])->name('questions.import.store');
    Route::get('/questions/{question}/edit', [QuestionBankController::class, 'edit'])->name('questions.edit');
    Route::put('/questions/{question}', [QuestionBankController::class, 'update'])->name('questions.update');
    Route::delete('/questions/{question}', [QuestionBankController::class, 'destroy'])->name('questions.destroy');
    Route::get('/assessments', [LearningManagementController::class, 'assessments'])->name('assessments.index');
    Route::get('/assessments/create', [LearningManagementController::class, 'createAssessment'])->name('assessments.create');
    Route::post('/assessments', [LearningManagementController::class, 'storeAssessment'])->name('assessments.store');
    Route::get('/assessments/{assessment}/edit', [LearningManagementController::class, 'editAssessment'])->name('assessments.edit');
    Route::put('/assessments/{assessment}', [LearningManagementController::class, 'updateAssessment'])->name('assessments.update');
    Route::get('/results', [LearningManagementController::class, 'results'])->name('results.index');
    Route::get('/assignments', [CourseToolsController::class, 'reviewQueue'])->name('assignments.index');
    Route::get('/assignments/{assignment}/submissions', [CourseToolsController::class, 'reviewAssignment'])->name('assignments.review');
    Route::get('/assignments/{assignment}/submissions/{submission}/file', [CourseToolsController::class, 'downloadSubmission'])->name('assignments.submissions.download');
    Route::post('/assignments/{assignment}/submissions/{submission}/grade', [CourseToolsController::class, 'gradeSubmission'])->name('assignments.submissions.grade');
    Route::get('/grading', [LearningManagementController::class, 'gradingQueue'])->name('grading.index');
    Route::post('/grading/{attempt}', [LearningManagementController::class, 'gradeAttempt'])->name('grading.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
