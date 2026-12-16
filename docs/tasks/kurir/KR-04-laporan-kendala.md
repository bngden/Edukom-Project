# PRD KR-04 — Pelaporan Kendala Perangkat

| Atribut | Nilai |
|---|---|
| Kode SRS | KR-04 (revisi 2026-12-07) |
| Peran | Kurir |
| Menu | `/kurir/laporan-kendala` |
| Task | TKR4 |
| Status | 🟡 (sisa: bagian penjemputan di TKR5) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § KR-04, § 5.4.6, Lampiran B (Laporan Kendala) |
| Diperbarui | 2026-12-11 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Kurir untuk melaporkan kendala perangkat yang ditemukan saat pengantaran atau penjemputan, dari menu pelaporan atau langsung dari layar penjemputan. Kurir memindai label QR atau mengetik kode aset, lalu mengisi kategori kendala, uraian, dan foto perangkat, sedangkan identitas perangkat, pelapor, sekolah, dan waktu terisi otomatis. Laporan kerusakan langsung menandai perangkat Rusak, laporan diteruskan kepada Admin, dan laporan yang dibuat saat sambungan terputus dikirim ketika sambungan kembali.

Alur dan tabel laporan **sama** dengan TN-18 (Tentor) dan AD-33.2 (Admin) — bangun satu Domain `DeviceIssueReports`.

## 2. User story

**KR-04.1** Sebagai Kurir, saya ingin membuat laporan kendala dari menu pelaporan atau dari layar penjemputan dengan data perangkat dan sekolah terisi otomatis agar laporan cepat dibuat di lapangan.

**KR-04.2** Sebagai Kurir, saya ingin mengisi kategori kendala, uraian, dan foto perangkat agar Admin memahami kondisi perangkat.

**KR-04.3** Sebagai Kurir, saya ingin perangkat yang saya laporkan rusak langsung ditandai Rusak agar perangkat tersebut tidak dikirim kembali sebelum diperbaiki.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-KR-04.1 | Laporan dapat dibuat dari menu pelaporan kendala atau langsung dari layar penjemputan dengan data perangkat dan sekolah terisi otomatis. | ✅ | Menu `/kurir/laporan-kendala` + `/baru` (kode/QR → profil singkat → formulir); perangkat, pelapor, sekolah, waktu server otomatis. Dari penjemputan: parameter `unit` sudah menautkan laporan ke unit (tombol di layar penjemputan menyusul di TKR5). |
| AC-KR-04.2 | Kategori kendala, uraian, dan foto perangkat wajib diisi. | ✅ | Kategori aktif, uraian, foto kamera (JPG/PNG maks. 5 MB) wajib; 422 per kolom. |
| AC-KR-04.3 | Laporan kerusakan langsung mengubah status perangkat menjadi Rusak. Pada penjemputan, perangkat tetap dihitung sudah dijemput dan berpindah lokasi ke kantor. | 🟡 | Kategori `is_damage` → Rusak + `previous_device_status` ✅. Bagian "tetap dihitung dijemput, pindah ke kantor" menunggu serah terima penjemputan (TKR5). |
| AC-KR-04.4 | Laporan diteruskan kepada Admin. Bila sambungan internet terputus, laporan dikirim saat sambungan kembali. | ✅ | Notifikasi `device_issue.reported` ke Admin; antrean IndexedDB (foto dikompres) + kirim otomatis saat `online`; `client_token` unik → tanpa laporan ganda. Daftar "Laporan saya" memuat status. |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini. Parameter `damage_report_verification_workdays` (T1.1) sudah ada untuk sisi Admin.

## 5. Pekerjaan

- [ ] Menu "Laporkan Kendala": pindai QR / ketik kode aset (komponen TKR1) → tampilkan profil singkat (KR-05) → formulir.
- [ ] Isian otomatis (tidak dapat diubah Kurir): perangkat, pelapor, sekolah (dari lokasi perangkat atau tugas yang sedang berjalan), waktu server.
- [ ] Isian wajib: kategori kendala (dari daftar rujukan AD-34, hanya butir aktif), uraian, minimal satu foto dari kamera.
- [ ] Kategori ditandai sebagai **kerusakan** (mis. kolom `is_damage` pada rujukan) — laporan kerusakan langsung: perangkat → Rusak, simpan `previous_status` untuk pemulihan bila Admin menolak (Lampiran B). Kategori bukan kerusakan tidak mengubah status.
- [ ] Bila dibuka dari layar penjemputan: kaitkan ke `assignment_item`, unit tetap dihitung dijemput (lihat KR-03).
- [ ] Penyimpanan sementara saat luring: isian + foto terkompresi disimpan di IndexedDB peramban, antrean kirim otomatis saat `online` kembali, status "Menunggu dikirim" terlihat oleh Kurir (§ 5.4.6).
- [ ] `client_token` (UUID dibuat di klien saat formulir dibuka) unik di server — kirim ulang tidak membuat laporan ganda (REL-04).
- [ ] Waktu laporan = waktu server saat diterima; simpan juga `client_created_at` sebagai informasi.
- [ ] Notifikasi `device_issue.reported` ke Admin; daftar "Laporan saya" berisi status Dilaporkan / Dikonfirmasi / Ditolak / Selesai.
- [ ] Audit: `device_issue.reported`, `device.status_changed` (→ Rusak).

## 6. Rancangan data (usulan — difinalkan di rencana agent)

`device_issue_reports` (dipakai bersama TN-18, AD-33, TK-01):

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id`, `device_id`, `reporter_id` → `users`, `school_id` null | | |
| `category_id` | FK rujukan kategori kendala | |
| `description` | text | |
| `status` | string | `reported`, `confirmed`, `rejected`, `closed` (Lampiran B) |
| `is_damage` | bool | salinan sifat kategori saat lapor |
| `previous_device_status` | string null | untuk pemulihan bila ditolak |
| `assignment_item_id` | FK null | bila dari penjemputan |
| `client_token` | uuid unik | idempotensi |
| `reported_at` | `DATETIME(6)` | waktu server |
| `client_created_at` | `DATETIME(6)` null | |

Foto: tabel berkas/lampiran AD-38 (relasi polymorphic), disk privat.

## 7. API dan halaman

- `POST /api/v1/device-issues` — multipart, dipakai Kurir, Tentor, Admin (otorisasi per peran; Teknisi tidak).
- `GET /api/v1/courier/device-issues` — laporan milik sendiri.
- Halaman `/kurir/laporan-kendala` (daftar), `/kurir/laporan-kendala/baru`.

## 8. Ditunda / ketergantungan

- TKR1; ❌ AD-34 (kategori kendala), ❌ AD-30 (status perangkat), ❌ AD-33 (verifikasi + notifikasi hasil ke pelapor, lihat KR-06.3).
- Koordinasi dengan TN-18: siapa pun yang lebih dulu dikerjakan membuat Domain dan tabel; yang lain memakai ulang.

## 9. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.
- Isian wajib kosong → 422 per kolom.
- Laporan kerusakan → perangkat Rusak + `previous_device_status` tersimpan; laporan bukan kerusakan → status tetap.
- Kirim ulang `client_token` sama → satu laporan.
- Laporan dari penjemputan → unit tetap dihitung dijemput dan lokasinya kantor.
- Kurir tidak dapat melihat laporan pelapor lain.
- Uji manual: matikan jaringan, buat laporan, nyalakan jaringan → laporan terkirim sekali.

## 10. Pertanyaan terbuka

- Kategori mana yang dianggap "kerusakan"? Lampiran B hanya menyebut "Unit tidak berfungsi". Usulan: tanda `is_damage` per butir kategori di AD-34, diatur Admin.
- Berapa foto maksimal per laporan? Usulan: ikuti parameter berkas unggahan Owner.
- Bila perangkat yang dilaporkan sedang Terdistribusi di sekolah dan dilaporkan rusak, apakah otomatis dibuat kebutuhan penjemputan atau tunggu keputusan Admin (AD-33.4)? Usulan: tunggu Admin.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-16 | TKR4: status implementasi diperbarui (Laporan kendala Kurir) |
| 2026-12-11 | Dibuat dari SRS revisi dosen 2026-12-07 § KR-04 |
