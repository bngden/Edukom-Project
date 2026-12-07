# TASK 2026-12-07 — TA-R0 Revisi SRS 07-12: docs per peran, 40 PRD Admin, perbaikan tombol dialog

- **Status:** selesai (docs); kode revisi AD-01–AD-09 berlanjut di TA-R1–TA-R9
- **Tujuan:** Menyesuaikan rencana Admin dengan SRS revisi dosen 2026-12-07 dan membuat PRD jelas per fitur.
- **Perubahan:**
  - Dokumen dipindah ke `docs/tasks/owner/` dan `docs/tasks/admin/`; SRS baru jadi `docs/srs/SRS_Edukom_Revisi.md`, versi lama di `docs/srs/arsip/`.
  - 40 PRD AD-01–AD-40 dengan status per AC; peta penomoran arsip → revisi (AD-07 dipecah jadi AD-07/AD-08, sisanya +1, KU → AD-36–AD-40).
  - `resources/js/app.js`: openDialog aman, hashchange, pemulihan tombol setelah bfcache; 35 tombol pembuka dialog diberi `commandfor`/`command`.
- **File terkait:** docs/README.md, docs/tasks/admin/*.md, docs/tasks/owner/*, docs/srs/*, docs/DECISIONS.md, docs/PROGRESS.md, CLAUDE.md, resources/js/app.js, resources/views/admin/**/*.blade.php
- **Catatan lanjutan:** jalankan `python -m graphify save-result --question "TASK 2026-12-07: TA-R0 revisi SRS dan PRD Admin" --answer "Docs dipindah per peran, 40 PRD Admin dibuat dari SRS 07-12, tombol dialog diperbaiki. Detail: docs/graphify/log/2026-12-07-ta-r0-revisi-srs-prd-admin.md" --nodes AdminMenu app.js --outcome useful` lalu `python -m graphify update .` (tidak tersedia di lingkungan agent).
