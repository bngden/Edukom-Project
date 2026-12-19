<?php

use App\Http\Controllers\Api\V1\AdminOverviewController;
use App\Http\Controllers\Api\V1\AssessmentActivityController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AttendanceCorrectionController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CalendarController;
use App\Http\Controllers\Api\V1\CourierAssignmentController;
use App\Http\Controllers\Api\V1\CourierHandoverController;
use App\Http\Controllers\Api\V1\CourierIssueController;
use App\Http\Controllers\Api\V1\CourierPickupController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\DeviceIssueReportController;
use App\Http\Controllers\Api\V1\DeviceReferenceController;
use App\Http\Controllers\Api\V1\DistributionAssignmentController;
use App\Http\Controllers\Api\V1\DocumentObligationController;
use App\Http\Controllers\Api\V1\DocumentReviewController;
use App\Http\Controllers\Api\V1\EnrollmentController;
use App\Http\Controllers\Api\V1\FollowUpController;
use App\Http\Controllers\Api\V1\GroupController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\HonorComponentController;
use App\Http\Controllers\Api\V1\LeaveRecapController;
use App\Http\Controllers\Api\V1\LeaveRejectionReasonController;
use App\Http\Controllers\Api\V1\MeetingReportReviewController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OwnerEscalationController;
use App\Http\Controllers\Api\V1\OwnerMeetingReportController;
use App\Http\Controllers\Api\V1\OwnerOverviewController;
use App\Http\Controllers\Api\V1\OwnerProcurementController;
use App\Http\Controllers\Api\V1\PayrollController;
use App\Http\Controllers\Api\V1\PayrollObjectionController;
use App\Http\Controllers\Api\V1\PayrollPaymentController;
use App\Http\Controllers\Api\V1\PayrollPeriodController;
use App\Http\Controllers\Api\V1\PolicyParameterController;
use App\Http\Controllers\Api\V1\ProcurementRequestController;
use App\Http\Controllers\Api\V1\ProgramController;
use App\Http\Controllers\Api\V1\ProgramTargetController;
use App\Http\Controllers\Api\V1\ReadinessController;
use App\Http\Controllers\Api\V1\ReplacementCaseController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\RetentionController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\SchoolController;
use App\Http\Controllers\Api\V1\SchoolCooperationController;
use App\Http\Controllers\Api\V1\TechnicianTicketController;
use App\Http\Controllers\Api\V1\TentorAssessmentController;
use App\Http\Controllers\Api\V1\TentorBerandaController;
use App\Http\Controllers\Api\V1\TentorCorrectionController;
use App\Http\Controllers\Api\V1\TentorCurriculumController;
use App\Http\Controllers\Api\V1\TentorDeviceIssueController;
use App\Http\Controllers\Api\V1\TentorDocumentController;
use App\Http\Controllers\Api\V1\TentorJadwalController;
use App\Http\Controllers\Api\V1\TentorKetersediaanController;
use App\Http\Controllers\Api\V1\TentorLeaveController;
use App\Http\Controllers\Api\V1\TentorLessonPlanController;
use App\Http\Controllers\Api\V1\TentorObjectionController;
use App\Http\Controllers\Api\V1\TentorPayslipController;
use App\Http\Controllers\Api\V1\TentorPresensiController;
use App\Http\Controllers\Api\V1\TentorProfileController;
use App\Http\Controllers\Api\V1\TentorRecapController;
use App\Http\Controllers\Api\V1\TentorReportController;
use App\Http\Controllers\Api\V1\TentorSubstituteRequestController;
use App\Http\Controllers\Api\V1\TutorController;
use App\Http\Controllers\Api\V1\UserAccountController;
use Illuminate\Support\Facades\Route;

// Prefix /api/v1 diatur di bootstrap/app.php (apiPrefix).

Route::get('/health', HealthController::class)->name('api.v1.health');

Route::prefix('auth')->name('api.v1.auth.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile');
        Route::put('/password', [AuthController::class, 'changePassword'])->name('password');
    });
});

Route::middleware('auth:sanctum')->prefix('notifications')->name('api.v1.notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
    Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
    Route::post('/{id}/read', [NotificationController::class, 'markRead'])->name('read');
});

// Tiket perbaikan untuk Teknisi (TK-01), hanya baca.
Route::middleware(['auth:sanctum', 'role:teknisi'])->name('api.v1.technician.')->prefix('technician')->group(function () {
    Route::get('/tickets', [TechnicianTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{repairTicket}', [TechnicianTicketController::class, 'show'])->whereNumber('repairTicket')->name('tickets.show');
    Route::post('/tickets/{repairTicket}/start', [TechnicianTicketController::class, 'start'])->whereNumber('repairTicket')->name('tickets.start');
    Route::put('/tickets/{repairTicket}', [TechnicianTicketController::class, 'update'])->whereNumber('repairTicket')->name('tickets.update');
    Route::post('/tickets/{repairTicket}/actions', [TechnicianTicketController::class, 'addAction'])->whereNumber('repairTicket')->name('tickets.actions.store');
    Route::delete('/tickets/{repairTicket}/actions/{action}', [TechnicianTicketController::class, 'removeAction'])->whereNumber(['repairTicket', 'action'])->name('tickets.actions.destroy');
    Route::post('/tickets/{repairTicket}/parts', [TechnicianTicketController::class, 'addPart'])->whereNumber('repairTicket')->name('tickets.parts.store');
    Route::delete('/tickets/{repairTicket}/parts/{part}', [TechnicianTicketController::class, 'removePart'])->whereNumber(['repairTicket', 'part'])->name('tickets.parts.destroy');
    Route::post('/tickets/{repairTicket}/complete', [TechnicianTicketController::class, 'complete'])->whereNumber('repairTicket')->name('tickets.complete');
    Route::post('/tickets/{repairTicket}/unrepairable', [TechnicianTicketController::class, 'unrepairable'])->whereNumber('repairTicket')->name('tickets.unrepairable');
    Route::get('/tickets/{repairTicket}/photo', [TechnicianTicketController::class, 'photo'])->whereNumber('repairTicket')->name('tickets.photo');
});

// Tugas distribusi milik Kurir (KR-01), hanya baca.
Route::middleware(['auth:sanctum', 'role:kurir'])->name('api.v1.courier.')->prefix('courier')->group(function () {
    Route::get('/assignments', [CourierAssignmentController::class, 'index'])->name('assignments.index');
    Route::get('/assignments/{distributionAssignment}', [CourierAssignmentController::class, 'show'])->whereNumber('distributionAssignment')->name('assignments.show');
    // Serah terima pengantaran (KR-02).
    Route::post('/assignments/{distributionAssignment}/scans', [CourierHandoverController::class, 'scan'])->whereNumber('distributionAssignment')->name('assignments.scans');
    Route::post('/assignments/{distributionAssignment}/deliveries', [CourierHandoverController::class, 'deliver'])->whereNumber('distributionAssignment')->name('assignments.deliveries');
    // Serah terima penjemputan (KR-03).
    Route::post('/assignments/{distributionAssignment}/pickups', [CourierPickupController::class, 'pickup'])->whereNumber('distributionAssignment')->name('assignments.pickups');
    Route::post('/assignments/{distributionAssignment}/items/{item}/not-found', [CourierPickupController::class, 'notFound'])->whereNumber(['distributionAssignment', 'item'])->name('assignments.not-found');
    Route::post('/assignments/{distributionAssignment}/finish', [CourierPickupController::class, 'finish'])->whereNumber('distributionAssignment')->name('assignments.finish');
    // Laporan kendala perangkat oleh Kurir (KR-04).
    Route::get('/device-issues', [CourierIssueController::class, 'index'])->name('device-issues.index');
    Route::post('/device-issues', [CourierIssueController::class, 'store'])->name('device-issues.store');
});

Route::middleware(['auth:sanctum', 'role:tentor', 'tutor.scope'])->name('api.v1.tentor.')->prefix('tentor')->group(function () {
    Route::get('/beranda', TentorBerandaController::class)->name('beranda');
    Route::get('/meetings', [TentorJadwalController::class, 'index'])->name('meetings.index');
    Route::get('/meetings/{meeting}', [TentorJadwalController::class, 'show'])->name('meetings.show');
    Route::get('/meetings/{meeting}/lesson-plan', [TentorLessonPlanController::class, 'show'])->name('lesson-plan.show');
    Route::put('/meetings/{meeting}/lesson-plan', [TentorLessonPlanController::class, 'update'])->name('lesson-plan.update');
    Route::get('/meetings/{meeting}/report-draft', [TentorReportController::class, 'show'])->name('report.show');
    Route::put('/meetings/{meeting}/report-draft', [TentorReportController::class, 'saveDraft'])->name('report.draft');
    Route::post('/meetings/{meeting}/report', [TentorReportController::class, 'submit'])->name('report.submit');
    Route::get('/meetings/{meeting}/assessments', [TentorAssessmentController::class, 'show'])->name('assessments.show');
    Route::put('/meetings/{meeting}/assessments', [TentorAssessmentController::class, 'save'])->name('assessments.save');
    Route::post('/meetings/{meeting}/assessments/{activity}/students/{student}/portfolio', [TentorAssessmentController::class, 'upload'])->name('assessments.upload');
    Route::get('/meetings/{meeting}/assessments/{activity}/students/{student}/portfolio', [TentorAssessmentController::class, 'download'])->name('assessments.download');
    Route::get('/substitute-requests', [TentorSubstituteRequestController::class, 'index'])->name('substitute-requests.index');
    Route::post('/substitute-requests/items/{item}/respond', [TentorSubstituteRequestController::class, 'respond'])->name('substitute-requests.respond');
    Route::post('/substitute-requests/items/{item}/withdraw', [TentorSubstituteRequestController::class, 'withdraw'])->name('substitute-requests.withdraw');
    Route::get('/document-obligations', [TentorDocumentController::class, 'index'])->name('documents.index');
    Route::post('/document-obligations/{obligation}/submissions', [TentorDocumentController::class, 'submit'])->name('documents.submit');
    Route::get('/payroll-slips', [TentorPayslipController::class, 'index'])->name('honorarium.index');
    Route::get('/payroll-slips/{id}', [TentorPayslipController::class, 'show'])->name('honorarium.show');
    Route::get('/payroll-slips/{id}/download', [TentorPayslipController::class, 'download'])->name('honorarium.download');
    Route::post('/payroll-slips/{id}/confirm-receipt', [TentorPayslipController::class, 'confirmReceipt'])->name('honorarium.confirm');
    Route::get('/objections', [TentorObjectionController::class, 'index'])->name('honorarium.objections');
    Route::post('/payroll-slips/{id}/objections', [TentorObjectionController::class, 'store'])->name('honorarium.objection.store');
    Route::post('/objections/{id}/withdraw', [TentorObjectionController::class, 'withdraw'])->name('honorarium.objection.withdraw');
    Route::post('/objections/{id}/info', [TentorObjectionController::class, 'info'])->name('honorarium.objection.info');
    Route::get('/devices/lookup', [TentorDeviceIssueController::class, 'lookup'])->name('kendala.lookup');
    Route::get('/device-issue-reports', [TentorDeviceIssueController::class, 'index'])->name('kendala.index');
    Route::post('/device-issue-reports', [TentorDeviceIssueController::class, 'store'])->name('kendala.store');
    Route::get('/recap', [TentorRecapController::class, 'show'])->name('recap');
    Route::get('/curriculum-attachments', [TentorCurriculumController::class, 'index'])->name('curriculum.index');
    Route::post('/curriculum-attachments', [TentorCurriculumController::class, 'store'])->name('curriculum.store');
    Route::get('/leave-history', [TentorLeaveController::class, 'history'])->name('leave.history');
    Route::get('/leave-requests', [TentorLeaveController::class, 'index'])->name('leave.index');
    Route::post('/leave-requests', [TentorLeaveController::class, 'store'])->name('leave.store');
    Route::post('/leave-requests/{leave}/withdraw', [TentorLeaveController::class, 'withdraw'])->name('leave.withdraw');
    Route::get('/leave-requests/{leave}/candidates', [TentorLeaveController::class, 'candidates'])->name('leave.candidates');
    Route::post('/leave-requests/{leave}/substitute-requests', [TentorLeaveController::class, 'substituteRequest'])->name('leave.substitute');
    Route::post('/leave-requests/{leave}/no-substitute', [TentorLeaveController::class, 'noSubstitute'])->name('leave.no-substitute');
    Route::get('/attendance-corrections', [TentorCorrectionController::class, 'index'])->name('corrections.index');
    Route::post('/attendance-corrections', [TentorCorrectionController::class, 'store'])->name('corrections.store');
    Route::post('/attendance-corrections/{correction}/withdraw', [TentorCorrectionController::class, 'withdraw'])->name('corrections.withdraw');
    Route::post('/attendance-corrections/{correction}/info', [TentorCorrectionController::class, 'info'])->name('corrections.info');
    Route::post('/attendances/{attendance}/clarification', [TentorCorrectionController::class, 'clarify'])->name('attendances.clarify');
    Route::get('/meetings/{meeting}/reports', [TentorReportController::class, 'history'])->name('report.history');
    Route::get('/schedules/export', [TentorJadwalController::class, 'export'])->name('schedules.export');
    Route::get('/attendance/today', [TentorPresensiController::class, 'today'])->name('attendance.today');
    Route::get('/attendance/history', [TentorPresensiController::class, 'history'])->name('attendance.history');
    Route::post('/attendance/check-out-and-in', [TentorPresensiController::class, 'checkOutAndIn'])->name('attendance.check-out-and-in');
    Route::post('/meetings/{meeting}/check-in', [TentorPresensiController::class, 'checkIn'])->name('meetings.check-in');
    Route::post('/meetings/{meeting}/check-out', [TentorPresensiController::class, 'checkOut'])->name('meetings.check-out');
    Route::get('/availabilities', [TentorKetersediaanController::class, 'index'])->name('availabilities.index');
    Route::post('/availabilities', [TentorKetersediaanController::class, 'store'])->name('availabilities.store');
    Route::get('/profile', [TentorProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [TentorProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth:sanctum', 'role:owner,admin'])->name('api.v1.')->group(function () {
    Route::get('/leave-requests/{leave}/attachment', [TentorLeaveController::class, 'attachment'])->name('leave-requests.attachment');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/policy-parameters', [PolicyParameterController::class, 'index'])->name('policy-parameters.index');
    Route::get('/policy-parameters/{policyParameter:key}', [PolicyParameterController::class, 'show'])->name('policy-parameters.show');
    Route::get('/honor-components', [HonorComponentController::class, 'index'])->name('honor-components.index');
    Route::get('/honor-components/{honorComponent}', [HonorComponentController::class, 'show'])->name('honor-components.show');
    Route::get('/honor-components/{honorComponent}/tier-sets', [HonorComponentController::class, 'tierSets'])->name('honor-components.tier-sets.index');
    Route::get('/leave-rejection-reasons', [LeaveRejectionReasonController::class, 'index'])->name('leave-rejection-reasons.index');

    // Sekolah mitra (AD-01): Admin mengelola, Owner melihat.
    Route::get('/schools', [SchoolController::class, 'index'])->name('schools.index');
    Route::get('/schools/duplicates', [SchoolController::class, 'duplicates'])->name('schools.duplicates');
    Route::get('/schools/{school}', [SchoolController::class, 'show'])->name('schools.show');
    Route::get('/schools/{school}/cooperations', [SchoolCooperationController::class, 'index'])->name('schools.cooperations.index');
    Route::get('/schools/{school}/cooperations/{cooperation}/mous/{mou}', [SchoolCooperationController::class, 'downloadMou'])
        ->scopeBindings()->name('schools.cooperations.mous.download');

    // Peserta dan kelas (AD-02).
    Route::get('/schools/{school}/classes', [EnrollmentController::class, 'classes'])->name('schools.classes.index');
    Route::get('/schools/{school}/enrollment-forms', [EnrollmentController::class, 'forms'])->name('schools.enrollment-forms.index');
    Route::get('/schools/{school}/classes/{class}/students', [EnrollmentController::class, 'students'])
        ->scopeBindings()->name('schools.classes.students.index');

    // Program pembelajaran (AD-03).
    Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');

    Route::get('/student-enrollments/{enrollment}/history', [EnrollmentController::class, 'enrollmentHistory'])
        ->name('student-enrollments.history');

    // Tentor (AD-05). Owner melihat tanpa alamat dan koordinat domisili.
    Route::get('/tutors', [TutorController::class, 'index'])->name('tutors.index');
    Route::get('/tutors/{tutor}', [TutorController::class, 'show'])->name('tutors.show');
    Route::get('/tutors/{tutor}/distances', [TutorController::class, 'distances'])->name('tutors.distances.index');
});

Route::middleware(['auth:sanctum', 'role:admin'])->name('api.v1.')->group(function () {
    // Ringkasan Beranda Admin (TA0.1).
    Route::get('/admin/overview', AdminOverviewController::class)->name('admin.overview');

    // Daftar Tindak Lanjut (AD-15).
    Route::get('/follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index');
    Route::post('/follow-ups/sync', [FollowUpController::class, 'sync'])->name('follow-ups.sync');
    Route::post('/follow-ups/{followUp}/resolve', [FollowUpController::class, 'resolve'])->name('follow-ups.resolve');

    // Akun pengguna (AD-36).
    Route::get('/users', [UserAccountController::class, 'index'])->name('users.index');
    Route::post('/users', [UserAccountController::class, 'store'])->name('users.store');
    Route::post('/users/{user}/deactivate', [UserAccountController::class, 'deactivate'])->name('users.deactivate');
    Route::post('/users/{user}/reactivate', [UserAccountController::class, 'reactivate'])->name('users.reactivate');
    Route::post('/users/{user}/reset-password', [UserAccountController::class, 'resetPassword'])->name('users.reset-password');

    // Pencarian dan ekspor laporan rinci (AD-35).
    Route::get('/reports/{type}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/reports/{type}/export', [ReportController::class, 'export'])->name('reports.export');
    Route::post('/reports/{type}/exports', [ReportController::class, 'prepare'])->name('reports.prepare');
    Route::get('/report-exports', [ReportController::class, 'mine'])->name('report-exports.index');
    Route::get('/report-exports/{reportExport}/download', [ReportController::class, 'download'])->name('report-exports.download');

    // Verifikasi laporan Pertemuan (AD-14).
    Route::get('/meeting-reports', [MeetingReportReviewController::class, 'index'])->name('meeting-reports.index');
    Route::get('/meeting-reports/overdue', [MeetingReportReviewController::class, 'overdue'])->name('meeting-reports.overdue');
    Route::post('/meeting-reports/not-held', [MeetingReportReviewController::class, 'notHeld'])->name('meeting-reports.not-held');
    Route::get('/meeting-reports/{meetingReport}', [MeetingReportReviewController::class, 'show'])->name('meeting-reports.show');
    Route::post('/meeting-reports/{meetingReport}/decision', [MeetingReportReviewController::class, 'decide'])->name('meeting-reports.decide');

    // Pengesahan pengganti (AD-16).
    Route::get('/replacement-cases', [ReplacementCaseController::class, 'index'])->name('replacement-cases.index');
    Route::post('/replacement-cases/approve', [ReplacementCaseController::class, 'approve'])->name('replacement-cases.approve');
    Route::get('/period-recap', [PayrollPeriodController::class, 'recap'])->name('period-recap.index');
    Route::get('/period-recap/export', [PayrollPeriodController::class, 'export'])->name('period-recap.export');
    Route::post('/period-recap/close', [PayrollPeriodController::class, 'close'])->name('period-recap.close');
    Route::post('/period-recap/reopen', [PayrollPeriodController::class, 'reopen'])->name('period-recap.reopen');
    Route::get('/payroll-payments', [PayrollPaymentController::class, 'index'])->name('payroll-payments.index');
    Route::get('/payroll-payments/export', [PayrollPaymentController::class, 'export'])->name('payroll-payments.export');
    Route::post('/payroll-payments', [PayrollPaymentController::class, 'store'])->name('payroll-payments.store');
    Route::post('/payroll-payments/bulk', [PayrollPaymentController::class, 'bulk'])->name('payroll-payments.bulk');
    Route::post('/payroll-payments/plan', [PayrollPaymentController::class, 'plan'])->name('payroll-payments.plan');
    Route::post('/payroll-payments/{payment}/void', [PayrollPaymentController::class, 'void'])->name('payroll-payments.void');
    Route::get('/payroll-objections', [PayrollObjectionController::class, 'index'])->name('payroll-objections.index');
    Route::get('/payroll-objections/{objection}', [PayrollObjectionController::class, 'show'])->name('payroll-objections.show');
    Route::post('/payroll-objections/{objection}/respond', [PayrollObjectionController::class, 'respond'])->name('payroll-objections.respond');
    Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
    Route::get('/payroll/tutors/{tutor}', [PayrollController::class, 'show'])->name('payroll.show');
    Route::post('/payroll/calculate', [PayrollController::class, 'calculate'])->name('payroll.calculate');
    Route::post('/payroll/distance', [PayrollController::class, 'fillDistance'])->name('payroll.distance');
    Route::post('/payroll/submit', [PayrollController::class, 'submit'])->name('payroll.submit');
    Route::post('/payroll/withdraw', [PayrollController::class, 'withdraw'])->name('payroll.withdraw');
    Route::get('/payroll/slips', [PayrollController::class, 'slips'])->name('payroll.slips');
    Route::get('/payroll/slips/{slip}/download', [PayrollController::class, 'slipDownload'])->name('payroll.slips.download');
    Route::get('/payroll/tutors/{tutor}/slips', [PayrollController::class, 'slipHistory'])->name('payroll.slips.history');
    Route::post('/payroll/adjustments', [PayrollController::class, 'adjust'])->name('payroll.adjust');
    Route::get('/attendance-corrections', [AttendanceCorrectionController::class, 'index'])->name('attendance-corrections.index');
    Route::get('/attendance-corrections/{correction}', [AttendanceCorrectionController::class, 'show'])->name('attendance-corrections.show');
    Route::post('/attendance-corrections/{correction}/decide', [AttendanceCorrectionController::class, 'decide'])->name('attendance-corrections.decide');
    Route::post('/attendances/auto-validate', [AttendanceController::class, 'autoValidate'])->name('attendances.auto-validate');
    Route::post('/attendances/bulk-decide', [AttendanceController::class, 'bulkDecide'])->name('attendances.bulk-decide');
    Route::post('/attendances/{attendance}/decide', [AttendanceController::class, 'decide'])->name('attendances.decide');
    Route::get('/attendances', [AttendanceController::class, 'index'])->name('attendances.index');
    Route::get('/attendances/{attendance}/attempts', [AttendanceController::class, 'attempts'])->name('attendances.attempts');
    Route::get('/leave-recap', [LeaveRecapController::class, 'index'])->name('leave-recap.index');
    Route::get('/leave-recap/export', [LeaveRecapController::class, 'export'])->name('leave-recap.export');
    Route::post('/replacement-cases/candidates', [ReplacementCaseController::class, 'candidatesFor'])->name('replacement-cases.candidates-for');
    Route::post('/replacement-cases/request', [ReplacementCaseController::class, 'sendRequest'])->name('replacement-cases.request');
    Route::post('/substitute-requests/{substituteRequest}/cancel', [ReplacementCaseController::class, 'cancelRequest'])->name('substitute-requests.cancel');
    Route::get('/replacement-cases/{replacementCase}/candidates', [ReplacementCaseController::class, 'candidates'])->name('replacement-cases.candidates');
    Route::post('/replacement-cases/{replacementCase}/reject-leave', [ReplacementCaseController::class, 'rejectLeave'])->name('replacement-cases.reject-leave');
    Route::post('/replacement-cases/{replacementCase}/reject-candidate', [ReplacementCaseController::class, 'rejectCandidate'])->name('replacement-cases.reject-candidate');
    Route::post('/replacement-cases/{replacementCase}/assign-direct', [ReplacementCaseController::class, 'assignDirect'])->name('replacement-cases.assign-direct');
    Route::post('/replacement-cases/{replacementCase}/escalate', [ReplacementCaseController::class, 'escalate'])->name('replacement-cases.escalate');
    Route::post('/replacement-cases/{replacementCase}/apply-decision', [ReplacementCaseController::class, 'applyDecision'])->name('replacement-cases.apply-decision');
    Route::post('/replacement-cases/{replacementCase}/cancel', [ReplacementCaseController::class, 'cancel'])->name('replacement-cases.cancel');

    // Verifikasi dokumen (AD-12).
    Route::get('/document-reviews', [DocumentReviewController::class, 'index'])->name('document-reviews.index');
    Route::post('/document-reviews/{documentSubmission}/decision', [DocumentReviewController::class, 'decide'])->name('document-reviews.decide');
    Route::get('/document-reviews/{documentSubmission}/file', [DocumentReviewController::class, 'download'])->name('document-reviews.file');

    // Kegiatan penilaian (AD-13).
    Route::get('/assessment-activities', [AssessmentActivityController::class, 'index'])->name('assessment-activities.index');
    Route::post('/assessment-activities', [AssessmentActivityController::class, 'store'])->name('assessment-activities.store');
    Route::patch('/assessment-activities/{assessmentActivity}', [AssessmentActivityController::class, 'update'])->name('assessment-activities.update');
    Route::post('/assessment-activities/{assessmentActivity}/deactivate', [AssessmentActivityController::class, 'deactivate'])->name('assessment-activities.deactivate');
    Route::post('/assessment-activities/{assessmentActivity}/activate', [AssessmentActivityController::class, 'activate'])->name('assessment-activities.activate');
    Route::delete('/assessment-activities/{assessmentActivity}', [AssessmentActivityController::class, 'destroy'])->name('assessment-activities.destroy');
    Route::get('/assessment-activities/{assessmentActivity}/targets', [AssessmentActivityController::class, 'targets'])->name('assessment-activities.targets');

    // Kewajiban dokumen dan kelengkapan administrasi (AD-11).
    Route::get('/document-types', [DocumentObligationController::class, 'types'])->name('document-types.index');
    Route::patch('/document-types/{documentType}', [DocumentObligationController::class, 'updateType'])->name('document-types.update');
    Route::get('/document-obligations', [DocumentObligationController::class, 'index'])->name('document-obligations.index');
    Route::post('/document-obligations/sync', [DocumentObligationController::class, 'sync'])->name('document-obligations.sync');
    Route::post('/document-obligations/{documentObligation}/cancel', [DocumentObligationController::class, 'cancel'])->name('document-obligations.cancel');
    Route::delete('/document-obligations/{documentObligation}', [DocumentObligationController::class, 'destroy'])->name('document-obligations.destroy');
    Route::get('/administration-completeness', [DocumentObligationController::class, 'completeness'])->name('administration-completeness.index');
    Route::post('/administration-completeness/correct', [DocumentObligationController::class, 'correct'])->name('administration-completeness.correct');

    // Laporan kendala perangkat (AD-33).
    Route::get('/device-issues', [DeviceIssueReportController::class, 'index'])->name('device-issues.index');
    Route::post('/device-issues', [DeviceIssueReportController::class, 'store'])->name('device-issues.store');
    Route::get('/device-issues/{deviceIssueReport}', [DeviceIssueReportController::class, 'show'])->name('device-issues.show');
    Route::get('/device-issues/{deviceIssueReport}/photo', [DeviceIssueReportController::class, 'photo'])->name('device-issues.photo');
    Route::post('/device-issues/{deviceIssueReport}/reject', [DeviceIssueReportController::class, 'reject'])->name('device-issues.reject');
    Route::post('/device-issues/{deviceIssueReport}/confirm', [DeviceIssueReportController::class, 'confirm'])->name('device-issues.confirm');
    Route::post('/device-issues/{deviceIssueReport}/close', [DeviceIssueReportController::class, 'close'])->name('device-issues.close');
    Route::post('/repair-tickets/{repairTicket}/confirm-unrepairable', [DeviceIssueReportController::class, 'confirmUnrepairable'])->name('repair-tickets.unrepairable');

    // Distribusi perangkat (AD-31, AD-32).
    Route::get('/distribution-assignments/eligible-devices', [DistributionAssignmentController::class, 'eligibleDevices'])->name('distribution-assignments.eligible');
    Route::get('/distribution-assignments', [DistributionAssignmentController::class, 'index'])->name('distribution-assignments.index');
    Route::post('/distribution-assignments', [DistributionAssignmentController::class, 'store'])->name('distribution-assignments.store');
    Route::get('/distribution-assignments/{distributionAssignment}', [DistributionAssignmentController::class, 'show'])->name('distribution-assignments.show');
    Route::patch('/distribution-assignments/{distributionAssignment}', [DistributionAssignmentController::class, 'update'])->name('distribution-assignments.update');
    Route::post('/distribution-assignments/{distributionAssignment}/courier', [DistributionAssignmentController::class, 'changeCourier'])->name('distribution-assignments.courier');
    Route::post('/distribution-assignments/{distributionAssignment}/cancel', [DistributionAssignmentController::class, 'cancel'])->name('distribution-assignments.cancel');
    Route::post('/distribution-assignments/{distributionAssignment}/units', [DistributionAssignmentController::class, 'addUnit'])->name('distribution-assignments.units.add');
    Route::post('/distribution-assignments/{distributionAssignment}/units/{unit}/remove', [DistributionAssignmentController::class, 'removeUnit'])->name('distribution-assignments.units.remove');
    Route::post('/distribution-assignments/{distributionAssignment}/units/{unit}/lost', [DistributionAssignmentController::class, 'confirmLost'])->name('distribution-assignments.units.lost');
    Route::post('/distribution-assignments/{distributionAssignment}/schedule-acknowledged', [DistributionAssignmentController::class, 'acknowledgeScheduleChange'])->name('distribution-assignments.schedule');

    // Pengajuan pengadaan aset (AD-29).
    Route::get('/procurement-requests/warnings', [ProcurementRequestController::class, 'warnings'])->name('procurement-requests.warnings');
    Route::get('/procurement-requests', [ProcurementRequestController::class, 'index'])->name('procurement-requests.index');
    Route::post('/procurement-requests', [ProcurementRequestController::class, 'store'])->name('procurement-requests.store');
    Route::get('/procurement-requests/{procurementRequest}', [ProcurementRequestController::class, 'show'])->name('procurement-requests.show');
    Route::patch('/procurement-requests/{procurementRequest}', [ProcurementRequestController::class, 'update'])->name('procurement-requests.update');
    Route::post('/procurement-requests/{procurementRequest}/cancel', [ProcurementRequestController::class, 'cancel'])->name('procurement-requests.cancel');
    Route::post('/procurement-requests/{procurementRequest}/copy', [ProcurementRequestController::class, 'copy'])->name('procurement-requests.copy');
    Route::get('/procurement-requests/{procurementRequest}/attachments/{attachment}', [ProcurementRequestController::class, 'attachment'])->name('procurement-requests.attachment');

    // Inventaris perangkat dan label QR (AD-30).
    Route::get('/devices/import-template', [DeviceController::class, 'importTemplate'])->name('devices.import-template');
    Route::post('/devices/import', [DeviceController::class, 'import'])->name('devices.import');
    Route::get('/devices/labels', [DeviceController::class, 'labels'])->name('devices.labels');
    Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
    Route::get('/devices/{device}', [DeviceController::class, 'show'])->name('devices.show');
    Route::patch('/devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
    Route::post('/devices/{device}/status', [DeviceController::class, 'status'])->name('devices.status');
    Route::post('/devices/{device}/deactivate', [DeviceController::class, 'deactivate'])->name('devices.deactivate');
    Route::post('/devices/{device}/activate', [DeviceController::class, 'activate'])->name('devices.activate');

    // Daftar rujukan perangkat (AD-34). {kind} = device-types | issue-categories.
    Route::get('/device-references/{kind}', [DeviceReferenceController::class, 'index'])->name('device-references.index');
    Route::post('/device-references/{kind}', [DeviceReferenceController::class, 'store'])->name('device-references.store');
    Route::patch('/device-references/items/{item}', [DeviceReferenceController::class, 'update'])->name('device-references.update');
    Route::post('/device-references/items/{item}/deactivate', [DeviceReferenceController::class, 'deactivate'])->name('device-references.deactivate');
    Route::post('/device-references/items/{item}/activate', [DeviceReferenceController::class, 'activate'])->name('device-references.activate');
    Route::delete('/device-references/items/{item}', [DeviceReferenceController::class, 'destroy'])->name('device-references.destroy');

    // Kesiapan operasional dan kendala nonperangkat (AD-10).
    Route::get('/readiness', [ReadinessController::class, 'index'])->name('readiness.index');
    Route::post('/meetings/{meeting}/readiness-corrections', [ReadinessController::class, 'correct'])->name('readiness.correct');
    Route::get('/non-device-issues', [ReadinessController::class, 'issues'])->name('non-device-issues.index');
    Route::post('/non-device-issues', [ReadinessController::class, 'storeIssue'])->name('non-device-issues.store');
    Route::get('/non-device-issues/{issue}', [ReadinessController::class, 'showIssue'])->name('non-device-issues.show');
    Route::post('/non-device-issues/{issue}/updates', [ReadinessController::class, 'updateIssue'])->name('non-device-issues.update');

    // Templat unggah siswa (AD-02, AC-AD-02.5).
    Route::get('/students/import-template', [EnrollmentController::class, 'importTemplate'])->name('students.import-template');

    // Kesepakatan & Kalender (AD-06). Kepemilikan objek per sekolah diperiksa di controller (404).
    Route::controller(CalendarController::class)->group(function () {
        Route::get('/national-holidays', 'holidays')->name('national-holidays.index');
        Route::post('/national-holidays', 'storeHoliday')->name('national-holidays.store');
        Route::patch('/national-holidays/{holiday}', 'updateHoliday')->name('national-holidays.update');
        Route::delete('/national-holidays/{holiday}', 'destroyHoliday')->name('national-holidays.destroy');

        Route::get('/schools/{school}/schedule-agreements', 'agreements')->name('schools.schedule-agreements.index');
        Route::post('/schools/{school}/schedule-agreements', 'storeAgreement')->name('schools.schedule-agreements.store');
        Route::get('/schools/{school}/schedule-agreements/{agreement}', 'showAgreement')->name('schools.schedule-agreements.show');
        Route::patch('/schools/{school}/schedule-agreements/{agreement}', 'updateAgreement')->name('schools.schedule-agreements.update');
        Route::post('/schools/{school}/schedule-agreements/{agreement}/revisions', 'reviseAgreement')->name('schools.schedule-agreements.revise');
        Route::get('/schools/{school}/schedule-agreements/{agreement}/blanko', 'downloadBlanko')->name('schools.schedule-agreements.blanko');

        Route::get('/schools/{school}/school-hours', 'schoolHours')->name('schools.school-hours.show');
        Route::put('/schools/{school}/school-hours', 'replaceSchoolHours')->name('schools.school-hours.replace');

        Route::get('/schools/{school}/non-effective-dates', 'nonEffectiveDates')->name('schools.non-effective-dates.index');
        Route::post('/schools/{school}/non-effective-dates', 'storeNonEffectiveDate')->name('schools.non-effective-dates.store');
        Route::put('/schools/{school}/non-effective-dates/{date}', 'updateNonEffectiveDate')->name('schools.non-effective-dates.update');
        Route::delete('/schools/{school}/non-effective-dates/{date}', 'destroyNonEffectiveDate')->name('schools.non-effective-dates.destroy');

        Route::get('/schools/{school}/calendar', 'calendar')->name('schools.calendar');
    });

    // Kelompok dan rencana sesi (AD-04). Kepemilikan objek per sekolah diperiksa di controller (404).
    Route::controller(GroupController::class)->prefix('schools/{school}')->name('schools.')->group(function () {
        Route::get('/group-divisions', 'index')->name('group-divisions.index');
        Route::post('/group-divisions', 'store')->name('group-divisions.store');
        Route::get('/group-divisions/{division}', 'show')->name('group-divisions.show');
        Route::patch('/group-divisions/{division}', 'update')->name('group-divisions.update');
        Route::post('/group-divisions/{division}/propose', 'repropose')->name('group-divisions.propose');
        Route::put('/group-divisions/{division}/draft', 'saveDraft')->name('group-divisions.draft');
        Route::post('/group-divisions/{division}/finalize', 'finalize')->name('group-divisions.finalize');
        Route::post('/group-divisions/{division}/membership-changes', 'changeMembership')->name('group-divisions.membership-changes');
        Route::patch('/group-divisions/{division}/groups/{group}', 'renameGroup')->name('group-divisions.groups.rename');
        Route::get('/session-plan', 'sessionPlan')->name('session-plan.show');
        Route::post('/session-plan', 'calculateSessionPlan')->name('session-plan.calculate');
    });

    // Penyusunan (AD-07) dan penerbitan (AD-08) jadwal per kesepakatan. Kepemilikan objek per sekolah diperiksa di controller (404).
    Route::controller(ScheduleController::class)->prefix('schools/{school}')->name('schools.')->group(function () {
        Route::get('/schedules', 'index')->name('schedules.index');
        Route::post('/schedules', 'store')->name('schedules.store');
        Route::get('/schedules/{schedule}', 'show')->name('schedules.show');
        Route::get('/schedules/{schedule}/tutors', 'tutors')->name('schedules.tutors');
        Route::put('/schedules/{schedule}/rows/{row}', 'assignRow')->name('schedules.rows.assign');
        Route::delete('/schedules/{schedule}/rows/{row}', 'clearRow')->name('schedules.rows.clear');
        Route::post('/schedules/{schedule}/complete', 'complete')->name('schedules.complete');
        Route::get('/schedules/{schedule}/preview', 'preview')->name('schedules.preview');
        Route::post('/schedules/{schedule}/confirm-laptop-check', 'confirmLaptopCheck')->name('schedules.confirm-laptop-check');
        Route::post('/schedules/{schedule}/return-to-draft', 'returnToDraft')->name('schedules.return-to-draft');
        Route::post('/schedules/{schedule}/publish', 'publish')->name('schedules.publish');
        Route::post('/schedules/{schedule}/meetings/{meeting}/reschedule', 'rescheduleMeeting')->name('schedules.meetings.reschedule');
        Route::post('/schedules/{schedule}/meetings/{meeting}/cancel', 'cancelMeeting')->name('schedules.meetings.cancel');
    });

    // Pemantauan target program (AD-03).
    Route::get('/schools/{school}/program-targets', [ProgramTargetController::class, 'index'])->name('schools.program-targets.index');

    // Katalog program (AD-03).
    Route::post('/programs', [ProgramController::class, 'store'])->name('programs.store');
    Route::patch('/programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
    Route::post('/programs/{program}/deactivate', [ProgramController::class, 'deactivate'])->name('programs.deactivate');
    Route::post('/programs/{program}/activate', [ProgramController::class, 'activate'])->name('programs.activate');
    Route::delete('/programs/{program}', [ProgramController::class, 'destroy'])->name('programs.destroy');

    // Tentor (AD-05).
    Route::post('/tutors', [TutorController::class, 'store'])->name('tutors.store');
    Route::patch('/tutors/{tutor}', [TutorController::class, 'update'])->name('tutors.update');
    Route::post('/tutors/{tutor}/status', [TutorController::class, 'changeStatus'])->name('tutors.status.store');
    Route::post('/tutors/{tutor}/invitation', [TutorController::class, 'resendInvitation'])->name('tutors.invitation');
    Route::post('/tutors/{tutor}/distances', [TutorController::class, 'setDistance'])->name('tutors.distances.store');
    Route::delete('/tutors/{tutor}', [TutorController::class, 'destroy'])->name('tutors.destroy');
});

Route::middleware(['auth:sanctum', 'role:admin'])->prefix('schools')->name('api.v1.schools.')->scopeBindings()->group(function () {
    Route::post('/', [SchoolController::class, 'store'])->name('store');
    Route::patch('/{school}', [SchoolController::class, 'update'])->name('update');
    Route::get('/{school}/upcoming-meetings', [SchoolController::class, 'upcomingMeetings'])->name('upcoming-meetings');
    Route::post('/{school}/deactivate', [SchoolController::class, 'deactivate'])->name('deactivate');
    Route::post('/{school}/activate', [SchoolController::class, 'activate'])->name('activate');
    Route::delete('/{school}', [SchoolController::class, 'destroy'])->name('destroy');

    Route::post('/{school}/cooperations', [SchoolCooperationController::class, 'store'])->name('cooperations.store');
    Route::patch('/{school}/cooperations/{cooperation}', [SchoolCooperationController::class, 'update'])->name('cooperations.update');
    Route::post('/{school}/cooperations/{cooperation}/mous', [SchoolCooperationController::class, 'storeMou'])->name('cooperations.mous.store');

    // Peserta dan kelas (AD-02).
    Route::post('/{school}/classes', [EnrollmentController::class, 'storeClass'])->name('classes.store');
    Route::patch('/{school}/classes/{class}', [EnrollmentController::class, 'updateClass'])->name('classes.update');
    Route::delete('/{school}/classes/{class}', [EnrollmentController::class, 'destroyClass'])->name('classes.destroy');
    Route::post('/{school}/enrollment-forms', [EnrollmentController::class, 'storeForm'])->name('enrollment-forms.store');
    Route::post('/{school}/classes/{class}/students', [EnrollmentController::class, 'storeStudent'])->name('classes.students.store');
    Route::post('/{school}/students/import', [EnrollmentController::class, 'importStudents'])->name('students.import');
});

// Perubahan keikutsertaan siswa (AD-02: AC-ADM-02.13, 02.14, 02.17).
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('student-enrollments')->name('api.v1.student-enrollments.')->group(function () {
    Route::post('/{enrollment}/transfer', [EnrollmentController::class, 'transferClass'])->name('transfer');
    Route::post('/{enrollment}/withdraw', [EnrollmentController::class, 'withdrawStudent'])->name('withdraw');
    Route::post('/{enrollment}/reactivate', [EnrollmentController::class, 'reactivateStudent'])->name('reactivate');
});

Route::middleware(['auth:sanctum', 'role:owner'])->name('api.v1.')->group(function () {
    Route::get('/owner/overview', OwnerOverviewController::class)->name('owner.overview');

    // Izin mendesak dan kasus tanpa pengganti (OW-04, OW-05).
    Route::get('/owner/urgent-leaves', [OwnerEscalationController::class, 'urgent'])->name('owner.urgent-leaves.index');
    Route::post('/owner/urgent-leaves/{replacementCase}/approve', [OwnerEscalationController::class, 'approve'])->name('owner.urgent-leaves.approve');
    Route::post('/owner/urgent-leaves/{replacementCase}/reject', [OwnerEscalationController::class, 'reject'])->name('owner.urgent-leaves.reject');
    Route::get('/owner/escalations', [OwnerEscalationController::class, 'escalated'])->name('owner.escalations.index');
    Route::post('/owner/escalations/{replacementCase}/decide', [OwnerEscalationController::class, 'decide'])->name('owner.escalations.decide');

    // Pembukaan kembali laporan Pertemuan (OW-06).
    Route::prefix('owner/meeting-reports')->name('owner.meeting-reports.')->controller(OwnerMeetingReportController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{meetingReport}', 'show')->name('show');
        Route::post('/{meetingReport}/reopen', 'reopen')->name('reopen');
    });

    // Keputusan pengadaan aset (OW-09).
    Route::prefix('owner/procurement-requests')->name('owner.procurement-requests.')->controller(OwnerProcurementController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{procurementRequest}', 'show')->name('show');
        Route::post('/{procurementRequest}/approve', 'approve')->name('approve');
        Route::post('/{procurementRequest}/reject', 'reject')->name('reject');
        Route::post('/{procurementRequest}/revoke', 'revoke')->name('revoke');
        Route::get('/{procurementRequest}/attachments/{attachment}', 'attachment')->name('attachment');
    });
    Route::get('/retention', [RetentionController::class, 'index'])->name('retention.index');
    Route::get('/retention-runs', [RetentionController::class, 'runs'])->name('retention-runs.index');
    Route::post('/retention-runs/dry-run', [RetentionController::class, 'dryRun'])->name('retention-runs.dry-run');
});

Route::middleware(['auth:sanctum', 'role:owner'])->prefix('leave-rejection-reasons')->name('api.v1.leave-rejection-reasons.')->group(function () {
    Route::post('/', [LeaveRejectionReasonController::class, 'store'])->name('store');
    Route::put('/order', [LeaveRejectionReasonController::class, 'reorder'])->name('reorder');
    Route::patch('/{leaveRejectionReason}', [LeaveRejectionReasonController::class, 'update'])->name('update');
    Route::post('/{leaveRejectionReason}/deactivate', [LeaveRejectionReasonController::class, 'deactivate'])->name('deactivate');
    Route::post('/{leaveRejectionReason}/activate', [LeaveRejectionReasonController::class, 'activate'])->name('activate');
    Route::delete('/{leaveRejectionReason}', [LeaveRejectionReasonController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth:sanctum', 'role:owner'])->prefix('honor-components')->name('api.v1.honor-components.')->scopeBindings()->group(function () {
    Route::post('/', [HonorComponentController::class, 'store'])->name('store');
    Route::patch('/{honorComponent}', [HonorComponentController::class, 'update'])->name('update');
    Route::post('/{honorComponent}/rates', [HonorComponentController::class, 'storeRate'])->name('rates.store');
    Route::post('/{honorComponent}/rates/{rate}/cancel', [HonorComponentController::class, 'cancelRate'])->name('rates.cancel');
    Route::post('/{honorComponent}/tier-sets', [HonorComponentController::class, 'storeTierSet'])->name('tier-sets.store');
    Route::post('/{honorComponent}/tier-sets/{tierSet}/cancel', [HonorComponentController::class, 'cancelTierSet'])->name('tier-sets.cancel');
    Route::post('/{honorComponent}/deactivate', [HonorComponentController::class, 'deactivate'])->name('deactivate');
    Route::post('/{honorComponent}/cancel-deactivation', [HonorComponentController::class, 'cancelDeactivation'])->name('cancel-deactivation');
});

Route::middleware(['auth:sanctum', 'role:owner'])->name('api.v1.')->scopeBindings()->group(function () {
    Route::post('/policy-parameters/{policyParameter:key}/versions', [PolicyParameterController::class, 'storeVersion'])
        ->name('policy-parameters.versions.store');
    Route::post('/policy-parameters/{policyParameter:key}/versions/{version}/cancel', [PolicyParameterController::class, 'cancelVersion'])
        ->name('policy-parameters.versions.cancel');
});
