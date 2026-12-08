# TA-R8 — AD-03 Pemantauan target per kelompok × program × semester (2026-12-08)

Status: kode + test selesai (757 lulus, pint lulus); belum di-commit.

## Tujuan

AC-AD-03.4 dan 03.5: untuk setiap kelompok × program pada kesepakatan semester, tampilkan target, jumlah Pertemuan Terbit, dan Terlaksana, plus peringatan Target Belum Terpenuhi.

## Perubahan

- `app/Domain/Program/ProgramTargets.php` (baru): `rows()` sumber baris + target bersama, `forSchool()` hitungan Terbit dari kesepakatan versi terbaru.
- `app/Domain/Scheduling/ScheduleBoard.php`: `targets()` memakai `ProgramTargets::rows`.
- `app/Http/Controllers/Api/V1/ProgramTargetController.php`, `app/Http/Requests/Api/V1/ProgramTargetRequest.php`, rute `GET /schools/{school}/program-targets` (role admin).
- `app/Http/Controllers/Web/Admin/ProgramController.php` + `resources/views/admin/program.blade.php`: panel Pemantauan Target.
- `resources/views/admin/partials/target-warning.blade.php`: lencana peringatan per baris (teks ringkas di HP).
- `tests/Feature/Program/ProgramTargetsTest.php` (20 kasus).
- Verifikasi visual Chrome headless 1440px/390px pada DB lokal sementara (dihapus): Draf, Siap Terbit, Terbit, terpenuhi, kosong; tabel di HP diperbaiki agar Target dan Terbit terlihat.
- Dokumen: `AD-03-program.md`, `docs/tasks/admin/README.md`, `docs/PROGRESS.md`.

## File terkait

ProgramTargets, ScheduleBoard, ProgramTargetController, ProgramController (Web/Admin), program.blade.php.

## Catatan lanjutan

- Peringatan merah hanya untuk jadwal Terbit; sebelum terbit kuning "Belum terbit · kurang N" (keputusan user: opsi B).
- Terlaksana = null sampai TN-07; kurikulum menunggu TN-04.
- Target Belum Terpenuhi belum menjadi butir Daftar Tindak Lanjut (keputusan user).
- TA-R9 (jadwal ulang/batal) harus menjaga hitungan satu per Pertemuan; Dibatalkan sudah tidak dihitung.
