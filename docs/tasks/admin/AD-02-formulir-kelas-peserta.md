# PRD AD-02 — Pengelolaan Formulir, Kelas, dan Peserta

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-02 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/peserta-kelas` |
| Task | TA-R2 |
| Status | 🟡 kode selesai 2026-12-07, menunggu uji manual |
| 2026-12-07 | Uji otomatis: perbaikan galat 500 halaman Peserta & Kelas (`@php` sebaris) dan pembacaan baris judul CSV; test peserta, impor, pencocokan lulus |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-02 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk mencatat formulir pendataan, daftar kelas, dan siswa untuk satu sekolah pada satu tahun ajaran. Formulir memuat sekolah, tahun ajaran, tanggal penerimaan, kelas yang diikutsertakan, dan berkas formulir. Kelas memuat nama kelas dan tingkat kelas. Siswa memuat nama, kelas, dan tanggal mulai ikut (wajib), serta NIS dan NISN (opsional). Admin mendaftarkan siswa satu per satu atau mengunggah berkas sesuai templat. Pada unggahan berkas, sistem menyimpan baris yang benar dan menampilkan baris yang ditolak beserta nomor baris dan alasannya. Sistem menolak siswa baru dengan NISN yang sudah terdaftar di sistem, lalu Admin memilih memakai data siswa yang sudah ada. Sistem menolak NIS yang sama dengan siswa lain di sekolah yang sama. Siswa dengan nama dan kelas yang sama ditandai sebagai kemungkinan ganda, dan Admin memutuskan memakai data lama atau menyimpannya sebagai siswa baru.

Sistem juga menyediakan pencatatan tiga jenis perubahan keikutsertaan siswa: pindah kelas, keluar, dan kembali ikut. Setiap perubahan wajib memuat tanggal berlaku dan sumber konfirmasi dari sekolah. Perubahan tidak menghapus riwayat absensi, nilai, dan portofolio siswa sebelum tanggal berlaku. Kelompok siswa tersebut, serta Pertemuan kelompok itu yang tanggalnya sama dengan atau setelah tanggal berlaku dan laporannya belum dikirim, diberi penanda Perlu Ditinjau.

## 2. User story

**AD-02.1** Sebagai Admin, saya ingin mencatat formulir pendataan sekolah beserta kelas yang diikutsertakan dan berkas formulirnya agar dasar pendataan peserta tersimpan.

**AD-02.2** Sebagai Admin, saya ingin menyiapkan kelas dengan nama dan tingkat kelasnya agar siswa ditempatkan pada kelas yang benar.

**AD-02.3** Sebagai Admin, saya ingin mendaftarkan siswa satu per satu atau melalui unggahan berkas, dan melihat baris yang ditolak beserta alasannya, agar pendaftaran banyak siswa cepat dan datanya tidak ganda.

**AD-02.4** Sebagai Admin, saya ingin mencatat perpindahan kelas, siswa keluar, dan siswa yang kembali ikut dengan tanggal berlaku dan sumber konfirmasi sekolah agar daftar peserta akurat tanpa menghapus riwayat.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-02.1 | Formulir wajib memuat sekolah, tahun ajaran, tanggal penerimaan, kelas yang diikutsertakan, dan berkas formulir. Perubahan kelas yang diikutsertakan dicatat sebagai formulir perbaikan tanpa menghapus formulir lama. | ✅ | `EnrollmentForms::create` + formulir perbaikan (`supersedes_id`). |
| AC-AD-02.2 | Kelas wajib memuat nama kelas dan tingkat kelas. Siswa wajib memuat nama, kelas, dan tanggal mulai ikut, sedangkan NIS dan NISN bersifat opsional. | ✅ | Nama, kelas, tanggal mulai wajib (`started_on` kini `required`, tidak lagi diisi hari ini); NIS/NISN opsional. |
| AC-AD-02.3 | Sistem menolak siswa baru dengan NISN yang sudah terdaftar di sistem, lalu Admin memilih memakai data siswa yang sudah ada. Sistem menolak NIS yang sama dengan siswa lain di sekolah yang sama. | ✅ | NISN terdaftar → `NisnRegistered` (409 `STUDENT_NISN_EXISTS`), hanya "Pakai data siswa yang ada"; `create_new` 422. NIS dipakai siswa lain di sekolah sama → `Rejected`/`NisTaken` (422 `STUDENT_NIS_TAKEN`). |
| AC-AD-02.4 | Siswa dengan nama dan kelas yang sama ditandai sebagai kemungkinan ganda, dan Admin memutuskan memakai data lama atau menyimpannya sebagai siswa baru. Pendaftaran berulang tidak menghasilkan siswa ganda. | ✅ | Nama (disamakan penulisannya) + kelas sama → `PossibleDuplicate` (409); pakai data lama = Sudah Terdaftar, atau simpan baru dengan sumber konfirmasi. Aturan "beda tipis" dihapus. |
| AC-AD-02.5 | Pada unggahan berkas sesuai templat, baris yang benar tersimpan, sedangkan baris yang ditolak ditampilkan beserta nomor baris dan alasannya agar dapat diperbaiki tanpa mengulang baris yang sudah benar. | ✅ | CSV (keputusan user): `StudentImport`, templat `nama;kelas;tanggal_mulai;nis;nisn`, maks. 500 baris; baris benar tersimpan, baris ditolak/perlu keputusan dilaporkan dengan nomor baris + alasan; unggah ulang tidak ganda. |
| AC-AD-02.6 | Siswa tercatat untuk satu tahun ajaran sehingga tidak perlu didaftarkan ulang pada semester kedua. | ✅ | Satu pendaftaran per tahun ajaran. |
| AC-AD-02.7 | Perubahan keikutsertaan siswa terdiri dari pindah kelas, keluar, dan kembali ikut. Setiap perubahan wajib memuat tanggal berlaku dan sumber konfirmasi dari sekolah, dan tidak menghapus riwayat absensi, nilai, dan portofolio sebelum tanggal berlaku. | ✅ | `EnrollmentChanges` pindah/keluar/kembali + periode. |
| AC-AD-02.8 | Siswa hanya muncul pada daftar hadir, penilaian, dan rekap untuk tanggal saat ia mengikuti pembelajaran. | ✅ | `StudentEnrollments::activeOn`. |
| AC-AD-02.9 | Perubahan keikutsertaan siswa memberi penanda Perlu Ditinjau pada kelompok siswa tersebut dan pada Pertemuan kelompok itu yang tanggalnya sama dengan atau setelah tanggal berlaku dan laporannya belum dikirim, pada Daftar Tindak Lanjut (AD-15). | ✅ | `EnrollmentChanges` pindah kelas/keluar/aktif kembali → Pertemuan kelompok siswa sejak tanggal berlaku ditandai (cause `enrollment`). Penanda pada kelompok sendiri tampil lewat butir Pertemuannya. |

## 4. Kondisi kode saat ini (branch `feat/ui-admin`)

- Tabel `school_classes`, `enrollment_forms(+_classes)`, `students`, `student_enrollments`, `student_enrollment_changes`, `student_enrollment_periods`.
- Domain `app/Domain/Enrollment/*`: `StudentMatcher` (aturan revisi 1–4), `StudentImport` (CSV), `EnrollmentChanges`; halaman `/admin/peserta-kelas` (3 tab, dialog Tambah siswa dengan perbandingan siswa lama, dialog Unggah berkas, hasil unggah).
- Test `tests/Feature/Enrollment/*` (+`StudentImportTest`). **Belum dijalankan** — uji manual user (TA-R2).

## 5. Pekerjaan (celah terhadap revisi)

- [x] Ubah `StudentMatcher` ke aturan revisi: NISN terdaftar → tolak + tawarkan siswa lama; NIS sama di sekolah sama → tolak; nama + kelas sama → Kemungkinan Ganda (Admin pilih pakai lama / simpan baru).
- [x] UI: dialog pilihan "Pakai data siswa yang ada" / "Simpan sebagai siswa baru" (perbandingan berdampingan, baris penyebab ditandai).
- [x] Unggah berkas templat (CSV, keputusan user 2026-12-07) dengan laporan baris ditolak + alasan.
- [x] Tanggal mulai ikut wajib (tidak lagi otomatis hari ini).

## 6. Rancangan data

Tidak ada perubahan tabel wajib. Tambah indeks unik bersyarat tidak dipakai (aturan di Domain agar pesan jelas).

## 7. API dan halaman

- `POST /schools/{s}/classes/{c}/students`: 409 `STUDENT_NISN_EXISTS` / `STUDENT_POSSIBLE_DUPLICATE` / `STUDENT_CLASS_MISMATCH` (berisi siswa lama, `allows_new_student`), 422 `STUDENT_NIS_TAKEN`
- `POST /schools/{s}/students/import` → `{ saved, already, rejected: [{row, name, reasons}] }` · `GET /students/import-template`
- Halaman `/admin/peserta-kelas` (+ `POST /admin/peserta-kelas/{s}/siswa/impor`, `GET /admin/peserta-kelas/templat-siswa.csv`)

## 8. Ditunda / ketergantungan

- ⏸ Penanda Perlu Ditinjau pada kelompok & Pertemuan → TA-R7.

## 9. Test wajib

Selain test per AC di bawah, setiap endpoint diuji dengan dataset peran (`all_roles_except_owner_admin` dsb.).

Ditulis di TA-R2, **belum dijalankan** (uji manual user):

- [x] NISN terdaftar ditolak dengan data siswa lama; pakai data lama berhasil.
- [x] NIS sama dalam sekolah ditolak, beda sekolah boleh.
- [x] Nama + kelas sama → kemungkinan ganda; pendaftaran berulang tidak ganda.
- [x] Impor: baris benar tersimpan, baris salah dilaporkan dengan nomor baris.
- [x] Matriks akses.

## 10. Pertanyaan terbuka

- ~~Format templat unggah~~ → **CSV saja** (keputusan user 2026-12-07).

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-07 | TA-R2: aturan identitas revisi, tanggal mulai wajib, unggah CSV; status AC diperbarui; menunggu uji manual |
| 2026-12-07 | Uji otomatis: perbaikan galat 500 halaman Peserta & Kelas (`@php` sebaris) dan pembacaan baris judul CSV; test peserta, impor, pencocokan lulus |
| 2026-12-08 | TA-R7: penanda Perlu Ditinjau ke Daftar Tindak Lanjut |
