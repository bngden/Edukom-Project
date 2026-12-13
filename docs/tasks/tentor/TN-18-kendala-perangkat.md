# PRD TN-18 — Pelaporan Kendala Perangkat

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-18 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/kendala-perangkat` |
| Task | TT5.3 |
| Status | ✅ |
| Pasangan sisi Admin/Owner | AD-33 (verifikasi), AD-30 (inventaris & label QR), TK-01 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-18 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk melaporkan kendala perangkat yang ditemui saat pembelajaran dengan memindai label QR perangkat atau mengetik kode aset. Setelah perangkat dikenali, Tentor melihat profil singkat perangkat dan mengisi kategori kendala, uraian, dan foto perangkat, sedangkan identitas perangkat, pelapor, sekolah, dan waktu terisi otomatis. Laporan kerusakan langsung menandai perangkat Rusak, laporan diteruskan kepada Admin, dan Tentor menerima pemberitahuan hasil verifikasinya.

## 2. User story

**TN-18.1** Sebagai Tentor, saya ingin memindai label QR atau mengetik kode aset lalu melihat profil singkat perangkat agar saya yakin melaporkan unit yang benar.

**TN-18.2** Sebagai Tentor, saya ingin mengisi kategori kendala, uraian, dan foto perangkat dengan data perangkat dan sekolah terisi otomatis agar laporan cepat dibuat di kelas.

**TN-18.3** Sebagai Tentor, saya ingin perangkat yang saya laporkan rusak langsung ditandai Rusak dan saya menerima hasil verifikasinya agar perangkat tersebut tidak dipakai lagi sebelum diperbaiki.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-18.1 | Pemindaian label QR atau pengetikan kode aset membuka formulir laporan untuk perangkat tersebut, dan tentor dapat melihat profil singkat perangkat. | ✅ | Halaman `/tentor/kendala-perangkat`: ketik kode aset (isi QR = kode aset) atau pindai kamera lewat `BarcodeDetector` bawaan browser (tanpa pustaka CDN; tersembunyi bila browser tidak mendukung). Profil singkat dari `GET /api/v1/tentor/devices/lookup`; hanya perangkat di sekolah tempat tentor punya Penugasan Sah, selain itu 404. |
| AC-TN-18.2 | Kategori kendala, uraian, dan foto perangkat wajib diisi. | ✅ | Kategori, uraian, dan foto JPG/PNG maks. 5 MB wajib (422). Perangkat, sekolah, pelapor, dan waktu (jam server) terisi otomatis. |
| AC-TN-18.3 | Laporan kerusakan langsung mengubah status perangkat menjadi Rusak sehingga perangkat tidak dapat dipakai pada pengantaran berikutnya. Laporan kendala yang bukan kerusakan tidak mengubah status perangkat. | ✅ | `device_reference_items.is_damage` (default true; Admin mengubahnya di Pengaturan > kategori kendala). `DeviceIssues::report` hanya menandai Rusak untuk kategori kerusakan; berlaku juga untuk Kurir. Penolakan/penutupan memulihkan status hanya bila perangkat masih Rusak. |
| AC-TN-18.4 | Laporan diteruskan kepada Admin, dan tentor menerima pemberitahuan atas hasil verifikasinya. Bila sambungan internet terputus, laporan dikirim saat sambungan kembali. | ✅ | Admin diberi notifikasi; pelapor menerima `device_issue.decided` (tautan ke halaman kendala). Offline: laporan masuk antrean localStorage dan dikirim otomatis saat online (foto ≤ 3 MB); tanpa service worker. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- `devices`, `device_issue_reports` (reporter_role), `DeviceIssues::report()` (dipakai bersama Kurir KR-04).

## 5. Pekerjaan

- [x] Halaman pindai QR (kamera via `BarcodeDetector` / pustaka CDN — tanya) atau ketik kode aset → profil singkat → form.
- [x] Batasi ke perangkat yang terkait sekolah/Pertemuan tentor (tanya bila perlu).
- [x] Antrean offline (localStorage) seperti TN-07.
- [x] Perbaiki `DeviceIssues::report`: hanya kategori kerusakan yang mengubah status Rusak (berdampak juga pada KR-04).

## 6. Rancangan data

Kolom baru `device_reference_items.is_damage` (boolean, default true) untuk kategori kendala.

## 7. API dan halaman

- `GET /api/v1/tentor/devices/lookup?code=` · `POST /api/v1/tentor/device-issue-reports` · `GET /api/v1/tentor/device-issue-reports`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Foto, kategori, uraian wajib.
- [x] Kerusakan → perangkat Rusak; nonkerusakan tidak.
- [x] Pelapor menerima notifikasi hasil verifikasi.

## 10. Pertanyaan terbuka

- Pemindai QR: boleh pakai pustaka dari CDN (mis. html5-qrcode) atau cukup `BarcodeDetector` + ketik kode?

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT5.3 selesai |
