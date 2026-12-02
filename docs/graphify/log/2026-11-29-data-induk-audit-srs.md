# TASK 2026-11-29 — Audit Data Induk terhadap SRS dan perbaikan 4 celah

- **Status:** sebagian (kode selesai; test ditulis belum dijalankan, migration belum dijalankan)
- **Tujuan:** Mencocokkan Data Induk Admin (AD-01, AD-02, AD-03, AD-05) dengan AC di SRS revisi dan SRS lama, lalu menutup celah yang sudah dapat dipenuhi tanpa modul lain.
- **Perubahan:**
  - AC-AD-01.2 / AC-ADM-01.4: alasan tetap membuat sekolah mirip diperiksa di server (`SchoolDuplicates::assertResolved` dari `Schools::create`); sebelumnya hanya UI.
  - AC-ADM-01.3: kandidat ganda = nama tersamakan identik (lintas wilayah) atau beda ≤ 2 huruf (Levenshtein) pada kabupaten/kota sama; respons `/schools/duplicates` menambah `match_reason`.
  - AC-ADM-01.11: sekolah nonaktif ditolak pada kelas, formulir, penetapan program baru → 409 `SCHOOL_INACTIVE` (`Schools::assertActive`).
  - AC-AD-05.1: koordinat domisili tentor wajib.
  - +7 test Data Induk (total 133).
- **File terkait:** app/Domain/School/SchoolDuplicates.php, app/Domain/School/Schools.php, app/Domain/Enrollment/EnrollmentForms.php, app/Domain/Enrollment/SchoolClasses.php, app/Domain/Program/ProgramAssignments.php, app/Http/Requests/Api/V1/TutorRules.php, app/Http/Requests/Api/V1/StoreSchoolRequest.php, app/Http/Controllers/Api/V1/SchoolController.php, resources/views/admin/sekolah-mitra/index.blade.php, resources/views/admin/tentor/index.blade.php, resources/views/admin/tentor/show.blade.php, tests/Feature/{School,Tutor,Enrollment,Program}/*Test.php, docs/PROGRESS.md
- **Catatan lanjutan:**
  - Test belum dijalankan: `db:show --env=testing` menunjuk `db_edukom` bersama; perlu `db_edukom_test`.
  - 5 migration Data Induk masih Pending.
  - Koordinat sekolah tetap opsional (asumsi, lihat PROGRESS.md).
  - Masih menunggu modul lain: Pertemuan (AD-07), kalender (AD-06), Kelompok (AD-04), impor XLSX (paket baru).
