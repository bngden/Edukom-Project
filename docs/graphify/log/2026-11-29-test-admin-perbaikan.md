# TASK 2026-11-29 — Test Admin pertama kali dijalankan, 11 kegagalan diperbaiki

- **Status:** selesai — run 3: 286 lulus, 0 gagal
- **Tujuan:** Menjalankan test Data Induk Admin (izin user, ke `db_edukom` bersama) dan memperbaiki yang gagal.
- **Perubahan:**
  - Migration Data Induk: 4 nama indeks > 64 karakter diberi nama eksplisit (penyebab `migrate:fresh` gagal berulang).
  - Bug kode: `StudentEnrollments::activeOn` (siswa Keluar hilang di semua tanggal), `Tutors::changeStatus` (`reason_code` tak ada → 500), rute ubah cakupan program (scoped binding ke relasi tak ada → 500; kini `withoutScopedBindings` + cek kepemilikan di `ProgramAssignments::changeCoverage`), "pakai siswa yang ada" (duplikat unik → 500; kini `StudentMatcher::resolveEnrollment` diperiksa ulang).
  - Test diperbaiki: urutan MoU, ganti peran di tengah test, `assertSeeInOrder` + `&`, cek "belum tersedia" hanya di nav, data untuk dialog tambah siswa. +1 test.
  - Hasil run 2: 300 lulus, 11 gagal.
- **File terkait:** database/migrations/2026_11_28_00000{2,3,5}_*.php, app/Domain/Enrollment/{StudentEnrollments,StudentMatcher}.php, app/Domain/Tutor/Tutors.php, app/Domain/Program/ProgramAssignments.php, app/Http/Controllers/{Api/V1,Web/Admin}/ProgramController.php, routes/{api,web}.php (tambahan), tests/Feature/{Tutor/TutorTest,School/SchoolCooperationTest,Enrollment/EnrollmentTest,Web/AdminPagesTest}.php, docs/PROGRESS.md
- **Catatan lanjutan:** run 3 (5 file) 286 lulus 0 gagal. `db:seed` dijalankan (izin): 2 akun, 36 parameter, 4 komponen honor, 4 alasan; semua migration Ran. Sisa: seluruh suite belum dijalankan. Test ~45 menit karena DB online.
