# PRD AD-37 — Penentuan Jarak Domisili Tentor ke Sekolah

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-37 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/tentor` |
| Task | TA7.4 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-37 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menentukan jarak antara domisili tentor dan setiap sekolah mitra dengan satu cara yang sama, yaitu jarak tempuh jalan dari titik lokasi domisili tentor ke titik lokasi sekolah. Jarak ini dipakai pada rekomendasi calon pengganti, peringatan jeda antarsekolah, dan uang transportasi. Admin dapat melihat jarak setiap tentor ke sekolah beserta tanggal penentuannya, dan mengisi jarak secara manual dengan alasan bila jarak belum dapat ditentukan sistem.

## 2. User story

**AD-37.1** Sebagai Admin, saya ingin jarak domisili tentor ke sekolah ditentukan sistem dengan satu cara yang sama agar rekomendasi pengganti dan uang transportasi memakai acuan jarak yang sama.

**AD-37.2** Sebagai Admin, saya ingin melihat jarak setiap tentor ke sekolah beserta tanggal penentuannya agar saya dapat memeriksa dasar uang transportasi.

**AD-37.3** Sebagai Admin, saya ingin mengisi jarak secara manual dengan alasan bila sistem belum dapat menentukannya agar perhitungan honorarium tidak terhambat.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-37.1 | Jarak ditentukan dari titik lokasi domisili tentor ke titik lokasi sekolah mitra berdasarkan jarak tempuh jalan. | ⬜ |  |
| AC-AD-37.2 | Jarak disimpan bersama tanggal penentuannya dan ditampilkan kepada pengguna yang berwenang tanpa menampilkan alamat domisili tentor. | ⬜ |  |
| AC-AD-37.3 | Bila jarak belum dapat ditentukan, sistem menampilkan keterangan Jarak Belum Tersedia tanpa menghentikan proses lain, dan Admin dapat mengisi jarak secara manual disertai alasan. | ⬜ |  |
| AC-AD-37.4 | Perubahan lokasi domisili atau lokasi sekolah menghasilkan penentuan jarak baru, tetapi tidak mengubah jarak yang sudah dipakai pada periode penggajian yang telah ditutup. | ⬜ |  |

## 4. Kondisi kode saat ini

`TutorDistances` (jarak manual + garis lurus) sudah ada di detail tentor.

## 5. Ketergantungan

- AD-01 (titik sekolah), AD-05 (domisili)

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
