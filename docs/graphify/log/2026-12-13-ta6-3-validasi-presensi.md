# TASK 2026-12-13 — TA6.3 validasi presensi (AD-22)

Status: 🟡 selesai sisi Admin 2026-12-13

## Tujuan
TA6.3 validasi presensi (AD-22)

## Perubahan
Migration `2026_12_16_000003` (late_reason, status_note, decided_via/by/at), `App\Domain\Attendance\AttendanceValidation` (`run`, `markAbsent`, `decide`, `isAutoEligible`, `reportFor`), endpoint `auto-validate`/`decide`/`bulk-decide`, halaman presensi (sahkan otomatis, massal, keputusan), scheduler `edukom:attendance-validation`. Ditunda (D8): pengisian alasan terlambat oleh Tentor (TN-14). 15 test baru; suite 980 lulus.

## File terkait
docs/tasks/admin/AD-22-validasi-presensi.md

## Catatan lanjutan
Lihat PROGRESS.md.
