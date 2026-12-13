# TASK 2026-12-13 — TA6.1 presensi harian (AD-20)

Status: 🟡 selesai sisi Admin 2026-12-13

## Tujuan
TA6.1 presensi harian (AD-20)

## Perubahan
Tabel `attendances` dan `attendance_attempts` (migration `2026_12_16_000001`), `App\Domain\Attendance\Attendances` (`query`, `rows`, `flags`, `attempts`), `AttendanceController`, `PresensiController`, enum `AttendanceStatus`. Ditunda (D8): pembuatan presensi dan percobaan oleh Tentor (TN-14). 11 test baru; suite 957 lulus.

## File terkait
docs/tasks/admin/AD-20-presensi-harian.md

## Catatan lanjutan
Lihat PROGRESS.md.
