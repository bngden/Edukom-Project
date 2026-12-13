# PRD TN-12 — Tanggapan atas Permintaan Menjadi Tentor Pengganti

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-12 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/izin` |
| Task | TT3.3 |
| Status | ✅ |
| Pasangan sisi Admin/Owner | AD-16, AD-17 (permintaan oleh Admin) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-12 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor yang diminta menjadi pengganti, baik oleh tentor lain maupun oleh Admin, untuk menanggapi permintaan tersebut. Calon menerima pemberitahuan yang memuat sekolah, kelompok, tanggal, jam, dan perkiraan uang transportasi, lalu menerima atau menolak setiap Pertemuan dalam batas waktu respons. Calon dapat membatalkan kesediaan sebelum Admin mengesahkan. Setelah disahkan, Pertemuan tampil pada jadwal, presensi, dan laporan tentor pengganti.

## 2. User story

**TN-12.1** Sebagai calon Tentor Pengganti, saya ingin melihat sekolah, kelompok, tanggal, jam, dan perkiraan uang transportasi dari setiap permintaan agar saya dapat menilai apakah saya sanggup.

**TN-12.2** Sebagai calon Tentor Pengganti, saya ingin menerima atau menolak setiap Pertemuan yang diminta dalam batas waktu agar saya hanya mengajar pada Pertemuan yang dapat saya penuhi.

**TN-12.3** Sebagai calon Tentor Pengganti, saya ingin membatalkan kesediaan sebelum disahkan Admin agar perubahan keadaan saya masih dapat diakomodasi.

**TN-12.4** Sebagai Tentor Pengganti, saya ingin Pertemuan yang disahkan langsung tampil pada jadwal, presensi, dan laporan saya agar saya dapat melaksanakannya seperti Pertemuan saya sendiri.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-12.1 | Calon pengganti menerima pemberitahuan yang memuat sekolah, kelompok, tanggal, jam, dan perkiraan uang transportasi. | ✅ | Daftar `/tentor/permintaan-pengganti` dan notifikasi memuat sekolah, kelompok, tanggal, jam, perkiraan transport (`HonorRates::transportAmountFor`). |
| AC-TN-12.2 | Calon menerima atau menolak setiap Pertemuan yang diminta. Permintaan yang tidak ditanggapi sampai batas waktu menjadi Kedaluwarsa. | ✅ | `SubstituteInbox::respond` per Pertemuan; tolak wajib alasan baku; lewat batas = Kedaluwarsa. |
| AC-TN-12.3 | Bila beberapa permintaan pada waktu yang bentrok diterima, hanya permintaan yang pertama diterima yang berlaku. | ✅ | Setelah menerima, permintaan lain calon yang bentrok ditolak otomatis; menerima yang bentrok → 409 `ACCEPTED_CONFLICT`. |
| AC-TN-12.4 | Calon dapat membatalkan kesediaan sebelum Admin mengesahkan. Setelah disahkan, pembatalan hanya dapat dilakukan melalui Admin. | ✅ | `SubstituteRequests::withdrawAccepted` sebelum disahkan; sesudahnya 409 `WITHDRAW_NOT_ALLOWED`. |
| AC-TN-12.5 | Setelah disahkan, Pertemuan tampil pada jadwal, presensi, dan laporan tentor pengganti. | ✅ | Diuji: setelah `approveMany`, Pertemuan muncul di `CurrentTutor::meetings` calon dan hilang dari tentor asal. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- `substitute_requests`, `substitute_request_items`, `SubstituteRequests::respond/expireOverdue/cancel`.

## 5. Pekerjaan

- [x] Halaman permintaan masuk: sekolah, kelompok, tanggal, jam, perkiraan transport; terima/tolak per Pertemuan (alasan penolakan dari OW-03).
- [x] Saat menerima: tolak otomatis permintaan lain yang bentrok.
- [x] Batalkan kesediaan sebelum Admin mengesahkan.

## 6. Rancangan data

`substitute_request_items`: + `withdrawn_at`.

## 7. API dan halaman

- `GET /api/v1/tentor/substitute-requests` · `POST …/items/{item}/respond` · `POST …/items/{item}/withdraw`
- Halaman `/tentor/permintaan-pengganti` (API: `GET /api/v1/tentor/substitute-requests`, `POST …/items/{item}/respond|withdraw`)

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Kedaluwarsa setelah batas.
- [x] Bentrok: hanya yang pertama diterima berlaku.
- [x] Pembatalan setelah disahkan ditolak.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT3.3 selesai |
