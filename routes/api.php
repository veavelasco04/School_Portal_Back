<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Attendance\AttendanceSessionController;
use App\Http\Controllers\Core\AcademicYearController;
use App\Http\Controllers\Core\GuardianController;
use App\Http\Controllers\Core\ProgramController;
use App\Http\Controllers\Core\StaffController;
use App\Http\Controllers\Core\StudentController;
use App\Http\Controllers\Core\StudentPortalController;
use App\Http\Controllers\Core\SubjectController;
use App\Http\Controllers\Core\TermController;
use App\Http\Controllers\Grading\GradeController;
use App\Http\Controllers\Grading\GradingPeriodController;
use App\Http\Controllers\Library\AuthorController;
use App\Http\Controllers\Library\BookController;
use App\Http\Controllers\Library\BookCopyController;
use App\Http\Controllers\Library\CategoryController;
use App\Http\Controllers\Library\FineController;
use App\Http\Controllers\Library\LoanController;
use App\Http\Controllers\Library\ReservationController;
use App\Http\Controllers\Registration\EnrollmentController;
use App\Http\Controllers\Registration\ScheduleController;
use App\Http\Controllers\Registration\SectionController;
use App\Http\Controllers\Registration\SectionSubjectController;
use Illuminate\Support\Facades\Route;

// Public: the only route that needs no token. At most 5 attempts per minute.
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Everything below needs a valid token.
Route::middleware('auth:sanctum')->group(function () {

    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);

    /* ================================ CORE ================================ */

    // Reference data: any logged-in user can read it.
    Route::apiResource('programs', ProgramController::class)->only(['index', 'show']);
    Route::apiResource('subjects', SubjectController::class)->only(['index', 'show']);
    Route::get('academic-years', [AcademicYearController::class, 'index']);
    Route::get('academic-years/{academicYear}', [AcademicYearController::class, 'show']);
    Route::get('academic-years/{academicYear}/terms', [TermController::class, 'index']);
    Route::get('terms/{term}', [TermController::class, 'show']);

    // Programs and subjects: changes need subjects.manage.
    Route::middleware('permission:subjects.manage')->group(function () {
        Route::apiResource('programs', ProgramController::class)->except(['index', 'show']);
        Route::apiResource('subjects', SubjectController::class)->except(['index', 'show']);
    });

    // The school calendar: academic years, terms, grading periods.
    Route::middleware('permission:academic.manage')->group(function () {
        Route::post('academic-years', [AcademicYearController::class, 'store']);
        Route::put('academic-years/{academicYear}', [AcademicYearController::class, 'update']);
        Route::delete('academic-years/{academicYear}', [AcademicYearController::class, 'destroy']);
        Route::post('academic-years/{academicYear}/set-current', [AcademicYearController::class, 'setCurrent']);

        Route::post('academic-years/{academicYear}/terms', [TermController::class, 'store']);
        Route::put('terms/{term}', [TermController::class, 'update']);
        Route::delete('terms/{term}', [TermController::class, 'destroy']);

        Route::post('terms/{term}/grading-periods', [GradingPeriodController::class, 'store']);
        Route::put('grading-periods/{gradingPeriod}', [GradingPeriodController::class, 'update']);
        Route::delete('grading-periods/{gradingPeriod}', [GradingPeriodController::class, 'destroy']);
        Route::post('grading-periods/{gradingPeriod}/lock', [GradingPeriodController::class, 'lock']);
        Route::post('grading-periods/{gradingPeriod}/unlock', [GradingPeriodController::class, 'unlock']);
    });

    // Students and their guardians.
    Route::middleware('permission:students.manage')->group(function () {
        Route::apiResource('students', StudentController::class);
        Route::apiResource('guardians', GuardianController::class);
        Route::post('students/{student}/guardians', [GuardianController::class, 'attach']);
        Route::delete('students/{student}/guardians/{guardian}', [GuardianController::class, 'detach']);
    });

    // Staff accounts.
    Route::middleware('permission:staff.manage')->group(function () {
        Route::apiResource('staff', StaffController::class);
    });

    // A student's own records. These take no id, so students only ever see their own.
    Route::get('me/attendance', [StudentPortalController::class, 'attendance'])
        ->middleware('permission:attendance.view-own');
    Route::get('me/grades', [StudentPortalController::class, 'grades'])
        ->middleware('permission:grades.view-own');

    /* ============================= REGISTRATION ============================ */

    // Viewing sections and their classes: teachers and registrars ("a|b" means either permission).
    Route::middleware('permission:sections.view|sections.manage')->group(function () {
        Route::apiResource('sections', SectionController::class)->only(['index', 'show']);
        Route::get('sections/{section}/subjects', [SectionSubjectController::class, 'index']);
        Route::get('section-subjects/{sectionSubject}', [SectionSubjectController::class, 'show']);
        Route::get('section-subjects/{sectionSubject}/schedules', [ScheduleController::class, 'index']);
    });

    // Changing sections, their classes, and schedules.
    Route::middleware('permission:sections.manage')->group(function () {
        Route::apiResource('sections', SectionController::class)->except(['index', 'show']);
        Route::post('sections/{section}/subjects', [SectionSubjectController::class, 'store']);
        Route::put('section-subjects/{sectionSubject}', [SectionSubjectController::class, 'update']);
        Route::delete('section-subjects/{sectionSubject}', [SectionSubjectController::class, 'destroy']);
        Route::post('section-subjects/{sectionSubject}/schedules', [ScheduleController::class, 'store']);
        Route::put('schedules/{schedule}', [ScheduleController::class, 'update']);
        Route::delete('schedules/{schedule}', [ScheduleController::class, 'destroy']);
    });

    Route::middleware('permission:enrollments.manage')->group(function () {
        Route::get('enrollments', [EnrollmentController::class, 'index']);
        Route::post('enrollments', [EnrollmentController::class, 'store']);
        Route::post('enrollments/{enrollment}/drop', [EnrollmentController::class, 'drop']);
        Route::post('enrollments/{enrollment}/transfer', [EnrollmentController::class, 'transfer']);
    });

    /* ============================== ATTENDANCE ============================= */

    // Viewing: teachers (their own classes) and registrars (any class).
    Route::middleware('permission:attendance.take|attendance.view')->group(function () {
        Route::get('section-subjects/{sectionSubject}/attendance-sessions', [AttendanceSessionController::class, 'index']);
        Route::get('section-subjects/{sectionSubject}/attendance-summary/{student}', [AttendanceSessionController::class, 'summary']);
        Route::get('attendance-sessions/{attendanceSession}', [AttendanceSessionController::class, 'show']);
    });

    // Taking attendance: teachers only.
    Route::middleware('permission:attendance.take')->group(function () {
        Route::post('section-subjects/{sectionSubject}/attendance-sessions', [AttendanceSessionController::class, 'store']);
        Route::put('attendance-sessions/{attendanceSession}/records', [AttendanceSessionController::class, 'mark']);
        Route::post('attendance-sessions/{attendanceSession}/close', [AttendanceSessionController::class, 'close']);
    });

    /* =============================== GRADING =============================== */

    Route::get('terms/{term}/grading-periods', [GradingPeriodController::class, 'index'])
        ->middleware('permission:grades.encode|grades.view|academic.manage');

    // The grade sheet: teachers (their own classes) and registrars (any class).
    Route::get('section-subjects/{sectionSubject}/grades', [GradeController::class, 'sheet'])
        ->middleware('permission:grades.encode|grades.view');

    // Entering and handing in grades: teachers only.
    Route::middleware('permission:grades.encode')->group(function () {
        Route::put('section-subjects/{sectionSubject}/grades', [GradeController::class, 'save']);
        Route::post('section-subjects/{sectionSubject}/grades/submit', [GradeController::class, 'submit']);
    });

    // Approving grades: registrars.
    Route::post('section-subjects/{sectionSubject}/grades/finalize', [GradeController::class, 'finalize'])
        ->middleware('permission:grades.finalize');

    // One student's full grade report.
    Route::get('enrollments/{enrollment}/grades', [GradeController::class, 'forEnrollment'])
        ->middleware('permission:grades.view');

    /* =============================== LIBRARY =============================== */

    // The catalogue: any logged-in user can browse.
    Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
    Route::apiResource('authors', AuthorController::class)->only(['index', 'show']);
    Route::apiResource('books', BookController::class)->only(['index', 'show']);

    // Managing the catalogue and its copies: librarians.
    Route::middleware('permission:books.manage')->group(function () {
        Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);
        Route::apiResource('authors', AuthorController::class)->except(['index', 'show']);
        Route::apiResource('books', BookController::class)->except(['index', 'show']);

        Route::get('books/{book}/copies', [BookCopyController::class, 'index']);
        Route::post('books/{book}/copies', [BookCopyController::class, 'store']);
        Route::put('book-copies/{bookCopy}', [BookCopyController::class, 'update']);
        Route::delete('book-copies/{bookCopy}', [BookCopyController::class, 'destroy']);

        Route::get('books/{book}/reservations/next', [ReservationController::class, 'next']);
    });

    // Lending.
    Route::middleware('permission:loans.issue|loans.return')->group(function () {
        Route::get('loans', [LoanController::class, 'index']);
        Route::get('loans/{loan}', [LoanController::class, 'show']);
    });
    Route::post('loans', [LoanController::class, 'store'])->middleware('permission:loans.issue');
    Route::post('loans/{loan}/return', [LoanController::class, 'returnBook'])->middleware('permission:loans.return');
    Route::post('loans/{loan}/lost', [LoanController::class, 'lost'])->middleware('permission:loans.return');

    // Fines.
    Route::middleware('permission:fines.manage')->group(function () {
        Route::get('fines', [FineController::class, 'index']);
        Route::post('fines/{fine}/pay', [FineController::class, 'pay']);
        Route::get('fines/outstanding/{user}', [FineController::class, 'outstanding']);
    });

    // A borrower's own loans and reservations.
    Route::get('me/loans', [LoanController::class, 'mine'])->middleware('permission:books.borrow');

    Route::get('reservations', [ReservationController::class, 'index'])
        ->middleware('permission:books.borrow|books.manage');
    Route::post('reservations', [ReservationController::class, 'store'])
        ->middleware('permission:books.borrow');
    Route::post('reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])
        ->middleware('permission:books.borrow|books.manage');
});