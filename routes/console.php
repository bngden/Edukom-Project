<?php

use App\Domain\Attendance\AttendanceCheckIns;
use App\Domain\Attendance\AttendanceValidation;
use App\Domain\Attendance\TutorClarifications;
use App\Domain\FollowUp\FollowUpSync;
use App\Domain\Payroll\PayrollSubmission;
use App\Domain\Procurement\ProcurementDecisions;
use App\Domain\Replacement\Replacements;
use App\Domain\Replacement\SubstituteRequests;
use App\Domain\Tutor\LessonPlans;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pembersihan masa simpan (OW-15), di luar jam kerja.
Schedule::command('edukom:purge-retention')
    ->dailyAt('02:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

// Kesiapan perangkat Pertemuan dalam jendela peringatan masuk Daftar Tindak Lanjut (AD-10).
Schedule::command('edukom:sync-readiness')
    ->hourly()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

// Butir Daftar Tindak Lanjut bersumber data: siswa belum ditempatkan, target, pengingat tanggal, Kasus Penggantian (AD-15).
Schedule::call(fn () => FollowUpSync::run())
    ->name('edukom:sync-follow-ups')
    ->everyFifteenMinutes()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('edukom:sync-obligations')
    ->dailyAt('01:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::call(fn () => ProcurementDecisions::sendReminders())
    ->name('edukom:procurement-reminders')
    ->hourly()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::call(fn () => PayrollSubmission::sendReminders())
    ->name('edukom:payroll-reminders')
    ->hourly()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::call(fn () => Replacements::sendDecisionReminders())
    ->name('edukom:replacement-reminders')
    ->everyFiveMinutes()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::call(function () {
    SubstituteRequests::syncInactiveCases();
    SubstituteRequests::expireOverdue();
})
    ->name('edukom:substitute-requests')
    ->everyFiveMinutes()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::call(function () {
    AttendanceValidation::markAbsent();
    AttendanceValidation::run();
})
    ->name('edukom:attendance-validation')
    ->everyFifteenMinutes()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

// Pengingat presensi pulang bagi tentor yang belum pulang (TN-14).
Schedule::call(fn () => AttendanceCheckIns::sendCheckoutReminders())
    ->name('edukom:checkout-reminders')
    ->everyFiveMinutes()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

// Pengingat materi rencana yang belum terisi setelah tenggat (TN-03).
Schedule::call(fn () => LessonPlans::sendReminders())
    ->name('edukom:lesson-plan-reminders')
    ->hourly()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

// Pengingat sesi Perlu Klarifikasi menjelang cut-off penggajian (TN-15).
Schedule::call(fn () => TutorClarifications::sendReminders())
    ->name('edukom:clarification-reminders')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

// Sinkronisasi libur nasional dan cuti bersama dari API Indonesia; gagal tidak mengubah data yang ada.
Schedule::command('holidays:sync')
    ->name('edukom:holidays-sync')
    ->monthlyOn(1, '02:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
