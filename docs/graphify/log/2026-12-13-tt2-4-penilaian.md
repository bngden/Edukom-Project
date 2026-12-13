# TASK 2026-12-13 — TT2.4 Nilai dan portofolio Tentor

Status: selesai

## Perubahan
`TutorAssessments` (nilai 0–100, kosong≠0, per tentor via `assessment_entries.tutor_id`, alasan wajib setelah kirim + riwayat `assessment_entry_changes`, kunci setelah terverifikasi 409), unggah/unduh portofolio dengan aturan berkas AD-38, API `/api/v1/tentor/meetings/{id}/assessments`, bagian Nilai pada halaman laporan. `missingRequired` dihitung per tentor. AC-TN-06.1–06.5 ✅.

## File terkait
docs/tasks/tentor/README.md
