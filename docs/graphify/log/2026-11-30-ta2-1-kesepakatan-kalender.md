# TASK 2026-11-30 — TA2.1 Kesepakatan & Kalender (AD-06 / ADM-07)

- **Status:** sebagian (kode selesai; migration Pending; 23 test ditulis, belum dijalankan)
- **Tujuan:** Admin mencatat kesepakatan jadwal, jam sekolah, libur nasional, dan tanggal tidak efektif sebagai dasar penyusunan jadwal (TA2.3).
- **Perubahan:**
  - Migration 7 tabel kalender; Domain `app/Domain/Calendar` (ClockTime, SchoolCalendar, ScheduleAgreements, SchoolHours, NationalHolidays, NonEffectiveDates).
  - Jam: rentang setengah terbuka, sesi harus muat utuh dalam satu rentang (tidak terpotong istirahat), durasi dari parameter, Belum Diperiksa bila data kosong; kesepakatan di luar jam sekolah = peringatan.
  - Kesepakatan hanya direvisi (versi baru merujuk lama); kelas wajib dari formulir sekolah terbaru.
  - API 15 rute + halaman 4 tab; sekolah/kelas yang dipakai tidak dapat dihapus.
- **File terkait:** database/migrations/2026_11_30_000001_create_schedule_calendar_tables.php, app/Domain/Calendar/*, app/Models/{SchoolHour,NationalHoliday,ScheduleAgreement,ScheduleAgreementSlot,NonEffectiveDate,NonEffectiveDateTarget}.php, app/Enums/{Weekday,NonEffectiveScope}.php, app/Http/Requests/Api/V1/{CalendarRules,*ScheduleAgreement*,ReplaceSchoolHoursRequest,*NationalHoliday*,StoreNonEffectiveDateRequest}.php, app/Http/Requests/Web/Admin/{AgreementFormInput,*Agreement*,ReplaceHoursFormRequest,StoreHolidayFormRequest,StoreNonEffectiveFormRequest}.php, app/Http/Resources/V1/{ScheduleAgreement,NonEffectiveDate}Resource.php, app/Http/Controllers/Api/V1/CalendarController.php, app/Http/Controllers/Web/Admin/KesepakatanKalenderController.php, resources/views/admin/kesepakatan-kalender.blade.php, resources/views/admin/partials/agreement-dialog.blade.php, routes/{api,web}.php, config/edukom.php, app/Domain/Enrollment/SchoolClasses.php, app/Domain/Admin/AdminMenu.php, database/factories/*, tests/Feature/Admin/CalendarTest.php, docs/{PROGRESS,TASK_ADMIN}.md
- **Catatan lanjutan:** penanda Perlu Ditinjau (AC-AD-06.4) di TA2.3; migration dan test menunggu izin; berikutnya TA2.2 (AD-04 Kelompok) memakai jam sekolah untuk Qmaks.
- **Run test 2026-11-30 (izin user, `db_edukom`):** 64 lulus, 7 gagal (2 jam 45 menit). Perbaikan: `@php(...)` satu baris di dalam `@if`/`@foreach` → blok `@php ... @endphp` (halaman 500); `is_current` memakai `when(relationLoaded)` bukan `whenLoaded`; path galat test; seeder test hanya `session_duration_minutes`. Menunggu run ulang `CalendarTest` dan `db:seed` (izin).
- **Run ulang `CalendarTest` (izin user):** 29 lulus, 0 gagal (13,7 menit). Status TA2.1: test lulus; tinggal commit. TA0.1 juga lulus (11/11).
- **db:seed (izin user):** 2 akun, 36 parameter, 4 komponen honor, 4 alasan; 0 migration Pending.
