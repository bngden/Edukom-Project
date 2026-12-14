# PRD AD-30 — Pengelolaan Inventaris Perangkat dan Label QR

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-30 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/inventaris` |
| Task | TA3.2 |
| Status | 🟡 |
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
| AC-AD-30.1 | Admin dapat mendaftarkan perangkat satu per satu atau sekaligus melalui unggahan berkas dengan templat, dengan baris bermasalah ditampilkan beserta alasannya. | ✅ | Form `/admin/inventaris`, unggah CSV `/api/v1/devices/import` dengan templat; baris bermasalah dilaporkan dengan nomor baris dan alasan. |
| AC-AD-30.2 | Nomor seri wajib diisi dan tidak boleh sama dengan perangkat lain mana pun. | ✅ | Nomor seri wajib dan unik (tanpa membedakan huruf), termasuk perangkat nonaktif. |
| AC-AD-30.3 | Lokasi perangkat dipilih dari kantor Edukom atau daftar sekolah mitra. | ✅ | `school_id` kosong = Kantor Edukom; sekolah harus aktif. |
| AC-AD-30.4 | Perangkat baru dapat dikaitkan dengan pengajuan pengadaan yang disetujui, dan jumlahnya tidak boleh melebihi jumlah yang disetujui Owner. | ✅ | TO3a: `devices.procurement_request_item_id`; jenis harus sama, jumlah tertaut ≤ jumlah disetujui; dipilih di form Tambah perangkat. |
| AC-AD-30.5 | Status perangkat adalah Tersedia, Terdistribusi, Rusak, Perbaikan, Hilang, dan Nonaktif. Perangkat yang tidak dipakai lagi dinonaktifkan tanpa menghapus riwayatnya. | ✅ | Enam status; nonaktif tidak menghapus; Terdistribusi tidak dapat dinonaktifkan; riwayat via `device.*`. |
| AC-AD-30.6 | Admin dapat mencari dan menyaring perangkat berdasarkan jenis, status, dan lokasi. | ✅ | Cari (seri, kode aset, merek, tipe) + saring jenis, status, lokasi. |
| AC-AD-30.7 | Admin dapat mencetak label QR satu per satu, sekaligus untuk banyak perangkat, atau mencetak ulang label yang rusak tanpa mengubah identitas perangkat. Label memuat QR dan kode aset yang dapat dibaca. | ✅ | Label SVG (bacon/bacon-qr-code) memuat QR kode aset + kode terbaca; satu, banyak (maks. 200), dan cetak ulang tanpa mengubah kode. |

## 4. Kondisi kode saat ini

TA3.2 (2026-12-13): `App\Domain\Inventory` (`Devices`, `DeviceImport`, `DeviceLabels`), model `Device`, enum `DeviceStatus`/`DeviceCondition`, API `/api/v1/devices`, halaman `/admin/inventaris` dan `/admin/inventaris/label`. Paket QR: bacon/bacon-qr-code (dipilih user 2026-12-13). Keterkaitan pengadaan (AC-30.4) menunggu TA3.3.

## 5. Ketergantungan

- AD-34 (✅ TA3.1); paket QR: bacon/bacon-qr-code (disetujui user)

## 6. Rancangan data, API, dan halaman

- **Tabel `devices`:** asset_code (unik, `EDK-000001`, tetap), device_type_id (rujukan AD-34), brand, model_name, serial_number (unik), acquired_on DATE, condition, status, school_id (null = kantor), notes, deactivated_at DATETIME(6). Tidak ada hapus.
- **API (`role:admin`):** `GET|POST /devices`, `GET|PATCH /devices/{id}`, `POST .../status|deactivate|activate`, `POST /devices/import`, `GET /devices/import-template`, `GET /devices/labels?ids[]=`.
- **Halaman:** `/admin/inventaris` (daftar, saring, dialog daftarkan/ubah/unggah) dan `/admin/inventaris/label?ids=1,2` (cetak stiker).
- **Audit:** `device.created|updated|status_changed|deactivated|activated|label_printed`, `device_import.completed`.

## 7. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.

## 8. Pertanyaan terbuka

- Keterkaitan perangkat ↔ pengadaan (AC-30.4) dan batas jumlah disetujui: TA3.3.
- Penyambungan `DeviceCounts` (AD-10) ke alokasi/distribusi per Pertemuan menunggu TA3.4; inventaris saja tidak memuat alokasi.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-13 | TA3.2: AC-30.1–30.3, 30.5–30.7 ✅; AC-30.4 ⏸ menunggu AD-29; rancangan diisi |
