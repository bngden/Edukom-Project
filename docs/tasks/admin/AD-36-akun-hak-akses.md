# PRD AD-36 — Pengelolaan Akun Pengguna dan Hak Akses

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-36 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/pengaturan` |
| Task | TA7.4 |
| Status | 🟡 Sebagian |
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
| AC-AD-36.1 | Peran pengguna adalah Owner, Admin, Tentor, Kurir, dan Teknisi. Tentor Pengganti adalah Tentor yang memperoleh akses sebatas Pertemuan yang digantikannya. | ✅ | Dites `AccountManagementTest`. |
| AC-AD-36.2 | Admin membuat akun Kurir dan Teknisi dengan nama, kontak, dan peran, lalu sistem mengirim undangan aktivasi. Akun Tentor terbentuk dari AD-05, dan akun Admin dikelola Owner (OW-16). | ✅ | Kurir/Teknisi dibuat Admin; Tentor via AD-05; Admin oleh Owner. |
| AC-AD-36.3 | Admin dapat menonaktifkan, mengaktifkan kembali, dan mengatur ulang kata sandi akun Tentor, Kurir, dan Teknisi. Akun tidak dihapus agar riwayat pekerjaannya tetap tersimpan. | ✅ | Tanpa hapus; sesi diakhiri. |
| AC-AD-36.4 | Tentor hanya dapat melihat data miliknya sendiri dan data Pertemuan yang ditugaskan kepadanya. Kurir hanya melihat tugas distribusinya, dan Teknisi hanya melihat data perangkat yang diperlukan untuk perbaikan. | 🟡 | Penolakan akses dites; pembatasan data Tentor/Kurir/Teknisi ⏸ modul masing-masing. |
| AC-AD-36.5 | Percobaan akses yang tidak berwenang ditolak dan tercatat pada riwayat perubahan data (OW-14). | ✅ | `access.denied` dicatat. |

## 4. Kondisi kode saat ini

Halaman `/admin/pengaturan/akun` + API `/api/v1/users`: buat Kurir/Teknisi + undangan, nonaktifkan, aktifkan, atur ulang kata sandi. Pembatasan data per peran menunggu modul Tentor/Kurir/Teknisi.

## 5. Ketergantungan

- ✅ T0.1, T0.2

## 6. Rancangan data, API, dan halaman

- Kolom baru `users.phone`, `invited_at`, `activated_at`. Domain `App\Domain\Access\UserAccounts` (buat, undang, nonaktifkan, aktifkan, atur ulang kata sandi, aktivasi).
- API `role:admin`: `GET/POST /api/v1/users`, `POST /users/{id}/deactivate|reactivate|reset-password`. Halaman `/admin/pengaturan/akun`.
- Audit `user.created|invitation_sent|activated|deactivated|reactivated|password_reset`; akses tidak berwenang dicatat `access.denied` (T0.x).

## 7. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.

## 8. Pertanyaan terbuka

- Belum ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-13 | Sisi Admin diimplementasikan pada TA7.4. |
