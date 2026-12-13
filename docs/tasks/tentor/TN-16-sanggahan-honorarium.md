# PRD TN-16 — Pengajuan Sanggahan Honorarium

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-16 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/honorarium` |
| Task | TT5.2 |
| Status | ✅ |
| Pasangan sisi Admin/Owner | AD-26 (tanggapan Admin), OW-08 (keputusan Owner) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-16 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk mengajukan sanggahan atas honorarium setelah slip terbit, termasuk atas honorarium yang sudah dibayar, dalam batas waktu yang ditetapkan. Data sanggahan memuat periode, hal yang disanggah (jumlah sesi, besaran, jarak, bonus, atau penyesuaian), alasan, dan bukti pendukung. Tentor dapat memantau, menarik, dan melengkapi sanggahannya, serta menerima pemberitahuan atas tanggapan Admin dan keputusan Owner.

## 2. User story

**TN-16.1** Sebagai Tentor, saya ingin mengajukan sanggahan atas slip honorarium beserta hal yang disanggah, alasan, dan bukti agar kekeliruan honorarium saya dapat diperbaiki.

**TN-16.2** Sebagai Tentor, saya ingin memantau status sanggahan, menariknya, atau melengkapi informasi yang diminta agar penyelesaiannya jelas.

**TN-16.3** Sebagai Tentor, saya ingin menerima pemberitahuan atas tanggapan Admin dan keputusan Owner serta melihat penyesuaian pada slip berikutnya agar saya mengetahui hasil sanggahan saya.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-16.1 | Sanggahan dapat diajukan dalam batas waktu yang ditetapkan setelah slip terbit, termasuk atas honorarium yang sudah dibayar. | ✅ | `PayrollObjections::submit` (batas `objection_deadline_days`, satu sanggahan diproses per slip); boleh atas slip yang sudah dibayar. Diajukan dari `/tentor/honorarium/{id}`. |
| AC-TN-16.2 | Tentor dapat memantau status sanggahan, menarik sanggahan yang belum diputuskan, dan melengkapi informasi bila diminta. | ✅ | Status tampil di slip; `withdraw` (status baru Ditarik Tentor, kolom `withdrawn_at`) untuk sanggahan belum diputuskan Owner; `provideInfo` saat Admin meminta informasi. |
| AC-TN-16.3 | Tentor menerima pemberitahuan atas tanggapan Admin dan keputusan Owner. Penyesuaian yang disetujui tampil pada slip periode berjalan. | ✅ | Notifikasi `payroll.objection_responded/owner_decided` mengarah ke `/tentor/honorarium`; tanggapan Admin dan Owner tampil di slip; penyesuaian yang disetujui masuk slip periode berjalan. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- `payroll_objections`, `PayrollObjections` (disiapkan untuk TN-16).

## 5. Pekerjaan

- [x] Form sanggahan dari slip (hal yang disanggah, alasan, bukti).
- [x] Pantau, tarik, lengkapi informasi.

## 6. Rancangan data

`payroll_objections`: + `withdrawn_at`.

## 7. API dan halaman

- `GET /api/v1/tentor/objections` · `POST /api/v1/tentor/payroll-slips/{slip}/objections` (`subject`, `reason`, `evidence_note`) · `POST /api/v1/tentor/objections/{id}/withdraw|info` (`info`)
- Halaman `/tentor/honorarium`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Lewat batas ditolak.
- [x] Slip tentor lain 404.
- [x] Sanggahan atas slip yang sudah dibayar diterima.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT5.2 selesai |
