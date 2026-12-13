# TASK 2026-12-13 — TA6.6 pengajuan honorarium dan slip (AD-25)

Status: 🟡 selesai sisi Admin 2026-12-13

## Tujuan
TA6.6 pengajuan honorarium dan slip (AD-25)

## Perubahan
Migration `2026_12_16_000006` (kolom pengajuan/keputusan pada `payroll_runs`, tabel `payroll_slips`), `PayrollSubmission` (`submit`, `withdraw`, `decide`), `PayrollSlips` (`issueAll`, `revise`, `current`, `export`), endpoint `/api/v1/payroll/{submit,withdraw,slips}`, halaman `/admin/honorarium/slip`. 11 test baru; suite 1009 lulus. Ditunda (D8): keputusan Owner OW-07, pembukaan slip TN-17, cetak PDF AD-35.

## File terkait
docs/tasks/admin/AD-25-pengajuan-honorarium-slip.md

## Catatan lanjutan
Lihat PROGRESS.md.
