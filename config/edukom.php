<?php

use App\Models\DeviceReferenceItem;
use App\Models\LeaveRejectionReason;
use App\Models\Program;
use App\Models\School;
use App\Models\Tutor;

return [

    /*
    | Penguncian akun setelah login gagal berturut-turut (T0.1, SEC-02).
    */
    'auth' => [
        'max_failed_attempts' => 5,
        'lock_minutes' => 15,
        'login_rate_per_minute' => 10,
    ],

    /*
    | Tanggal mulai berlaku versi awal parameter kebijakan (PolicyParameterSeeder, T1.1).
    */
    'policy_base_date' => env('EDUKOM_POLICY_BASE_DATE', '2026-01-01'),

    /*
    | Tabel yang memakai data referensi: [Model::class => [[tabel, kolom FK], ...]] (T1.4).
    | Dipakai TracksUsage::isUsed() agar data yang sudah dipakai tidak dapat dihapus.
    | Modul pemakai mendaftarkan tabelnya di sini (misalnya izin di T2.5).
    */
    'reference_usage' => [
        LeaveRejectionReason::class => [],
        // Rujukan perangkat (AD-34): pengadaan, inventaris, dan laporan kendala perangkat menambah [tabel, kolom]-nya di sini.
        DeviceReferenceItem::class => [
            ['devices', 'device_type_id'],
            ['procurement_request_items', 'device_type_id'],
            ['device_issue_reports', 'category_id'],
        ],
        // Program yang sudah dipilih pada kesepakatan atau jadwal hanya dapat dinonaktifkan (AC-AD-03.2).
        Program::class => [
            ['schedule_agreement_rows', 'program_id'],
            ['meetings', 'program_id'],
        ],
        // Tentor: modul penugasan (AD-07), izin, dan honorarium menambah [tabel, kolom]-nya di sini.
        Tutor::class => [
            ['schedule_rows', 'tutor_id'],
            ['schedule_rows', 'second_tutor_id'],
        ],
        // Sekolah yang sudah dipakai tidak dapat dihapus, hanya dinonaktifkan (AC-AD-01.9).
        // Modul peserta, jadwal, presensi, dan distribusi menambah [tabel, kolom] miliknya di sini.
        School::class => [
            ['school_cooperations', 'school_id'],
            ['school_classes', 'school_id'],
            ['enrollment_forms', 'school_id'],
            ['student_enrollments', 'school_id'],
            // Kesepakatan & Kalender (AD-06).
            ['schedule_agreements', 'school_id'],
            ['school_hours', 'school_id'],
            ['non_effective_dates', 'school_id'],
            // Kelompok dan rencana sesi (AD-04).
            ['group_divisions', 'school_id'],
            ['session_plans', 'school_id'],
            // Jadwal (AD-07).
            ['schedules', 'school_id'],
            ['meetings', 'school_id'],
            // Lokasi perangkat (AD-30).
            ['devices', 'school_id'],
        ],
    ],

    /*
    | Sumber berkas yang dibersihkan sesuai masa simpan (T1.5): [jenis => [Model::class, kolom_tanggal, kolom_berkas]].
    | Jenis dari RetentionCatalog. Berkas dihapus dari disk bawaan dan kolomnya dikosongkan; barisnya tetap ada.
    | audit_log ditangani khusus (AuditPurger). Modul presensi, izin, serah terima, dan slip mendaftarkan sumbernya di sini.
    */
    'retention_targets' => [],

    /*
    | Password akun bawaan untuk DatabaseSeeder (hanya APP_ENV=local).
    */
    'seed' => [
        'owner_password' => env('SEED_OWNER_PASSWORD'),
        'admin_password' => env('SEED_ADMIN_PASSWORD'),
    ],

];
