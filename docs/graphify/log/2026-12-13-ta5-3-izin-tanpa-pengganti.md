# TASK 2026-12-13 — TA5.3 izin tanpa pengganti (AD-18)

Status: 🟡 selesai sisi Admin 2026-12-13

## Tujuan
TA5.3 izin tanpa pengganti (AD-18)

## Perubahan
`App\Domain\Replacement\NoSubstitute` (`queue`, `flagWithoutCandidates`, `autoEscalate`, `escalate`, `recordOwnerDecision`, `applyDecision`, `escalationDeadline`); migration `2026_12_15_000002` (kolom eskalasi, keputusan, hasil); API `escalate` dan `apply-decision`; halaman `/admin/tanpa-pengganti`; scheduler 5 menit. Ditunda (D8): antarmuka keputusan Owner (OW-05). 17 test baru; suite 941 lulus.

## File terkait
docs/tasks/admin/AD-18-izin-tanpa-pengganti.md

## Catatan lanjutan
Lihat PROGRESS.md.
