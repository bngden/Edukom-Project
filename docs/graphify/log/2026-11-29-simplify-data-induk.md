# TASK 2026-11-29 — /simplify Data Induk Admin

- **Status:** selesai (test belum dijalankan: DB test = `db_edukom` bersama)
- **Tujuan:** Merapikan kode Admin/Data Induk (reuse, penyederhanaan, efisiensi, altitude) tanpa mengubah perilaku dan tanpa menyentuh file di luar wilayah Admin.
- **Perubahan:**
  - Aturan "boleh dihapus" satu tempat: `Schools::canDelete`, `Tutors::canDelete`, dipakai `delete()` dan halaman detail (sebelumnya disalin di Blade). Sekolah: cukup `isUsed()` karena kerja sama sudah ada di registry.
  - `NameNormalizer::squish` dan `NameNormalizer::blankToNull` publik; salinan privat `squish()` di SchoolClasses dan `clean()` di StudentMatcher + StudentEnrollments dihapus.
  - Tanggal dan km di view/Domain Admin memakai `App\Support\Format::date(..., short: true)` / `Format::km`.
  - Query lebih hemat: detail tentor tidak lagi memuat `distances.school`; index Sekolah Mitra (web) tanpa `withCount('mous')`; tab Formulir memuat `supersedes.classes` sekaligus (N+1 hilang) dan tidak memuat `creator`.
  - Kode mati: parameter `$match` di `StudentEnrollments::createEnrollment`, `$exceptId` di `SchoolDuplicates::candidatesFor`, kunci `group` di `AdminMenu::items()`; `take(0)` → `new Collection`; tipe kembali `mixed` → `Collection`.
- **File terkait:** app/Domain/Admin/AdminMenu.php, app/Domain/Enrollment/{EnrollmentForms,SchoolClasses,StudentEnrollments,StudentMatcher}.php, app/Domain/Matching/NameNormalizer.php, app/Domain/School/{SchoolDuplicates,Schools,SchoolCooperations}.php, app/Domain/Tutor/Tutors.php, app/Http/Controllers/Web/Admin/{SekolahMitra,Tentor,PesertaKelas}Controller.php, resources/views/admin/{peserta-kelas,sekolah-mitra/show,tentor/show}.blade.php
- **Catatan lanjutan (dilewati, perlu keputusan/izin):**
  - Butuh file bersama atau di luar wilayah: penanganan `_bag` umum untuk ValidationException (`bootstrap/app.php`), memoize `isUsed()` di model, scope status tentor di model, `castDecimals` di `CastsFormNumbers`, partial topbar bersama Owner/Admin, `Format::km` di `TutorSchoolDistance::label()` (model).
  - Refactor besar yang layak jadi task sendiri: query daftar bersama Api/Web (`Schools::search`, `Tutors::search`), komponen `<x-dialog>`/`<x-field-error>`, helper aktif/nonaktif + hapus bersama (pola `LeaveRejectionReasons`), helper subjek audit sekolah, helper tahun ajaran, `participantCountsFor` batch, filter status tentor di DB.
  - Perubahan perilaku (tidak dikerjakan): paginasi daftar formulir, `DeactivateProgramRequest` (validasi baru).
