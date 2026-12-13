# TASK 2026-12-13 — TA6.2 koreksi presensi (AD-21)

Status: 🟡 selesai sisi Admin 2026-12-13

## Tujuan
TA6.2 koreksi presensi (AD-21)

## Perubahan
Tabel `attendance_corrections` + kolom `corrected`/`corrected_check_out_at` pada `attendances` (migration `2026_12_16_000002`), `App\Domain\Attendance\AttendanceCorrections` (`submit`, `provideInfo`, `queue`, `decide`), `AttendanceCorrectionController`, `KoreksiPresensiController`, halaman antrean dan tinjauan. Ditunda (D8): pengajuan dan unggah bukti oleh Tentor (TN-15). 14 test baru. Suite 965 lulus.

## File terkait
docs/tasks/admin/AD-21-koreksi-presensi.md

## Catatan lanjutan
Lihat PROGRESS.md.
