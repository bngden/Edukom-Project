# PRD AD-36 — Pengelolaan Akun Pengguna dan Hak Akses

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-36 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/pengaturan` |
| Task | TA7.4 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-36 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk mengelola akun pengguna operasional, yaitu akun Kurir dan Teknisi, sedangkan akun Tentor terbentuk melalui AD-05 dan akun Admin dikelola Owner. Admin dapat membuat akun dengan nama, kontak, dan peran, mengirim undangan aktivasi, menonaktifkan atau mengaktifkan kembali akun, dan mengatur ulang kata sandi. Setiap akun hanya memperoleh akses sesuai perannya: Tentor terbatas pada data miliknya dan Pertemuan yang ditugaskan, Kurir pada tugas distribusinya, dan Teknisi pada data perangkat untuk perbaikan.

## 2. User story

**AD-36.1** Sebagai Admin, saya ingin membuat akun Kurir dan Teknisi dengan nama, kontak, dan peran lalu mengirim undangan aktivasi agar petugas lapangan dapat memakai sistem.

**AD-36.2** Sebagai Admin, saya ingin menonaktifkan, mengaktifkan kembali, dan mengatur ulang kata sandi akun pengguna agar akses petugas yang sudah tidak bertugas dapat dihentikan.

**AD-36.3** Sebagai Admin, saya ingin setiap akun hanya dapat mengakses data sesuai perannya dan percobaan akses yang tidak berwenang ditolak agar data perusahaan terlindungi.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-36.1 | Peran pengguna adalah Owner, Admin, Tentor, Kurir, dan Teknisi. Tentor Pengganti adalah Tentor yang memperoleh akses sebatas Pertemuan yang digantikannya. | ⬜ |  |
| AC-AD-36.2 | Admin membuat akun Kurir dan Teknisi dengan nama, kontak, dan peran, lalu sistem mengirim undangan aktivasi. Akun Tentor terbentuk dari AD-05, dan akun Admin dikelola Owner (OW-16). | ⬜ |  |
| AC-AD-36.3 | Admin dapat menonaktifkan, mengaktifkan kembali, dan mengatur ulang kata sandi akun Tentor, Kurir, dan Teknisi. Akun tidak dihapus agar riwayat pekerjaannya tetap tersimpan. | ⬜ |  |
| AC-AD-36.4 | Tentor hanya dapat melihat data miliknya sendiri dan data Pertemuan yang ditugaskan kepadanya. Kurir hanya melihat tugas distribusinya, dan Teknisi hanya melihat data perangkat yang diperlukan untuk perbaikan. | ⬜ |  |
| AC-AD-36.5 | Percobaan akses yang tidak berwenang ditolak dan tercatat pada riwayat perubahan data (OW-14). | ⬜ |  |

## 4. Kondisi kode saat ini

Login, penguncian akun, `role` middleware, `edukom:create-user` sudah ada; halaman kelola akun belum.

## 5. Ketergantungan

- ✅ T0.1, T0.2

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
