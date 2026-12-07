# PRD AD-29 — Pengajuan Pengadaan Aset

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-29 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/pengadaan` |
| Task | TA3.3 |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-29 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk mengajukan pengadaan perangkat atau aksesoris baru kepada Owner. Pengajuan memuat satu atau beberapa kebutuhan barang, masing-masing berisi jenis perangkat, jumlah, dan alasan atau kondisi stok, serta lampiran pendukung. Sistem memperingatkan Admin bila stok tersedia di bawah batas minimum atau bila sudah ada pengajuan serupa yang menunggu. Admin dapat mengubah atau membatalkan pengajuan selama belum diputuskan dan menerima pemberitahuan keputusan Owner, sedangkan merek, tipe, dan spesifikasi akhir ditetapkan Owner.

## 2. User story

**AD-29.1** Sebagai Admin, saya ingin mengajukan kebutuhan pengadaan beserta jenis perangkat, jumlah, alasan, dan lampiran agar Owner dapat meninjau dan memutuskan pembelian.

**AD-29.2** Sebagai Admin, saya ingin menerima peringatan stok di bawah batas minimum dan peringatan pengajuan serupa yang masih menunggu agar pengajuan saya tepat waktu dan tidak ganda.

**AD-29.3** Sebagai Admin, saya ingin mengubah atau membatalkan pengajuan selama belum diputuskan dan menyalin pengajuan yang ditolak agar pengajuan dapat diperbaiki dengan mudah.

**AD-29.4** Sebagai Admin, saya ingin menerima pemberitahuan keputusan Owner dan menyaring daftar pengajuan agar saya dapat menindaklanjuti pengajuan yang disetujui.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-29.1 | Admin membuat dan mengirim pengajuan. Setelah dikirim, pengajuan berstatus Diajukan, memperoleh nomor pengajuan, dan diteruskan kepada Owner. | ⬜ |  |
| AC-AD-29.2 | Sistem menampilkan peringatan kepada Admin ketika jumlah perangkat yang tersedia berada di bawah batas stok minimum. | ⬜ |  |
| AC-AD-29.3 | Sistem memperingatkan bila sudah ada pengajuan lain yang masih menunggu untuk jenis perangkat yang sama, tanpa menghalangi pengajuan. | ⬜ |  |
| AC-AD-29.4 | Admin dapat mengubah atau membatalkan pengajuan selama belum diputuskan. Pengajuan yang ditolak tidak diubah, tetapi dapat disalin menjadi pengajuan baru. | ⬜ |  |
| AC-AD-29.5 | Admin menerima pemberitahuan keputusan Owner dan dapat menyaring daftar pengajuan berdasarkan status, jenis perangkat, dan tanggal. | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

## 5. Ketergantungan

- AD-34; ❌ OW-09

## 6. Rancangan data, API, dan halaman

Disusun di awal task (rencana agent → persetujuan user), lalu ditulis di bagian ini sebelum kode dibuat:
- tabel dan kolom (ikuti konvensi `CLAUDE.md`: uang integer, `DATE`/`DATETIME(6)`, data induk tidak dihapus);
- endpoint `/api/v1/...` (`role:admin`, FormRequest, Resource) dan halaman Blade yang memanggil Domain yang sama;
- event notifikasi dan aksi audit (`<subjek>.<kejadian>`).

## 7. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.

## 8. Pertanyaan terbuka

- Belum ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
