# PRD AD-03 — Pengelolaan Katalog Program dan Pemantauan Target

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-03 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/program` |
| Task | TA-R4 (katalog di kesepakatan), TA-R8 (pemantauan target) |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-03 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin berupa katalog program pembelajaran Edukom. Program memuat kode, nama, tingkat kelas sasaran, dan target jumlah Pertemuan per semester. Admin menambah, mengubah, dan menonaktifkan program. Sistem menolak kode program yang sudah dipakai program lain. Program yang sudah dipilih pada kesepakatan tidak dapat dihapus dan hanya dinonaktifkan. Katalog harus memuat seluruh pilihan program yang tercantum pada blangko, dan Admin memilih program dari katalog saat mencatat kesepakatan dengan sekolah.

Sistem juga harus menampilkan, untuk setiap kelompok pada setiap program yang disepakati per semester, tiga angka: target Pertemuan, jumlah Pertemuan berstatus Terbit, dan jumlah Pertemuan dengan laporan Terlaksana. Sistem menampilkan peringatan Target Belum Terpenuhi apabila jumlah Pertemuan berstatus Terbit kurang dari target, serta menyediakan tautan ke berkas kurikulum sekolah yang diunggah tentor.

## 2. User story

**AD-03.1** Sebagai Admin, saya ingin mengelola katalog program dengan kode, nama, tingkat kelas sasaran, dan target Pertemuan per semester agar setiap program memiliki acuan yang baku.

**AD-03.2** Sebagai Admin, saya ingin katalog memuat seluruh pilihan program pada blangko dan program dipilih dari katalog saat mencatat kesepakatan agar program pada kesepakatan seragam dan tidak diketik ulang.

**AD-03.3** Sebagai Admin, saya ingin melihat target Pertemuan, jumlah Pertemuan berstatus Terbit, dan jumlah Pertemuan dengan laporan Terlaksana pada setiap kelompok serta peringatan Target Belum Terpenuhi agar penyesuaian jadwal dapat dilakukan lebih awal.

**AD-03.4** Sebagai Admin, saya ingin membuka berkas kurikulum sekolah yang diunggah tentor agar acuan sekolah dapat saya periksa.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-03.1 | Program wajib memuat kode, nama, tingkat kelas sasaran, dan target jumlah Pertemuan per semester. Sistem menolak kode program yang sudah dipakai program lain. | ✅ | `Programs` (kode unik, min/max tingkat, `planned_meetings`). |
| AC-AD-03.2 | Program yang sudah dipilih pada kesepakatan tidak dapat dihapus dan hanya dapat dinonaktifkan. | ✅ | "Dipakai" = dipilih pada `schedule_agreement_rows` atau `meetings` (`reference_usage`); hapus → 409 `REFERENCE_IN_USE`. |
| AC-AD-03.3 | Katalog memuat seluruh pilihan program yang tercantum pada blangko. Program dipilih dari katalog dan tidak diketik ulang. | 🟡 | Program dipilih dari katalog (dropdown program aktif) pada baris kesepakatan ✅. Isi katalog resmi sesuai blangko menunggu daftar dari user (sementara 3 program contoh). |
| AC-AD-03.4 | Untuk setiap kelompok pada setiap program yang disepakati per semester, Admin melihat target Pertemuan, jumlah Pertemuan berstatus Terbit, dan jumlah Pertemuan dengan laporan Terlaksana. | 🟡 | TA-R8: target dan Terbit ✅ (`ProgramTargets`, panel Pemantauan Target di `/admin/program`, `GET /schools/{s}/program-targets`). Terlaksana ditampilkan "Belum tersedia" (`completed` = null) sampai laporan Pertemuan ada (TN-07). |
| AC-AD-03.5 | Sistem menampilkan peringatan Target Belum Terpenuhi apabila jumlah Pertemuan berstatus Terbit kurang dari target. | ✅ | TA-R8: lencana merah "Target Belum Terpenuhi · kurang N" per baris dan hitungan di panel bila jadwal sudah Terbit; sebelum terbit lencana kuning "Belum terbit · kurang N"; hanya tampil di panel, belum menjadi butir Daftar Tindak Lanjut (keputusan user 2026-12-08). |
| AC-AD-03.6 | Admin membuka berkas kurikulum sekolah yang diunggah tentor melalui tautan yang tersedia. | ✅ | Tautan "Kurikulum vN" pada pemantauan target `/admin/program` (TT4.2). |

## 4. Kondisi kode saat ini (branch `feat/ui-admin`)

- Tabel `programs`. Penetapan program (`program_assignments`, `_classes`) dihapus pada TA-R4 (D10); `meetings` merujuk `program_id` (TA-R5: `schedule_drafts` diganti `schedules`).
- Domain `Programs`; halaman `/admin/program` (katalog + panel Pemantauan Target, TA-R8).
- `ProgramTargets` (`app/Domain/Program`): baris = kelompok × program pada kesepakatan versi terbaru (tanpa `supersededBy`) per sekolah, tahun ajaran, semester; Terbit = Pertemuan berstatus Terbit pada jadwal kesepakatan itu (Dibatalkan, Draf, Siap Terbit tidak dihitung). `ScheduleBoard::targets` (pratinjau) memakai `ProgramTargets::rows` sebagai sumber baris dan target yang sama.

## 5. Pekerjaan (celah terhadap revisi)

- [x] **Hapus penetapan program** (`program_assignments`, `program_assignment_classes`, `ProgramAssignments`, rute, UI, enum `ProgramAssignmentStatus`); `meetings` merujuk `program_id` lewat baris kesepakatan.
- [x] Daftarkan pemakaian program di `reference_usage` → `schedule_agreement_rows.program_id`.
- [ ] Seeder katalog sesuai blangko (menunggu daftar dari user).
- [x] Panel pemantauan target: target (`planned_meetings`), jumlah Pertemuan Terbit, Terlaksana ("Belum tersedia" sampai TN-07 ada), peringatan.

## 6. Rancangan data

| Tabel | Kolom |
|---|---|
| `programs` | code (unik), name, min_grade, max_grade, planned_meetings (target per semester), is_active, deactivated_at |
| *(dihapus)* | `program_assignments`, `program_assignment_classes` |

## 7. API dan halaman

- `GET/POST/PATCH /programs`, `POST /programs/{id}/deactivate|activate`, `DELETE /programs/{id}` (409 bila dipakai kesepakatan)
- `GET /schools/{s}/program-targets?academic_year=&semester=` (role admin; TA-R8)
- Halaman `/admin/program` (katalog) + panel Pemantauan Target di halaman yang sama (saringan sekolah, tahun ajaran, semester; tautan ke `/admin/jadwal`)

## 8. Ditunda / ketergantungan

- ⏸ Jumlah Terlaksana menunggu laporan Pertemuan (TN-07).
- ✅ Tautan kurikulum tersedia sejak TT4.2.

## 9. Test wajib

Selain test per AC di bawah, setiap endpoint diuji dengan dataset peran (`all_roles_except_owner_admin` dsb.).

- [x] Kode ganda ditolak; program dipakai kesepakatan tidak dapat dihapus.
- [x] Target vs Terbit vs Terlaksana per kelompok; peringatan bila Terbit < target (`tests/Feature/Program/ProgramTargetsTest.php`).
- [x] Matriks akses dan 401.

## 10. Pertanyaan terbuka

- Daftar program resmi pada blangko (kode, nama, tingkat, target per semester)? → **sementara memakai 3 program contoh `AdminDemoSeeder`** sampai daftar resmi dikirim user (keputusan user 2026-12-07).

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-07 | TA-R4: penetapan program dihapus; program dipilih pada baris kesepakatan; pemakaian = baris kesepakatan + draf jadwal |
| 2026-12-08 | TA-R8: pemantauan target (AC-03.4 sebagian, AC-03.5 ✅); Terlaksana menunggu TN-07; peringatan belum jadi butir Tindak Lanjut |
| 2026-12-07 | Dibaca ulang: AD-03 dikerjakan lewat TA-R4 (AC-03.2–03.3) dan TA-R8 (AC-03.4–03.5); user memilih TA-R3 lebih dulu |
