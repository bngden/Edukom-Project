# PRD TN-19 — Akun, Profil, dan Notifikasi Tentor

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-19 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/akun` |
| Task | TT0.2 |
| Status | 🟡 |
| Pasangan sisi Admin/Owner | AD-05 (undangan), AD-36 (akun), AD-40 (pola profil Admin) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-19 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk mengaktifkan akun dari undangan, masuk ke sistem, mengelola profil dan kata sandinya, serta menerima notifikasi. Tentor dapat memperbarui kontaknya, sedangkan alamat domisili dan rekening bank diubah melalui Admin. Notifikasi Tentor meliputi jadwal baru atau berubah, permintaan menjadi pengganti, hasil izin, hasil pemeriksaan dokumen dan laporan, pengingat materi rencana, presensi pulang, dan klarifikasi, slip honorarium, serta hasil sanggahan.

## 2. User story

**TN-19.1** Sebagai Tentor, saya ingin mengaktifkan akun dari undangan dan masuk ke sistem dengan akun saya agar saya dapat memakai seluruh fitur Tentor.

**TN-19.2** Sebagai Tentor, saya ingin mengubah kontak dan kata sandi saya agar data akun saya tetap terkini dan aman.

**TN-19.3** Sebagai Tentor, saya ingin menerima notifikasi atas jadwal, permintaan pengganti, hasil izin, hasil pemeriksaan, pengingat, dan slip beserta tautan ke halaman terkait agar tidak ada kewajiban yang terlewat.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-19.1 | Tentor mengaktifkan akun melalui undangan dari Admin dengan menetapkan kata sandi, lalu masuk ke sistem dengan akun tersebut. | ✅ | Aktivasi lewat undangan (`ActivationController`, TA-R3) dan login sudah ada. |
| AC-TN-19.2 | Tentor dapat mengubah kontak dan kata sandinya. Alamat domisili, titik lokasi domisili, dan rekening bank hanya dapat diubah Admin. | 🟡 | Ganti kata sandi (`/akun/kata-sandi`) ✅; ubah kontak oleh Tentor belum. |
| AC-TN-19.3 | Notifikasi disampaikan di dalam sistem dan memuat jenis kejadian, data terkait, waktu, serta tautan ke halaman tindakan, dengan keterangan Belum Dibaca atau Sudah Dibaca. | 🟡 | Notifikasi di dalam sistem + baca/baca semua ✅; halaman daftar notifikasi Tentor dan tautan tindakan ke halaman Tentor belum. |
| AC-TN-19.4 | Tentor nonaktif tetap dapat masuk ke sistem dalam batas waktu tertentu untuk menyelesaikan laporan dan mengunduh slip lamanya. | 🟡 | `TutorAccounts::allowsLogin` ✅; pembatasan hanya laporan lama + slip belum. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- `ActivationController`, `PasswordController`, `NotificationController` (umum), `TutorAccounts::allowsLogin`; profil Admin (AD-40) bisa dijadikan pola.

## 5. Pekerjaan

- [ ] Profil Tentor: ubah telepon & surel (domisili & rekening baca saja).
- [ ] Halaman notifikasi Tentor + pemetaan tautan event → rute `/tentor/...`.
- [ ] Middleware `tutor.inactive-scope`: tentor nonaktif hanya laporan Pertemuan sebelum tanggal nonaktif + slip.

## 6. Rancangan data

Tidak ada tabel baru.

## 7. API dan halaman

- `GET/PUT /api/v1/tentor/profile` · halaman `/tentor/akun`, `/tentor/notifikasi`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [ ] Tentor tidak dapat mengubah domisili/rekening (field diabaikan/422).
- [ ] Tentor nonaktif: rute lain 403, laporan lama & slip boleh.
- [ ] Notifikasi milik sendiri saja.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
