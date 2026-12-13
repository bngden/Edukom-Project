# TASK 2026-12-13 — Rencana dan PRD irisan Tentor (TN-01–TN-19)

- **Status:** selesai (docs)
- **Tujuan:** Menyusun docs task Tentor dengan struktur yang sama seperti Admin, berdasarkan SRS revisi 2026-12-07 dan kode sisi Admin terbaru.
- **Perubahan:** `docs/tasks/tentor/README.md` + 19 PRD `TN-xx-*.md`; baris baru di `docs/README.md`, `CLAUDE.md`, `DECISIONS.md` (D12), `PROGRESS.md`.
- **Temuan:** domain siap pakai untuk Tentor (`MeetingReportReviews::submit`, `AttendanceCorrections::submit`, `PayrollObjections::submit`, `SubstituteRequests::respond`, `DocumentReviews::submit`, `DeviceIssues::report`); belum ada rute `/tentor`. Celah: versi dokumen lama ikut antrean, laporan kendala selalu menandai Rusak, nilai belum per tentor.
- **File terkait:** docs/tasks/tentor/*, app/Domain/{Reporting,Attendance,Payroll,Replacement,Administration,Inventory}
- **Catatan lanjutan:** `python -m graphify save-result --question "TASK 2026-12-13: PRD Tentor" --answer "README + 19 PRD TN di docs/tasks/tentor. Detail: docs/graphify/log/2026-12-13-tentor-prd.md" --outcome useful` lalu `python -m graphify update .`
