<?php

use Illuminate\Support\Facades\Route;

// ─── Health & auth ────────────────────────────────────────────────────────────
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\AuthController;

// ─── Academic foundation ──────────────────────────────────────────────────────
use App\Http\Controllers\Api\V1\AcademicYearController;
use App\Http\Controllers\Api\V1\TermController;
use App\Http\Controllers\Api\V1\GradeLevelController;
use App\Http\Controllers\Api\V1\SectionController;
use App\Http\Controllers\Api\V1\SubjectController;
use App\Http\Controllers\Api\V1\DepartmentController;
use App\Http\Controllers\Api\V1\ClassroomController;
use App\Http\Controllers\Api\V1\HolidayController;
use App\Http\Controllers\Api\V1\CurriculumController;
use App\Http\Controllers\Api\V1\TimetableSlotController;
use App\Http\Controllers\Api\V1\TeacherSubjectAssignmentController;

// ─── Students, guardians, admissions, enrollment ──────────────────────────────
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\GuardianController;
use App\Http\Controllers\Api\V1\AdmissionApplicationController;
use App\Http\Controllers\Api\V1\EnrollmentController;

// ─── HR ───────────────────────────────────────────────────────────────────────
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\EmploymentContractController;

// ─── Attendance ───────────────────────────────────────────────────────────────
use App\Http\Controllers\Api\V1\AttendanceSessionController;
use App\Http\Controllers\Api\V1\AttendanceCorrectionRequestController;

// ─── Exams, grading, report cards ─────────────────────────────────────────────
use App\Http\Controllers\Api\V1\GradingScaleController;
use App\Http\Controllers\Api\V1\ExamController;
use App\Http\Controllers\Api\V1\ExamSubjectController;
use App\Http\Controllers\Api\V1\GradeController;
use App\Http\Controllers\Api\V1\ReportCardController;


Route::prefix('v1')->group(function () {

    // ── Public ────────────────────────────────────────────────────────────────
    Route::get('/health', [HealthController::class, 'show']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    // ── Authenticated ─────────────────────────────────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {

        // Auth profile (no school context needed)
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me',     [AuthController::class, 'me']);

        // ── School-scoped (tenant context applied here) ──────────────────────
        Route::middleware('school.context')->group(function () {

            // ── Academic foundation ──────────────────────────────────────────
            Route::apiResource('academic-years', AcademicYearController::class);
            Route::post('academic-years/{academicYear}/set-current',
                [AcademicYearController::class, 'setCurrent']);

            Route::apiResource('terms',        TermController::class);
            Route::apiResource('grade-levels', GradeLevelController::class);
            Route::apiResource('sections',     SectionController::class);
            Route::apiResource('subjects',     SubjectController::class);
            Route::apiResource('departments',  DepartmentController::class);
            Route::apiResource('classrooms',   ClassroomController::class);
            Route::apiResource('holidays',     HolidayController::class);
            Route::apiResource('curricula',    CurriculumController::class);

            Route::apiResource('timetable-slots', TimetableSlotController::class);
            Route::get('timetables/by-section/{section}',
                [TimetableSlotController::class, 'bySection']);

            Route::apiResource('teacher-assignments', TeacherSubjectAssignmentController::class);
            Route::get('teachers/{teacher}/workload',
                [TeacherSubjectAssignmentController::class, 'workload']);

            // ── Admissions ───────────────────────────────────────────────────
            Route::apiResource('admission-applications', AdmissionApplicationController::class)
                ->except(['edit', 'create']);
            Route::post('admission-applications/{application}/review',
                [AdmissionApplicationController::class, 'markUnderReview']);
            Route::post('admission-applications/{application}/approve',
                [AdmissionApplicationController::class, 'approve']);
            Route::post('admission-applications/{application}/reject',
                [AdmissionApplicationController::class, 'reject']);

            // ── Students, guardians, enrollment ──────────────────────────────
            Route::apiResource('students', StudentController::class);
            Route::post('students/{student}/enroll',
                [StudentController::class, 'enroll']);
            Route::apiResource('guardians', GuardianController::class);

            Route::get('enrollments',                      [EnrollmentController::class, 'index']);
            Route::get('enrollments/{enrollment}',         [EnrollmentController::class, 'show']);
            Route::post('enrollments/{enrollment}/withdraw', [EnrollmentController::class, 'withdraw']);
            Route::post('enrollments/{enrollment}/transfer', [EnrollmentController::class, 'transfer']);

            // ── HR ───────────────────────────────────────────────────────────
            Route::apiResource('employees',            EmployeeController::class);
            Route::apiResource('employment-contracts', EmploymentContractController::class);

            // ── Attendance ───────────────────────────────────────────────────
            Route::apiResource('attendance/sessions', AttendanceSessionController::class)
                ->parameters(['sessions' => 'session'])
                ->except(['edit', 'create', 'update']);

            Route::post('attendance/sessions/{session}/records', [AttendanceSessionController::class, 'saveRecords']);
            Route::post('attendance/sessions/{session}/submit',  [AttendanceSessionController::class, 'submit']);
            Route::post('attendance/sessions/{session}/approve', [AttendanceSessionController::class, 'approve']);
            Route::post('attendance/sessions/{session}/return',  [AttendanceSessionController::class, 'returnToDraft']);
            Route::get ('attendance/students/{student}/summary', [AttendanceSessionController::class, 'studentSummary']);

            Route::get ('attendance/corrections',              [AttendanceCorrectionRequestController::class, 'index']);
            Route::post('attendance/records/{record}/corrections', [AttendanceCorrectionRequestController::class, 'store']);
            Route::post('attendance/corrections/{id}/approve', [AttendanceCorrectionRequestController::class, 'approve']);
            Route::post('attendance/corrections/{id}/reject',  [AttendanceCorrectionRequestController::class, 'reject']);

            // ── Exams & grading ──────────────────────────────────────────────
            Route::apiResource('grading-scales', GradingScaleController::class);

            Route::apiResource('exams', ExamController::class);
            Route::post('exams/{exam}/activate', [ExamController::class, 'activate']);
            Route::post('exams/{exam}/publish',  [ExamController::class, 'publish']);

            Route::get   ('exams/{exam}/subjects',           [ExamSubjectController::class, 'index']);
            Route::post  ('exams/{exam}/subjects',           [ExamSubjectController::class, 'store']);
            Route::get   ('exams/{exam}/subjects/{subject}', [ExamSubjectController::class, 'show']);
            Route::patch ('exams/{exam}/subjects/{subject}', [ExamSubjectController::class, 'update']);
            Route::delete('exams/{exam}/subjects/{subject}', [ExamSubjectController::class, 'destroy']);

        // ── PDF downloads ───────────────────────────────────────
        Route::get('pdf/report-cards/{id}', [\App\Http\Controllers\Api\V1\PdfController::class, 'reportCard']);
        Route::get('pdf/invoices/{id}', [\App\Http\Controllers\Api\V1\PdfController::class, 'invoice']);
        Route::get('pdf/receipts/{id}', [\App\Http\Controllers\Api\V1\PdfController::class, 'receipt']);


        // ── Admin: user management ──────────────────────────────
        Route::get('admin/users', [\App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'index']);
        Route::post('admin/users', [\App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'store']);
        Route::patch('admin/users/{id}', [\App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'update']);
        Route::post('admin/users/{id}/reset-password', [\App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'resetPassword']);
        Route::get('admin/roles', [\App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'roles']);

        // ── Admin: audit logs ───────────────────────────────────
        Route::get('admin/audit-logs', [\App\Http\Controllers\Api\V1\Admin\AdminAuditLogController::class, 'index']);
        Route::get('admin/audit-logs/events', [\App\Http\Controllers\Api\V1\Admin\AdminAuditLogController::class, 'events']);
        Route::get('admin/audit-logs/actors', [\App\Http\Controllers\Api\V1\Admin\AdminAuditLogController::class, 'actors']);

        // ── Admin: school settings ──────────────────────────────
        Route::get('admin/settings', [\App\Http\Controllers\Api\V1\Admin\SchoolSettingsController::class, 'show']);
        Route::patch('admin/settings', [\App\Http\Controllers\Api\V1\Admin\SchoolSettingsController::class, 'update']);

        // ── Admin: bulk import / export ─────────────────────────
        Route::get('admin/students/template', [\App\Http\Controllers\Api\V1\Admin\BulkImportController::class, 'studentTemplate']);
        Route::get('admin/students/export', [\App\Http\Controllers\Api\V1\Admin\BulkImportController::class, 'studentExport']);
        Route::post('admin/students/import/preview', [\App\Http\Controllers\Api\V1\Admin\BulkImportController::class, 'studentPreview']);
        Route::post('admin/students/import', [\App\Http\Controllers\Api\V1\Admin\BulkImportController::class, 'studentImport']);


        // ── Parent & Student portals ────────────────────────────
        Route::get('parent/children', [\App\Http\Controllers\Api\V1\ParentPortalController::class, 'index']);
        Route::get('parent/children/{student}', [\App\Http\Controllers\Api\V1\ParentPortalController::class, 'show']);
        Route::get('student/me', [\App\Http\Controllers\Api\V1\StudentPortalController::class, 'me']);


        // ── Essay grading + attempts review ─────────────────────
        Route::get('exam-subjects/{examSubject}/pending-essays', [\App\Http\Controllers\Api\V1\EssayGradingController::class, 'pending']);
        Route::post('exam-answers/{answer}/grade', [\App\Http\Controllers\Api\V1\EssayGradingController::class, 'grade']);
        Route::get('exam-attempts/{attempt}/detail', [\App\Http\Controllers\Api\V1\EssayGradingController::class, 'attemptDetail']);
        Route::get('exam-subjects/{examSubject}/class-summary', [\App\Http\Controllers\Api\V1\EssayGradingController::class, 'classSummary']);


        // ── Live exam sessions ──────────────────────────────────
        Route::get('exam-subjects/{examSubject}/sessions', [\App\Http\Controllers\Api\V1\ExamSessionController::class, 'index']);
        Route::post('exam-subjects/{examSubject}/sessions', [\App\Http\Controllers\Api\V1\ExamSessionController::class, 'store']);
        Route::post('exam-sessions/{session}/cancel', [\App\Http\Controllers\Api\V1\ExamSessionController::class, 'cancel']);
        Route::delete('exam-sessions/{session}', [\App\Http\Controllers\Api\V1\ExamSessionController::class, 'destroy']);
        Route::get('exam-sessions/{session}/monitor', [\App\Http\Controllers\Api\V1\ExamSessionController::class, 'monitor']);

        // ── Attempts list (teacher view) ─────────────────────────
        Route::get('exam-subjects/{examSubject}/attempts', [\App\Http\Controllers\Api\V1\ExamAttemptController::class, 'listBySubject']);


            Route::get ('grades',                              [GradeController::class, 'index']);
            Route::post('exam-subjects/{examSubject}/grades',  [GradeController::class, 'bulkEnter']);
            Route::post('exam-subjects/{examSubject}/submit',  [GradeController::class, 'submit']);
            Route::post('exam-subjects/{examSubject}/review',  [GradeController::class, 'review']);
            Route::post('grades/{grade}/correct',              [GradeController::class, 'correct']);

            // ── Report cards ─────────────────────────────────────────────────
            Route::get   ('report-cards',                                       [ReportCardController::class, 'index']);
            Route::get   ('report-cards/{reportCard}',                          [ReportCardController::class, 'show']);
            Route::delete('report-cards/{reportCard}',                          [ReportCardController::class, 'destroy']);
            Route::post  ('report-cards/generate/section',                      [ReportCardController::class, 'generateForSection']);
            Route::post  ('report-cards/generate/student/{student}',            [ReportCardController::class, 'generateForStudent']);
            Route::post  ('report-cards/publish/section',                       [ReportCardController::class, 'publishForSection']);
            Route::get   ('students/{student}/promotion-eligibility',           [ReportCardController::class, 'eligibility']);
        });
    });
});

// ─── Phase 8: Assignments & Submissions ────────────────────────────────────
Route::prefix('v1')->middleware(['auth:sanctum', 'school.context'])->group(function () {
    Route::apiResource('assignments', \App\Http\Controllers\Api\V1\AssignmentController::class);
    Route::post('assignments/{assignment}/publish', [\App\Http\Controllers\Api\V1\AssignmentController::class, 'publish']);
    Route::post('assignments/{assignment}/close', [\App\Http\Controllers\Api\V1\AssignmentController::class, 'close']);
    Route::post('assignments/{assignment}/attachments', [\App\Http\Controllers\Api\V1\AssignmentController::class, 'uploadAttachment']);
    Route::delete('assignments/{assignment}/attachments/{attachment}', [\App\Http\Controllers\Api\V1\AssignmentController::class, 'deleteAttachment']);
    Route::get('assignments/{assignment}/attachments/{attachment}/download', [\App\Http\Controllers\Api\V1\AssignmentController::class, 'downloadAttachment']);
    Route::post('assignments/{assignment}/submit', [\App\Http\Controllers\Api\V1\SubmissionController::class, 'store']);
    Route::get('assignments/{assignment}/submissions', [\App\Http\Controllers\Api\V1\SubmissionController::class, 'indexByAssignment']);
    Route::get('submissions/{submission}', [\App\Http\Controllers\Api\V1\SubmissionController::class, 'show']);
    Route::post('submissions/{submission}/grade', [\App\Http\Controllers\Api\V1\SubmissionController::class, 'grade']);
    Route::get('submissions/{submission}/attachments/{attachment}/download', [\App\Http\Controllers\Api\V1\SubmissionController::class, 'downloadAttachment']);
});

// ─── Phase 9: Finance ──────────────────────────────────────────────────────
Route::prefix('v1')->middleware(['auth:sanctum', 'school.context'])->group(function () {
    Route::apiResource('fee-structures', \App\Http\Controllers\Api\V1\FeeStructureController::class);

    Route::apiResource('invoices', \App\Http\Controllers\Api\V1\InvoiceController::class);
    Route::post('invoices/{invoice}/void', [\App\Http\Controllers\Api\V1\InvoiceController::class, 'void']);

    Route::get('payments', [\App\Http\Controllers\Api\V1\PaymentController::class, 'index']);
    Route::get('payments/{payment}', [\App\Http\Controllers\Api\V1\PaymentController::class, 'show']);
    Route::post('invoices/{invoice}/payments', [\App\Http\Controllers\Api\V1\PaymentController::class, 'store']);
    Route::post('payments/{payment}/verify', [\App\Http\Controllers\Api\V1\PaymentController::class, 'verify']);
    Route::post('payments/{payment}/reverse', [\App\Http\Controllers\Api\V1\PaymentController::class, 'reverse']);

    Route::get('refunds', [\App\Http\Controllers\Api\V1\RefundController::class, 'index']);
    Route::post('payments/{payment}/refunds', [\App\Http\Controllers\Api\V1\RefundController::class, 'store']);
    Route::post('refunds/{refund}/approve', [\App\Http\Controllers\Api\V1\RefundController::class, 'approve']);
    Route::post('refunds/{refund}/complete', [\App\Http\Controllers\Api\V1\RefundController::class, 'complete']);
    Route::post('refunds/{refund}/reject', [\App\Http\Controllers\Api\V1\RefundController::class, 'reject']);

    Route::get('students/{student}/statement', [\App\Http\Controllers\Api\V1\StatementController::class, 'student']);
});

// ─── Phase 10: HR & Payroll ────────────────────────────────────────────────
Route::prefix('v1')->middleware(['auth:sanctum', 'school.context'])->group(function () {
    Route::apiResource('salary-structures', \App\Http\Controllers\Api\V1\SalaryStructureController::class);

    Route::apiResource('payroll-periods', \App\Http\Controllers\Api\V1\PayrollPeriodController::class);
    Route::post('payroll-periods/{payroll_period}/generate', [\App\Http\Controllers\Api\V1\PayrollPeriodController::class, 'generate']);
    Route::post('payroll-periods/{payroll_period}/close', [\App\Http\Controllers\Api\V1\PayrollPeriodController::class, 'close']);
    Route::get('payroll-periods/{payroll_period}/summary', [\App\Http\Controllers\Api\V1\PayrollPeriodController::class, 'summary']);

    Route::get('payslips', [\App\Http\Controllers\Api\V1\PayslipController::class, 'index']);
    Route::get('payslips/{payslip}', [\App\Http\Controllers\Api\V1\PayslipController::class, 'show']);
    Route::post('payslips/{payslip}/pay', [\App\Http\Controllers\Api\V1\PayslipController::class, 'pay']);
    Route::delete('payslips/{payslip}', [\App\Http\Controllers\Api\V1\PayslipController::class, 'destroy']);
    Route::get('employees/{employee}/payslips', [\App\Http\Controllers\Api\V1\PayslipController::class, 'forEmployee']);
});

// ─── Phase 11: Operational modules ────────────────────────────────────────
Route::prefix('v1')->middleware(['auth:sanctum', 'school.context'])->group(function () {
    // Library
    Route::apiResource('books', \App\Http\Controllers\Api\V1\BookController::class);
    Route::apiResource('book-copies', \App\Http\Controllers\Api\V1\BookCopyController::class);
    Route::apiResource('library-loans', \App\Http\Controllers\Api\V1\LibraryLoanController::class);
    Route::post('library-loans/{loan}/return', [\App\Http\Controllers\Api\V1\LibraryLoanController::class, 'returnLoan']);

    // Transport
    Route::apiResource('vehicles', \App\Http\Controllers\Api\V1\VehicleController::class);
    Route::apiResource('transport-routes', \App\Http\Controllers\Api\V1\TransportRouteController::class);
    Route::apiResource('student-transport', \App\Http\Controllers\Api\V1\StudentTransportAssignmentController::class);

    // Inventory
    Route::apiResource('assets', \App\Http\Controllers\Api\V1\AssetController::class);
    Route::apiResource('asset-allocations', \App\Http\Controllers\Api\V1\AssetAllocationController::class);

    // Discipline
    Route::apiResource('discipline-incidents', \App\Http\Controllers\Api\V1\DisciplineIncidentController::class);
    Route::apiResource('discipline-actions', \App\Http\Controllers\Api\V1\DisciplineActionController::class);
});

// ─── Phase 12: Communication & reporting ──────────────────────────────────
Route::prefix('v1')->middleware(['auth:sanctum', 'school.context'])->group(function () {
    Route::apiResource('announcements', \App\Http\Controllers\Api\V1\AnnouncementController::class);
    Route::post('announcements/{announcement}/read', [\App\Http\Controllers\Api\V1\AnnouncementController::class, 'markRead']);

    Route::get('notifications', [\App\Http\Controllers\Api\V1\NotificationController::class, 'index']);
    Route::post('notifications/{id}/read', [\App\Http\Controllers\Api\V1\NotificationController::class, 'markRead']);
    Route::post('notifications/read-all', [\App\Http\Controllers\Api\V1\NotificationController::class, 'markAllRead']);

    Route::get('reports/attendance', [\App\Http\Controllers\Api\V1\ReportController::class, 'attendance']);
    Route::get('reports/finance', [\App\Http\Controllers\Api\V1\ReportController::class, 'finance']);
    Route::get('reports/enrollment', [\App\Http\Controllers\Api\V1\ReportController::class, 'enrollment']);
});

// ─── Mobile Exam App (Grade 12 and beyond) ────────────────────────────────
Route::prefix('v1')->group(function () {
    // Token-based auth (outside the stateful session middleware)
    Route::post('auth/mobile-login', [\App\Http\Controllers\Api\V1\AuthController::class, 'mobileLogin']);
    Route::middleware('auth:sanctum')->post('auth/mobile-logout', [\App\Http\Controllers\Api\V1\AuthController::class, 'mobileLogout']);

    // Online exam endpoints — authenticated via Bearer token
    Route::middleware(['auth:sanctum', 'school.context'])->group(function () {
        Route::get('online-exams', [\App\Http\Controllers\Api\V1\OnlineExamController::class, 'index']);
        Route::get('online-exams/{id}', [\App\Http\Controllers\Api\V1\OnlineExamController::class, 'show']);
        Route::post('online-exams/{examSubjectId}/start', [\App\Http\Controllers\Api\V1\ExamAttemptController::class, 'start']);
        Route::post('exam-attempts/{attemptId}/answer', [\App\Http\Controllers\Api\V1\ExamAttemptController::class, 'saveAnswer']);
        Route::post('exam-attempts/{attemptId}/submit', [\App\Http\Controllers\Api\V1\ExamAttemptController::class, 'submit']);
        Route::get('exam-attempts/{attemptId}/result', [\App\Http\Controllers\Api\V1\ExamAttemptController::class, 'result']);
        Route::get('exam-attempts/history', [\App\Http\Controllers\Api\V1\ExamAttemptController::class, 'history']);
        Route::get('exam-stats', [\App\Http\Controllers\Api\V1\ExamStatsController::class, 'index']);
        Route::get('exam-stats/weaknesses', [\App\Http\Controllers\Api\V1\ExamStatsController::class, 'weaknesses']);
        Route::post('online-exams/{examSubjectId}/bookmark', [\App\Http\Controllers\Api\V1\ExamStatsController::class, 'toggleBookmark']);

    });
});
