<?php

use Illuminate\Support\Facades\Route;
use Modules\Courses\Http\Controllers\Frontend\CourseController;
use Modules\Courses\Http\Controllers\Frontend\CoursePaymentController;
use Modules\Courses\Http\Controllers\Backend\CourseController as AdminCourseController;
use Modules\Courses\Http\Controllers\Backend\LessonController as AdminLessonController;

/*
|--------------------------------------------------------------------------
| Courses Frontend Routes
|--------------------------------------------------------------------------
*/

Route::prefix('courses')->name('courses.')->group(function () {
    Route::get('/', [CourseController::class, 'index'])->name('index');
    Route::get('/{id}', [CourseController::class, 'show'])->name('show');
    Route::post('/{id}/enroll', [CourseController::class, 'enroll'])->name('enroll')->middleware('auth');
    // "Login to enroll": the auth middleware sends guests to login and brings them back to the course.
    Route::get('/{id}/login', fn ($id) => redirect()->route('courses.show', $id))->name('login')->middleware('auth');
    Route::get('/{courseId}/lesson/{lessonId}', [CourseController::class, 'lesson'])->name('lesson');
    Route::post('/{courseId}/lesson/{lessonId}/complete', [CourseController::class, 'toggleComplete'])->name('lesson.complete')->middleware('auth');
});

/*
| Course payment return from SSLCommerz. The POST callback must not start a session (see
| CoursePaymentController), so session, error-sharing and CSRF middleware are removed for it.
*/
Route::post('/course-payment/{outcome}', [CoursePaymentController::class, 'callback'])
    ->whereIn('outcome', ['success', 'fail', 'cancel'])
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
    ])
    ->name('courses.payment.callback');
Route::get('/course-payment/result', [CoursePaymentController::class, 'result'])
    ->middleware('auth')
    ->name('courses.payment.result');

Route::get('/my-courses', [CourseController::class, 'myCourses'])->name('courses.my-courses')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Courses Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('courses.admin.')->group(function () {
    Route::patch('courses/{course}/toggle-status', [AdminCourseController::class, 'toggleStatus'])->name('courses.toggle-status');
    Route::resource('courses', AdminCourseController::class);
    Route::resource('course-categories', \Modules\Courses\Http\Controllers\Backend\CategoryController::class)
        ->only(['index', 'store', 'edit', 'update', 'destroy'])
        ->parameters(['course-categories' => 'category'])
        ->names('categories');
    Route::get('course-enrollments', [\Modules\Courses\Http\Controllers\Backend\EnrollmentController::class, 'index'])
        ->name('enrollments.index');
    Route::resource('courses.lessons', AdminLessonController::class)->only(['store', 'edit', 'update', 'destroy']);
});
