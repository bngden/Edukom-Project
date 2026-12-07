# PRD AD-30 — Pengelolaan Inventaris Perangkat dan Label QR

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-30 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/inventaris` |
| Task | TA3.2 |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-30 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk mendaftarkan dan mengelola setiap perangkat. Data perangkat memuat jenis perangkat, merek, tipe, nomor seri, tanggal perolehan, kondisi, status, lokasi penempatan, dan keterkaitan dengan pengajuan pengadaan yang disetujui. Perangkat dapat didaftarkan satu per satu atau melalui unggahan berkas dengan templat, dicari dan disaring berdasarkan jenis, status, dan lokasi, serta dinonaktifkan tanpa menghapus riwayatnya. Setiap perangkat memperoleh kode aset dan label QR yang dapat dicetak sebagai stiker, termasuk cetak ulang tanpa mengubah identitas perangkat.

## 2. User story

**AD-30.1** Sebagai Admin, saya ingin mendaftarkan perangkat satu per satu atau melalui unggahan berkas beserta nomor seri yang unik agar data setiap unit tercatat akurat dan tidak ganda.

**AD-30.2** Sebagai Admin, saya ingin mengaitkan perangkat baru dengan pengajuan pengadaan yang disetujui agar jumlah barang yang diterima dapat dicocokkan dengan keputusan Owner.

**AD-30.3** Sebagai Admin, saya ingin mencari, menyaring, dan menonaktifkan perangkat tanpa menghapus riwayatnya agar inventaris mudah dikelola.

**AD-30.4** Sebagai Admin, saya ingin mencetak label QR beserta kode aset satu per satu, sekaligus, atau mencetak ulang label yang rusak agar setiap unit mudah dikenali dan dipindai di lapangan.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-30.1 | Admin dapat mendaftarkan perangkat satu per satu atau sekaligus melalui unggahan berkas dengan templat, dengan baris bermasalah ditampilkan beserta alasannya. | ⬜ |  |
| AC-AD-30.2 | Nomor seri wajib diisi dan tidak boleh sama dengan perangkat lain mana pun. | ⬜ |  |
| AC-AD-30.3 | Lokasi perangkat dipilih dari kantor Edukom atau daftar sekolah mitra. | ⬜ |  |
| AC-AD-30.4 | Perangkat baru dapat dikaitkan dengan pengajuan pengadaan yang disetujui, dan jumlahnya tidak boleh melebihi jumlah yang disetujui Owner. | ⬜ |  |
| AC-AD-30.5 | Status perangkat adalah Tersedia, Terdistribusi, Rusak, Perbaikan, Hilang, dan Nonaktif. Perangkat yang tidak dipakai lagi dinonaktifkan tanpa menghapus riwayatnya. | ⬜ |  |
| AC-AD-30.6 | Admin dapat mencari dan menyaring perangkat berdasarkan jenis, status, dan lokasi. | ⬜ |  |
| AC-AD-30.7 | Admin dapat mencetak label QR satu per satu, sekaligus untuk banyak perangkat, atau mencetak ulang label yang rusak tanpa mengubah identitas perangkat. Label memuat QR dan kode aset yang dapat dibaca. | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

## 5. Ketergantungan

- AD-34 (paket QR: tanya dulu)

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
