# PRD TN-15 — Pengajuan Koreksi Presensi dan Klarifikasi Sesi

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-15 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/presensi` |
| Task | TT2.5 |
| Status | 🟡 |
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
| AC-TN-15.1 | Satu pengajuan dapat memuat beberapa sesi pada hari yang sama, dan satu sesi hanya dapat memiliki satu pengajuan yang masih aktif. | 🟡 | `AttendanceCorrections::submit(meeting, tutor, data)` per sesi; banyak sesi sehari + satu aktif per sesi perlu dicek. |
| AC-TN-15.2 | Pengajuan hanya dapat dibuat dalam batas waktu yang ditetapkan dan selama periode penggajian sesi tersebut belum ditutup. | 🟡 | Parameter `attendance_correction_deadline_days` + `PeriodGuard` ada. |
| AC-TN-15.3 | Tentor dapat memantau status pengajuan, menarik pengajuan yang belum diputuskan, dan melengkapi informasi bila diminta Admin. | 🟡 | `provideInfo` ada; tarik pengajuan belum. |
| AC-TN-15.4 | Tentor menerima pengingat dan mengisi alasan pada sesi berstatus Perlu Klarifikasi sebelum periode ditutup. | 🟡 | Parameter `clarification_reminder_days_before_cutoff`; isian klarifikasi Tentor belum. |
| AC-TN-15.5 | Koreksi tidak mengubah waktu dan lokasi presensi asli. | ✅ | Koreksi di tabel terpisah; `attendances` asli tidak diubah. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- `attendance_corrections`, `AttendanceCorrections::submit/provideInfo/decide` (disiapkan untuk TN-15).

## 5. Pekerjaan

- [ ] Form koreksi (beberapa sesi satu hari, jenis, alasan, bukti; aturan unggah ulang `correction_reupload_limit`).
- [ ] Tarik pengajuan; lengkapi info.
- [ ] Daftar sesi Perlu Klarifikasi + isi alasan + pengingat.

## 6. Rancangan data

`attendance_corrections`: + `withdrawn_at`, `group_key` (satu pengajuan beberapa sesi).

## 7. API dan halaman

- `POST /api/v1/tentor/attendance-corrections` · `POST …/{id}/withdraw` · `POST …/{id}/info` · `POST /api/v1/tentor/attendances/{id}/clarification`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [ ] Satu sesi satu pengajuan aktif.
- [ ] Lewat batas atau periode tutup → 422/409.
- [ ] Data presensi asli tetap.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
