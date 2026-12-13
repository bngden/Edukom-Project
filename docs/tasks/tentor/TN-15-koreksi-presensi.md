# PRD TN-15 — Pengajuan Koreksi Presensi dan Klarifikasi Sesi

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-15 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/presensi` |
| Task | TT2.5 |
| Status | ✅ |
| Pasangan sisi Admin/Owner | AD-21 (peninjauan koreksi), AD-22 (Perlu Klarifikasi), AD-23 (periode) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-15 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk mengajukan koreksi bila presensi pada suatu sesi gagal tercatat atau tidak dapat dilakukan, serta mengisi klarifikasi atas sesi yang diminta Admin. Data koreksi memuat sesi (satu atau beberapa sesi pada hari yang sama), jenis koreksi (lupa presensi pulang, lokasi atau sinyal gagal, presensi ditolak sistem, perangkat bermasalah, atau lainnya), alasan, dan bukti pendukung. Pengajuan dibuat dalam batas waktu selama periode belum ditutup; Tentor dapat memantau, menarik, dan melengkapi pengajuannya, dan koreksi tidak mengubah data presensi asli.

## 2. User story

**TN-15.1** Sebagai Tentor, saya ingin mengajukan koreksi untuk satu atau beberapa sesi beserta jenis koreksi, alasan, dan bukti agar sesi yang saya ajar tetap dihitung bila presensi gagal.

**TN-15.2** Sebagai Tentor, saya ingin memantau status pengajuan koreksi, menariknya, atau melengkapi informasi yang diminta Admin agar pengajuan saya cepat diputuskan.

**TN-15.3** Sebagai Tentor, saya ingin menerima pengingat dan mengisi alasan pada sesi yang memerlukan klarifikasi sebelum periode ditutup agar sesi saya dinilai dengan benar.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-15.1 | Satu pengajuan dapat memuat beberapa sesi pada hari yang sama, dan satu sesi hanya dapat memiliki satu pengajuan yang masih aktif. | ✅ | `AttendanceCorrections::submitMany` (satu kiriman, `group_key`, semua atau tidak sama sekali) + `submit` menolak pengajuan aktif ganda (409 `CORRECTION_ALREADY_ACTIVE`). |
| AC-TN-15.2 | Pengajuan hanya dapat dibuat dalam batas waktu yang ditetapkan dan selama periode penggajian sesi tersebut belum ditutup. | ✅ | `attendance_correction_deadline_days` (409 `CORRECTION_DEADLINE_PASSED`) + `PeriodRecap::assertEditable` (423). |
| AC-TN-15.3 | Tentor dapat memantau status pengajuan, menarik pengajuan yang belum diputuskan, dan melengkapi informasi bila diminta Admin. | ✅ | `withdraw` (status Ditarik, `withdrawn_at`), `provideInfo` + `reuploadEvidence` dibatasi `correction_reupload_limit`; daftar di `/tentor/presensi/koreksi`. |
| AC-TN-15.4 | Tentor menerima pengingat dan mengisi alasan pada sesi berstatus Perlu Klarifikasi sebelum periode ditutup. | ✅ | `TutorClarifications` (daftar, isi alasan, pengingat harian 08:00 sekali per sesi). |
| AC-TN-15.5 | Koreksi tidak mengubah waktu dan lokasi presensi asli. | ✅ | Koreksi di tabel terpisah; `attendances` asli tidak diubah. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- `AttendanceCorrections::submit/submitMany/withdraw/reuploadEvidence/provideInfo/decide`, `TutorClarifications`, `TentorCorrectionController`, halaman `/tentor/presensi/koreksi`, jadwal `edukom:clarification-reminders`.

## 5. Pekerjaan

- [x] Form koreksi (beberapa sesi satu hari, jenis, alasan, bukti; aturan unggah ulang `correction_reupload_limit`).
- [x] Tarik pengajuan; lengkapi info.
- [x] Daftar sesi Perlu Klarifikasi + isi alasan + pengingat.

## 6. Rancangan data

`attendance_corrections`: + `withdrawn_at`, `group_key`, `evidence_uploads`, `evidence_first_at`, `evidence_name`; `attendances.clarification_reminded_at`; status baru `withdrawn`; jenis baru `rejected_by_system`, `device_issue`.

## 7. API dan halaman

- `POST /api/v1/tentor/attendance-corrections` · `POST …/{id}/withdraw` · `POST …/{id}/info` · `POST /api/v1/tentor/attendances/{id}/clarification`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Satu sesi satu pengajuan aktif.
- [x] Lewat batas atau periode tutup → 422/409.
- [x] Data presensi asli tetap.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT2.5 selesai: AC-TN-15.1–15.5 ✅ |
