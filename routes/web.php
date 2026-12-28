<?php

use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginEmailController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CertificateNameController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrolmentController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\QuizAttemptController;
use App\Http\Controllers\VerifyCertificateController;
use App\Http\Middleware\EnsureCourseAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', [CourseController::class, 'home'])->name('home');
Route::get('courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('courses/{course:slug}', [CourseController::class, 'show'])->name('courses.show');

Route::middleware('throttle:30,1')->group(function () {
    Route::get('verify', [VerifyCertificateController::class, 'index'])->name('verify.index');
    Route::get('verify/{code}', [VerifyCertificateController::class, 'show'])->name('verify.show');
});

Route::middleware(['guest', 'throttle:20,1'])->group(function () {
    Route::get('auth/google', [GoogleLoginController::class, 'redirect'])->name('google.redirect');
    Route::get('auth/google/callback', [GoogleLoginController::class, 'callback'])->name('google.callback');
});

Route::post('login/email', LoginEmailController::class)->middleware(['guest', 'throttle:login-email'])->name('login.email');

Route::get('invitation/{user}', InvitationController::class)->middleware('throttle:20,1')->name('invitation');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('courses/{course:slug}/enrol', [EnrolmentController::class, 'create'])->name('courses.enrol');
    Route::post('courses/{course:slug}/enrol', [EnrolmentController::class, 'store'])->name('courses.enrol.store');

    Route::get('courses/{course:slug}/payment', [PaymentController::class, 'show'])->name('courses.payment');
    Route::post('courses/{course:slug}/payment', [PaymentController::class, 'store'])->middleware('throttle:10,1')->name('courses.payment.store');
    Route::delete('courses/{course:slug}/payment', [PaymentController::class, 'destroy'])->name('courses.payment.destroy');
    Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');

    Route::get('certificates', [CertificateController::class, 'index'])->name('certificates.index');
    Route::post('enrolments/{enrolment}/certificate', [CertificateController::class, 'store'])->name('certificates.store');
    Route::put('certificate-name', [CertificateNameController::class, 'update'])->middleware('throttle:10,1')->name('certificate-name.update');
    Route::delete('certificate-name', [CertificateNameController::class, 'destroy'])->name('certificate-name.destroy');
    Route::get('certificates/{certificate}', [CertificateController::class, 'show'])->middleware('throttle:30,1')->name('certificates.show');
    Route::get('courses/{course:slug}/certificate-preview', [CertificateController::class, 'previewCourse'])->name('courses.certificate-preview');
    Route::get('certificate-templates/{template}/preview', [CertificateController::class, 'previewTemplate'])->name('certificate-templates.preview');

    Route::prefix('learn/{course:slug}')
        ->name('learn.')
        ->middleware(EnsureCourseAccess::class)
        ->scopeBindings()
        ->group(function () {
            Route::get('/', [LearnController::class, 'index'])->name('index');
            Route::get('topics/{section}', [LearnController::class, 'topic'])->whereNumber('section')->name('topic');
            Route::get('{activity}', [LearnController::class, 'show'])->whereNumber('activity')->name('show');
            Route::get('{activity}/file', [LearnController::class, 'file'])->whereNumber('activity')->name('file');
            Route::post('{activity}/complete', [LearnController::class, 'complete'])->whereNumber('activity')->name('complete');

            Route::prefix('{activity}/attempts')
                ->whereNumber(['activity', 'attempt'])
                ->name('attempts.')
                ->group(function () {
                    Route::post('/', [QuizAttemptController::class, 'store'])->name('store');
                    Route::get('{attempt}', [QuizAttemptController::class, 'show'])->name('show');
                    Route::put('{attempt}', [QuizAttemptController::class, 'update'])->name('update');
                    Route::post('{attempt}/submit', [QuizAttemptController::class, 'submit'])->name('submit');
                });
        });
});

require __DIR__.'/settings.php';
