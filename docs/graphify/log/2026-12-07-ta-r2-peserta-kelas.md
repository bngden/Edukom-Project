# TASK 2026-12-07 — TA-R2 Revisi AD-02 Formulir, Kelas, dan Peserta (SRS 07-12)

- **Status:** sebagian (kode selesai; test ditulis, belum dijalankan — menunggu uji manual user)
- **Tujuan:** Menyesuaikan pendaftaran siswa dengan SRS revisi 2026-12-07 (PRD `docs/tasks/admin/AD-02-formulir-kelas-peserta.md`).
- **Perubahan:**
  - `StudentMatcher` aturan revisi: NISN terdaftar → tolak siswa baru + pakai data lama; NIS dipakai siswa lain di sekolah sama → Ditolak; nama + kelas sama → Kemungkinan Ganda. Hapus aturan "beda tipis" dan `ConflictingIdentity`.
  - `StudentMatchResult::Rejected`, `StudentHoldReason::{NisnRegistered,NisTaken}` + `code()`, `StudentMatch::{rejected,needsAttention,allowsNewStudent}`; `started_on` wajib.
  - Unggah CSV `StudentImport` (API + web, templat), laporan baris ditolak dengan nomor baris + alasan.
  - Halaman Peserta & Kelas: dialog perbandingan siswa lama, dialog unggah 3 langkah, blok hasil unggah; ikon `upload_file`, `download`.
  - Perbaikan bug TA-R1: `School::deviceSourceFor()` (enum dibungkus dua kali) — seeder demo dijalankan ulang dan berhasil.
- **File terkait:** app/Domain/Enrollment/{StudentMatcher,StudentMatch,StudentEnrollments,StudentImport}.php; app/Enums/{StudentHoldReason,StudentMatchResult}.php; app/Http/Controllers/{Api/V1/EnrollmentController,Web/Admin/PesertaKelasController}.php; app/Http/Requests/Api/V1/{StoreStudentRequest,ImportStudentsRequest}.php; app/Http/Requests/Web/Admin/ImportStudentsFormRequest.php; routes/{api,web}.php; resources/views/admin/peserta-kelas.blade.php; resources/svg/icons/{upload_file,download}.svg; app/Models/School.php; tests/Feature/Enrollment/{StudentMatcherTest,EnrollmentTest,StudentImportTest}.php; docs/tasks/admin/{README,AD-02-formulir-kelas-peserta}.md; docs/PROGRESS.md
- **Catatan lanjutan:** `php artisan test --filter="Enrollment|StudentMatcher|StudentImport"` belum dijalankan. Ditunda AC-02.9 (TA-R7). Berikutnya TA-R3 (AD-05). Kendala uji manual TA-R1 dari user belum dibahas.
