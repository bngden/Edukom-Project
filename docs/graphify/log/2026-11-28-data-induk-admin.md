# TASK 2026-11-28 — Data Induk Admin: Sekolah Mitra, Peserta & Kelas, Program, Tentor (dicatat ulang 2026-11-29)

- **Status:** sebagian (kode + UI selesai; test belum dijalankan; migration Pending; AD-04 belum ada)
- **Tujuan:** Membangun Data Induk modul Administrasi Pembelajaran fullstack (DB, API `/api/v1`, halaman Blade Admin) untuk AD-01, AD-02, AD-03, AD-05.
- **Perubahan:**
  - **AD-01 Sekolah Mitra:** profil sekolah (NPSN unik, pencarian sebelum tambah, deteksi sekolah mirip, lokasi + batas area dengan audit, radius awal dari parameter 150 m), kerja sama per periode (tanpa irisan, di dalam tahun ajaran, status dari tanggal, batal dengan alasan), MoU berversi, hapus hanya bila belum dipakai.
  - **AD-02 Peserta & Kelas:** kelas (unik per sekolah+tahun ajaran, tingkat 1–6), formulir + formulir perbaikan, pendaftaran siswa dengan pencocokan aturan a–f (`StudentMatcher`, `NameNormalizer`), perubahan keikutsertaan (pindah kelas, keluar, aktif kembali) dengan riwayat periode aktif.
  - **AD-03 Program:** katalog (kode unik, tingkat sasaran, target pertemuan), penetapan per sekolah/semester dengan cakupan kelas bertanggal berlaku, status Belum Lengkap/Siap.
  - **AD-05 Tentor:** profil, status bertanggal (Keluar/Cuti/Lainnya; Cuti kembali otomatis), jarak manual + perkiraan garis lurus, rekening dan koordinat hanya untuk Admin.
  - 5 migration baru, 12 enum, 15 model, factory, Resource, FormRequest API + Web.
  - File bersama yang ditambah: `routes/api.php`, `routes/web.php`, morph map (`AppServiceProvider`), `config/edukom.php` (`reference_usage`).
- **File terkait:** database/migrations/2026_11_28_00000{1..5}_*.php; app/Domain/{School,Enrollment,Matching,Program,Tutor}/*.php; app/Enums/*; app/Models/{School,SchoolCooperation,SchoolCooperationMou,SchoolClass,Student,StudentEnrollment,StudentEnrollmentChange,StudentEnrollmentPeriod,EnrollmentForm,Program,ProgramAssignment,ProgramAssignmentClass,Tutor,TutorStatusChange,TutorSchoolDistance}.php; app/Http/Controllers/Api/V1/{School,SchoolCooperation,Enrollment,Program,Tutor}Controller.php; app/Http/Controllers/Web/Admin/{SekolahMitra,PesertaKelas,Program,Tentor}Controller.php; app/Http/Requests/{Api/V1,Web/Admin}/*; resources/views/admin/{sekolah-mitra,tentor}/*, peserta-kelas.blade.php, program.blade.php; tests/Feature/{School,Enrollment,Program,Tutor}/*
- **Catatan lanjutan:**
  - 5 migration Pending; 126 test (saat itu) ditulis, belum dijalankan.
  - Belum: AD-04 Kelompok, impor siswa XLSX (paket baru), penanda Perlu Ditinjau dan daftar Pertemuan (butuh AD-07), akun tentor (ditunda user).
  - Lanjutan audit: `2026-11-29-data-induk-audit-srs.md`.
- **Catatan:** log ini dibuat menyusul pada 2026-11-29; sumber: `docs/PROGRESS.md`.
