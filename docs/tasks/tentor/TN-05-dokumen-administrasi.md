# PRD TN-05 — Pengunggahan dan Perbaikan Dokumen Administrasi

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-05 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/dokumen` |
| Task | TT4.1 |
| Status | 🟡 |
| Pasangan sisi Admin/Owner | AD-11 (kewajiban), AD-12 (verifikasi) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-05 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk mengelola dokumen administrasinya. Tentor melihat daftar kewajiban aktif beserta jenis dokumen, periode, cakupan, tenggat, dan status terakhir; mengunggah dokumen sesuai jenis dan ukuran berkas yang diizinkan; melihat catatan pemeriksaan Admin; dan mengirim perbaikan sebagai versi baru pada kewajiban yang sama. Jenis dokumen yang diunggah adalah Kalender Akademik, PROTA, Alokasi Waktu, PROSEM, Silabus, dan Modul Pembelajaran sesuai kewajiban yang terbentuk dari penugasannya.

## 2. User story

**TN-05.1** Sebagai Tentor, saya ingin melihat daftar kewajiban dokumen beserta periode, cakupan, tenggat, dan statusnya agar saya mengetahui dokumen yang harus saya unggah.

**TN-05.2** Sebagai Tentor, saya ingin mengunggah dokumen pada kewajibannya dan mengetahui alasan bila berkas ditolak agar dokumen saya segera dapat diperiksa Admin.

**TN-05.3** Sebagai Tentor, saya ingin melihat catatan Admin pada dokumen yang perlu diperbaiki lalu mengirim versi perbaikan pada kewajiban yang sama agar Admin memeriksa versi terbaru beserta riwayat perbaikannya.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-05.1 | Tentor melihat kewajiban aktif miliknya beserta jenis dokumen, periode, cakupan, tenggat, dan status terakhir. | 🟡 | `document_obligations` + `DocumentObligations::query` ada; perlu filter milik tentor. |
| AC-TN-05.2 | Berkas yang tidak sesuai jenis atau ukuran yang diizinkan ditolak beserta alasannya dan tidak mengubah status kewajiban. | 🟡 | Aturan jenis/ukuran per `document_types.accepted_extensions` + AD-38; endpoint Tentor belum. |
| AC-TN-05.3 | Unggahan yang diterima berstatus Menunggu Pemeriksaan dan memperoleh nomor versi. | 🟡 | `DocumentReviews::submit` memberi versi dan status Menunggu Pemeriksaan. |
| AC-TN-05.4 | Pada dokumen berstatus Perlu Perbaikan, tentor melihat catatan Admin dan mengirim perbaikan sebagai versi baru pada kewajiban yang sama. | 🟡 | Catatan pemeriksaan ada di `document_reviews`; tampilan Tentor belum. |
| AC-TN-05.5 | Bila tentor mengunggah versi baru sebelum versi sebelumnya diperiksa, hanya versi terbaru yang diperiksa. | ⬜ | **Celah:** `DocumentReviews::submit` tidak menandai versi lama yang belum diperiksa, sehingga semua versi `submitted` masuk antrean AD-12. Tambah status `superseded` untuk versi lama. |
| AC-TN-05.6 | Kalender Akademik yang diunggah tentor tidak mengubah tanggal tidak efektif maupun jadwal resmi. | ✅ | Unggahan Kalender Akademik tidak terhubung ke `non_effective_dates`. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- Tabel `document_types`, `document_obligations`, `document_submissions`, `document_reviews`; domain `DocumentObligations`, `DocumentReviews::submit()` (disiapkan untuk TN-05).

## 5. Pekerjaan

- [ ] Endpoint + halaman Tentor: daftar kewajiban aktif miliknya (jenis, periode, cakupan, tenggat, status terakhir).
- [ ] Unggah → validasi jenis & ukuran → `DocumentReviews::submit`.
- [ ] Lihat catatan pemeriksaan + kirim perbaikan versi baru.
- [ ] Perbaiki `DocumentReviews::submit`: versi lama berstatus Menunggu Pemeriksaan → `superseded`; test hanya versi terbaru masuk antrean AD-12.

## 6. Rancangan data

Tidak ada tabel baru.

## 7. API dan halaman

- `GET /api/v1/tentor/document-obligations` · `POST /api/v1/tentor/document-obligations/{id}/submissions`
- Halaman `/tentor/dokumen`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [ ] Kewajiban tentor lain 404.
- [ ] Berkas salah jenis/terlalu besar 422 dan status tetap.
- [ ] Versi bertambah; hanya versi terbaru diperiksa.
- [ ] Kalender akademik tidak mengubah tanggal tidak efektif.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
