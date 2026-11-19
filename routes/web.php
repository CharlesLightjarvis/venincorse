<?php

use App\Enums\PermissionEnum;
use App\Http\Controllers\CourseCatalogController;
use App\Http\Controllers\CourseCohortCancellationController;
use App\Http\Controllers\CourseCohortController;
use App\Http\Controllers\CourseCohortScheduleController;
use App\Http\Controllers\CourseEnrollmentCancellationController;
use App\Http\Controllers\CourseEnrollmentController;
use App\Http\Controllers\CourseEnrollmentManagementController;
use App\Http\Controllers\CourseInstallmentCheckoutController;
use App\Http\Controllers\CourseInstallmentRetryController;
use App\Http\Controllers\CourseManualController;
use App\Http\Controllers\CourseManualVisibilityController;
use App\Http\Controllers\CourseReceiptController;
use App\Http\Controllers\CourseSessionAttendanceController;
use App\Http\Controllers\CourseSessionController;
use App\Http\Controllers\CourseSessionNotesController;
use App\Http\Controllers\ExamCohortCancellationController;
use App\Http\Controllers\ExamCohortController;
use App\Http\Controllers\ExamCohortScheduleController;
use App\Http\Controllers\ExamEnrollmentCancellationController;
use App\Http\Controllers\ExamEnrollmentController;
use App\Http\Controllers\ExamManualController;
use App\Http\Controllers\ExamReceiptController;
use App\Http\Controllers\ExamSessionController;
use App\Http\Controllers\ManualCourseEnrollmentController;
use App\Http\Controllers\ManualExamEnrollmentController;
use App\Http\Controllers\ManualWorkshopEnrollmentController;
use App\Http\Controllers\TrialAvailabilityController;
use App\Http\Controllers\TrialCancellationController;
use App\Http\Controllers\TrialCheckoutController;
use App\Http\Controllers\TrialManagementController;
use App\Http\Controllers\TrialOutcomeController;
use App\Http\Controllers\TrialPaymentReviewController;
use App\Http\Controllers\TrialRebookOfferController;
use App\Http\Controllers\TrialRescheduleController;
use App\Http\Controllers\TrialReservationController;
use App\Http\Controllers\TrialStudentCancellationController;
use App\Http\Controllers\WorkshopCohortCancellationController;
use App\Http\Controllers\WorkshopCohortController;
use App\Http\Controllers\WorkshopEnrollmentCancellationController;
use App\Http\Controllers\WorkshopEnrollmentController;
use App\Http\Controllers\WorkshopManualController;
use App\Http\Controllers\WorkshopReceiptController;
use App\Http\Controllers\WorkshopSessionController;
use App\Http\Middleware\ScopeIdempotencyKey;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'home/index')->name('home');

Route::inertia('courses', 'courses/index')->name('courses');

Route::get('courses/{slug}', [CourseCatalogController::class, 'show'])->name('courses.show');

Route::inertia('exams', 'home/exams')->name('exams');

Route::inertia('workshops', 'home/workshops')->name('workshops');

Route::inertia('workshops/{slug}', 'workshops/workshop-detail')->name('workshops.show');

Route::inertia('manuels', 'textbooks/index')->name('textbooks');

Route::inertia('pricing', 'home/pricing')->name('pricing');

Route::inertia('level-test', 'level-test/index')->name('level-test');

Route::redirect('trial', '/trial-reservations/create')->name('trial');
Route::inertia('demo/trial', 'booking/index')->name('demo.trial');
Route::get('trial-reservations/create', [TrialReservationController::class, 'create'])->middleware('throttle:60,1')->name('trial-reservations.create');

Route::get('course-enrollments/create', [CourseEnrollmentController::class, 'create'])->middleware('throttle:60,1')->name('course-enrollments.create');
Route::get('exam-enrollments/create', [ExamEnrollmentController::class, 'create'])->middleware('throttle:60,1')->name('exam-enrollments.create');
Route::get('workshop-enrollments/create', [WorkshopEnrollmentController::class, 'create'])->middleware('throttle:60,1')->name('workshop-enrollments.create');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('exam-enrollments/prepare', [ExamEnrollmentController::class, 'create'])
        ->middleware(['can:'.PermissionEnum::EnrollInExams->value, 'throttle:60,1'])->name('exam-enrollments.prepare');
    Route::post('exam-enrollments', [ExamEnrollmentController::class, 'store'])
        ->middleware(['can:'.PermissionEnum::EnrollInExams->value, 'throttle:10,1'])->name('exam-enrollments.store');
    Route::get('exam-enrollments', [ExamEnrollmentController::class, 'index'])
        ->middleware(['can:'.PermissionEnum::ViewOwnExams->value, 'throttle:60,1'])->name('exam-enrollments.index');
    Route::get('exam-enrollments/{enrollment}', [ExamEnrollmentController::class, 'show'])
        ->middleware(['can:'.PermissionEnum::ViewOwnExams->value, 'throttle:60,1'])->name('exam-enrollments.show');
    Route::post('exam-enrollments/{enrollment}/checkout', [ExamEnrollmentController::class, 'checkout'])
        ->middleware(['can:'.PermissionEnum::EnrollInExams->value, 'throttle:10,1'])->name('exam-enrollments.checkout');
    Route::get('exam-enrollments/{enrollment}/receipt', [ExamReceiptController::class, 'show'])
        ->middleware(['can:'.PermissionEnum::ViewOwnExams->value, 'throttle:60,1'])->name('exam-receipts.show');
    Route::get('exam-enrollments/{enrollment}/manuals/{manual}', [ExamManualController::class, 'show'])
        ->middleware(['can:'.PermissionEnum::ViewOwnExams->value, 'throttle:60,1'])->name('exam-manuals.show');
    Route::prefix('teaching')->middleware('can:'.PermissionEnum::ManageExams->value)->group(function (): void {
        Route::get('exam-manuals', [ExamManualController::class, 'index'])->name('exam-manual-management.index');
        Route::post('exam-manuals', [ExamManualController::class, 'store'])->middleware('throttle:20,1')->name('exam-manual-management.store');
        Route::resource('exam-cohorts', ExamCohortController::class)
            ->parameters(['exam-cohorts' => 'cohort'])
            ->except(['edit']);
        Route::post('exam-cohorts/{cohort}/cancellation', [ExamCohortCancellationController::class, 'store'])
            ->middleware('throttle:10,1')->name('exam-cohort-cancellations.store');
        Route::put('exam-cohorts/{cohort}/schedule', [ExamCohortScheduleController::class, 'update'])->name('exam-cohort-schedules.update');
        Route::post('exam-enrollments', [ManualExamEnrollmentController::class, 'store'])
            ->middleware('throttle:30,1')->name('manual-exam-enrollments.store');
        Route::put('exam-sessions/{session}', [ExamSessionController::class, 'update'])->name('exam-sessions.update');
        Route::put('exam-sessions/{session}/notes', [ExamSessionController::class, 'updateNotes'])->name('exam-sessions.notes.update');
        Route::put('exam-sessions/{session}/attendance', [ExamSessionController::class, 'updateAttendance'])->name('exam-sessions.attendance.update');
        Route::post('exam-enrollments/{enrollment}/cancellation', [ExamEnrollmentCancellationController::class, 'store'])
            ->middleware('throttle:10,1')->name('exam-enrollment-cancellations.store');
    });
    Route::get('workshop-enrollments/prepare', [WorkshopEnrollmentController::class, 'create'])
        ->middleware(['can:'.PermissionEnum::EnrollInWorkshops->value, 'throttle:60,1'])->name('workshop-enrollments.prepare');
    Route::post('workshop-enrollments', [WorkshopEnrollmentController::class, 'store'])
        ->middleware(['can:'.PermissionEnum::EnrollInWorkshops->value, 'throttle:10,1'])->name('workshop-enrollments.store');
    Route::get('workshop-enrollments', [WorkshopEnrollmentController::class, 'index'])
        ->middleware(['can:'.PermissionEnum::ViewOwnWorkshops->value, 'throttle:60,1'])->name('workshop-enrollments.index');
    Route::get('workshop-enrollments/{enrollment}', [WorkshopEnrollmentController::class, 'show'])
        ->middleware(['can:'.PermissionEnum::ViewOwnWorkshops->value, 'throttle:60,1'])->name('workshop-enrollments.show');
    Route::post('workshop-enrollments/{enrollment}/checkout', [WorkshopEnrollmentController::class, 'checkout'])
        ->middleware(['can:'.PermissionEnum::EnrollInWorkshops->value, 'throttle:10,1'])->name('workshop-enrollments.checkout');
    Route::get('workshop-enrollments/{enrollment}/receipt', [WorkshopReceiptController::class, 'show'])
        ->middleware(['can:'.PermissionEnum::ViewOwnWorkshops->value, 'throttle:60,1'])->name('workshop-receipts.show');
    Route::get('workshop-enrollments/{enrollment}/manuals/{manual}', [WorkshopManualController::class, 'show'])
        ->middleware(['can:'.PermissionEnum::ViewOwnWorkshops->value, 'throttle:60,1'])->name('workshop-manuals.show');
    Route::prefix('teaching')->middleware('can:'.PermissionEnum::ManageWorkshops->value)->group(function (): void {
        Route::get('workshop-manuals', [WorkshopManualController::class, 'index'])->name('workshop-manual-management.index');
        Route::post('workshop-manuals', [WorkshopManualController::class, 'store'])->middleware('throttle:20,1')->name('workshop-manual-management.store');
        Route::resource('workshop-cohorts', WorkshopCohortController::class)
            ->parameters(['workshop-cohorts' => 'cohort'])
            ->except(['edit']);
        Route::post('workshop-cohorts/{cohort}/cancellation', [WorkshopCohortCancellationController::class, 'store'])
            ->middleware('throttle:10,1')->name('workshop-cohort-cancellations.store');
        Route::post('workshop-enrollments', [ManualWorkshopEnrollmentController::class, 'store'])
            ->middleware('throttle:30,1')->name('manual-workshop-enrollments.store');
        Route::put('workshop-sessions/{session}', [WorkshopSessionController::class, 'update'])->name('workshop-sessions.update');
        Route::put('workshop-sessions/{session}/notes', [WorkshopSessionController::class, 'updateNotes'])->name('workshop-sessions.notes.update');
        Route::put('workshop-sessions/{session}/attendance', [WorkshopSessionController::class, 'updateAttendance'])->name('workshop-sessions.attendance.update');
        Route::post('workshop-enrollments/{enrollment}/cancellation', [WorkshopEnrollmentCancellationController::class, 'store'])
            ->middleware('throttle:10,1')->name('workshop-enrollment-cancellations.store');
    });
    Route::get('course-enrollments/prepare', [CourseEnrollmentController::class, 'create'])
        ->middleware(['can:'.PermissionEnum::EnrollInCourses->value, 'throttle:60,1'])->name('course-enrollments.prepare');
    Route::post('course-enrollments', [CourseEnrollmentController::class, 'store'])
        ->middleware(['can:'.PermissionEnum::EnrollInCourses->value, 'throttle:10,1'])->name('course-enrollments.store');
    Route::get('course-enrollments', [CourseEnrollmentController::class, 'index'])
        ->middleware(['can:'.PermissionEnum::ViewOwnCourses->value, 'throttle:60,1'])->name('course-enrollments.index');
    Route::get('course-enrollments/{enrollment}', [CourseEnrollmentController::class, 'show'])
        ->middleware(['can:'.PermissionEnum::ViewOwnCourses->value, 'throttle:60,1'])->name('course-enrollments.show');
    Route::get('course-enrollments/{enrollment}/manuals/{manual}', [CourseManualController::class, 'show'])
        ->middleware(['can:'.PermissionEnum::ViewOwnCourses->value, 'throttle:60,1'])->name('course-manuals.show');
    Route::get('course-enrollments/{enrollment}/receipt', [CourseReceiptController::class, 'show'])
        ->middleware(['can:'.PermissionEnum::ViewOwnCourses->value, 'throttle:60,1'])->name('course-receipts.show');
    Route::get('course-enrollments/{enrollment}/installments/{installment}/receipt', [CourseReceiptController::class, 'installment'])
        ->middleware(['can:'.PermissionEnum::ViewOwnCourses->value, 'throttle:60,1'])->name('course-receipts.installment');
    Route::post('course-enrollments/{enrollment}/checkout', [CourseEnrollmentController::class, 'checkout'])
        ->middleware(['can:'.PermissionEnum::EnrollInCourses->value, 'throttle:10,1'])->name('course-enrollments.checkout');
    Route::post('course-installments/{installment}/checkout', [CourseInstallmentCheckoutController::class, 'store'])
        ->middleware(['can:'.PermissionEnum::ViewOwnCourses->value, 'throttle:10,1'])->name('course-installments.checkout');
    Route::get('trial-reservations/prepare', [TrialReservationController::class, 'create'])
        ->middleware(['can:'.PermissionEnum::ReserveTrial->value, 'throttle:60,1'])->name('trial-reservations.prepare');
    Route::post('trial-reservations', [TrialReservationController::class, 'store'])
        ->middleware(['can:'.PermissionEnum::ReserveTrial->value, 'throttle:10,1', ScopeIdempotencyKey::class])->name('trial-reservations.store');
    Route::get('trial-reservations', [TrialReservationController::class, 'index'])
        ->middleware(['can:'.PermissionEnum::ViewOwnTrials->value, 'throttle:60,1'])->name('trial-reservations.index');
    Route::get('trial-reservations/{reservation}/reschedule', [TrialRescheduleController::class, 'create'])
        ->name('trial-reschedules.create');
    Route::post('trial-reservations/{reservation}/reschedule', [TrialRescheduleController::class, 'store'])
        ->middleware('throttle:10,1')->name('trial-reschedules.store');
    Route::post('trial-reservations/{reservation}/cancellation', [TrialStudentCancellationController::class, 'store'])
        ->middleware('throttle:10,1')->name('trial-student-cancellations.store');
    Route::post('trial-reservations/{reservation}/checkout', [TrialCheckoutController::class, 'store'])
        ->middleware(['can:checkout,reservation', 'throttle:10,1', ScopeIdempotencyKey::class])->name('trial-checkout.store');
    Route::get('teaching/trial-reservations', [TrialManagementController::class, 'index'])
        ->middleware('can:'.PermissionEnum::ViewAllTrials->value)->name('trial-management.index');
    Route::get('teaching/trial-reservations/{reservation}', [TrialManagementController::class, 'show'])
        ->middleware('can:'.PermissionEnum::ViewAllTrials->value)->name('trial-management.show');
    Route::patch('teaching/trial-reservations/{reservation}', [TrialManagementController::class, 'update'])
        ->middleware('can:update,reservation')->name('trial-management.update');
    Route::post('teaching/trial-reservations/{reservation}/cancellation', [TrialCancellationController::class, 'store'])
        ->middleware(['can:update,reservation', 'throttle:10,1'])->name('trial-cancellations.store');
    Route::put('teaching/trial-reservations/{reservation}/outcome', [TrialOutcomeController::class, 'update'])
        ->middleware('can:update,reservation')->name('trial-outcomes.update');
    Route::post('teaching/trial-reservations/{reservation}/rebook-offer', [TrialRebookOfferController::class, 'store'])
        ->middleware('can:update,reservation')->name('trial-rebook-offers.store');
    Route::put('teaching/trial-reservations/{reservation}/payment-review', [TrialPaymentReviewController::class, 'update'])
        ->middleware(['can:update,reservation', 'throttle:10,1'])->name('trial-payment-reviews.update');
    Route::prefix('teaching')->middleware('can:'.PermissionEnum::ManageCourses->value)->group(function (): void {
        Route::get('course-manuals', [CourseManualController::class, 'index'])->name('course-manual-management.index');
        Route::post('course-manuals', [CourseManualController::class, 'store'])->middleware('throttle:20,1')->name('course-manual-management.store');
        Route::put('course-cohorts/{cohort}/manual-visibility', [CourseManualVisibilityController::class, 'update'])->name('course-manual-visibility.update');
        Route::resource('course-cohorts', CourseCohortController::class)
            ->parameters(['course-cohorts' => 'cohort'])
            ->except(['edit']);
        Route::put('course-sessions/{session}', [CourseSessionController::class, 'update'])
            ->name('course-sessions.update');
        Route::put('course-sessions/{session}/attendance', [CourseSessionAttendanceController::class, 'update'])
            ->name('course-sessions.attendance.update');
        Route::put('course-sessions/{session}/notes', [CourseSessionNotesController::class, 'update'])
            ->name('course-sessions.notes.update');
        Route::put('course-cohorts/{cohort}/schedule', [CourseCohortScheduleController::class, 'update'])
            ->name('course-cohort-schedules.update');
        Route::post('course-cohorts/{cohort}/cancellation', [CourseCohortCancellationController::class, 'store'])
            ->middleware('throttle:10,1')->name('course-cohort-cancellations.store');
        Route::post('course-installments/{installment}/retry', [CourseInstallmentRetryController::class, 'store'])
            ->middleware('throttle:10,1')->name('course-installments.retry');
        Route::get('course-enrollments', [CourseEnrollmentManagementController::class, 'index'])
            ->name('course-enrollment-management.index');
        Route::post('course-enrollments', [ManualCourseEnrollmentController::class, 'store'])
            ->middleware('throttle:30,1')->name('manual-course-enrollments.store');
        Route::patch('course-enrollments/{enrollment}', [CourseEnrollmentManagementController::class, 'update'])
            ->name('course-enrollment-management.update');
        Route::post('course-enrollments/{enrollment}/cancellation', [CourseEnrollmentCancellationController::class, 'store'])
            ->middleware('throttle:10,1')->name('course-enrollment-cancellations.store');
    });
    Route::get('teaching/trial-availability', [TrialAvailabilityController::class, 'edit'])
        ->middleware('can:'.PermissionEnum::ManageAvailability->value)->name('trial-availability.edit');
    Route::put('teaching/trial-availability', [TrialAvailabilityController::class, 'update'])
        ->middleware('can:'.PermissionEnum::ManageAvailability->value)->name('trial-availability.update');
});

Route::inertia('booking/manage', 'booking/manage')->name('booking.manage');

Route::inertia('booking/teacher', 'booking/teacher')->name('booking.teacher');

Route::inertia('booking/course', 'booking/course')->name('booking.course');

Route::inertia('booking/course/manage', 'booking/course-manage')->name('booking.course-manage');

Route::inertia('booking/workshop', 'booking/workshop')->name('booking.workshop');

Route::inertia('booking/workshop/manage', 'booking/workshop-manage')->name('booking.workshop-manage');

Route::inertia('booking/exam', 'booking/exam')->name('booking.exam');

Route::inertia('booking/exam/manage', 'booking/exam-manage')->name('booking.exam-manage');

Route::inertia('about', 'home/about')->name('about');

Route::inertia('partenaires', 'home/partners')->name('partners');

Route::inertia('partenaires/demande', 'home/partner-request')->name('partners.request');

Route::inertia('contact', 'home/contact')->name('contact');

Route::inertia('mentions-legales', 'home/legal/notice')->name('legal.notice');
Route::inertia('cgu', 'home/legal/terms')->name('legal.terms');
Route::inertia('cgv', 'home/legal/sales')->name('legal.sales');
Route::inertia('confidentialite', 'home/legal/privacy')->name('legal.privacy');

Route::inertia('blog', 'blog/index')->name('blog');
Route::inertia('blog/{slug}', 'blog/article')->name('blog.article');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [TrialReservationController::class, 'dashboard'])->middleware('throttle:60,1')->name('dashboard');
});

require __DIR__.'/settings.php';
