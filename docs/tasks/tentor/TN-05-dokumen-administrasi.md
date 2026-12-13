# PRD TN-05 — Pengunggahan dan Perbaikan Dokumen Administrasi

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-05 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/dokumen` |
| Task | TT4.1 |
| Status | ✅ |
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
| AC-TN-05.1 | Tentor melihat kewajiban aktif miliknya beserta jenis dokumen, periode, cakupan, tenggat, dan status terakhir. | ✅ | `TutorDocuments::list`: kewajiban aktif milik sendiri; halaman `/tentor/dokumen` (dari menu Akun). |
| AC-TN-05.2 | Berkas yang tidak sesuai jenis atau ukuran yang diizinkan ditolak beserta alasannya dan tidak mengubah status kewajiban. | ✅ | `FileRules::reject` dengan ekstensi jenis dokumen dan ukuran `evidence_file_rule`; 422 tanpa mengubah status. |
| AC-TN-05.3 | Unggahan yang diterima berstatus Menunggu Pemeriksaan dan memperoleh nomor versi. | ✅ | `DocumentReviews::submit` memberi versi dan status Menunggu Verifikasi. |
| AC-TN-05.4 | Pada dokumen berstatus Perlu Perbaikan, tentor melihat catatan Admin dan mengirim perbaikan sebagai versi baru pada kewajiban yang sama. | ✅ | Catatan Admin tampil; perbaikan = versi baru pada kewajiban yang sama. |
| AC-TN-05.5 | Bila tentor mengunggah versi baru sebelum versi sebelumnya diperiksa, hanya versi terbaru yang diperiksa. | ✅ | Versi lama berstatus Menunggu Verifikasi menjadi `superseded` (enum `SubmissionStatus::Superseded`). |
| AC-TN-05.6 | Kalender Akademik yang diunggah tentor tidak mengubah tanggal tidak efektif maupun jadwal resmi. | ✅ | Diuji: unggahan Kalender Akademik tidak mengubah `non_effective_dates`. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- Tabel `document_types`, `document_obligations`, `document_submissions`, `document_reviews`; domain `DocumentObligations`, `DocumentReviews::submit()` (disiapkan untuk TN-05).

## 5. Pekerjaan

- [x] Endpoint + halaman Tentor: daftar kewajiban aktif miliknya (jenis, periode, cakupan, tenggat, status terakhir).
- [x] Unggah → validasi jenis & ukuran → `DocumentReviews::submit`.
- [x] Lihat catatan pemeriksaan + kirim perbaikan versi baru.
- [x] Perbaiki `DocumentReviews::submit`: versi lama berstatus Menunggu Pemeriksaan → `superseded`; test hanya versi terbaru masuk antrean AD-12.

## 6. Rancangan data

Tidak ada tabel baru.

## 7. API dan halaman

- `GET /api/v1/tentor/document-obligations` · `POST /api/v1/tentor/document-obligations/{id}/submissions` (field `file`)
- Halaman `/tentor/dokumen`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Kewajiban tentor lain 404.
- [x] Berkas salah jenis/terlalu besar 422 dan status tetap.
- [x] Versi bertambah; hanya versi terbaru diperiksa.
- [x] Kalender akademik tidak mengubah tanggal tidak efektif.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT4.1 selesai |
