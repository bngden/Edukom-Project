# PRD KR-06 — Akun, Profil, dan Notifikasi Kurir

| Atribut | Nilai |
|---|---|
| Kode SRS | KR-06 (revisi 2026-12-07) |
| Peran | Kurir |
| Menu | `/aktivasi/{token}`, `/kurir/profil`, `/kurir/riwayat`, panel notifikasi |
| Task | TKR0 (akun, profil, notifikasi), TKR2 (riwayat tugas) |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § KR-06, § 5.4.1 |
| Diperbarui | 2026-12-11 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Kurir untuk mengaktifkan akun dari undangan, masuk ke sistem, mengelola profil dan kata sandinya, melihat riwayat tugas yang sudah selesai, serta menerima notifikasi. Notifikasi Kurir meliputi tugas baru, perubahan atau pembatalan tugas, perubahan jadwal Pertemuan terkait, dan hasil verifikasi laporan kendala.

## 2. User story

**KR-06.1** Sebagai Kurir, saya ingin mengaktifkan akun dari undangan, masuk ke sistem, serta mengubah kontak dan kata sandi agar akun saya siap dipakai dan aman.

**KR-06.2** Sebagai Kurir, saya ingin melihat riwayat tugas yang sudah saya selesaikan agar saya dapat menelusuri pekerjaan saya.

**KR-06.3** Sebagai Kurir, saya ingin menerima notifikasi tugas baru, perubahan tugas, perubahan jadwal, dan hasil laporan kendala agar saya selalu bekerja dengan informasi terbaru.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-KR-06.1 | Kurir mengaktifkan akun melalui undangan dari Admin dengan menetapkan kata sandi, lalu masuk ke sistem dengan akun tersebut dan dapat mengubah kontak serta kata sandinya. | ✅ | Aktivasi memakai `UserAccounts::activate`; halaman `/kurir/akun` mengubah kontak, kata sandi lewat `/akun/kata-sandi`. Test: `KurirAccountTest`. |
| AC-KR-06.2 | Kurir dapat melihat riwayat tugas yang sudah selesai beserta unit, sekolah, dan waktu serah terimanya. | ✅ | `/kurir/riwayat` memuat tugas Selesai (nomor, sekolah, jumlah unit diserahterimakan, waktu selesai, serah terima terakhir), tertaut dari Akun dan halaman Tugas (TKR2). |
| AC-KR-06.3 | Notifikasi disampaikan di dalam sistem dan memuat jenis kejadian, data terkait, waktu, serta tautan ke halaman tindakan, dengan keterangan Belum Dibaca atau Sudah Dibaca. | 🟡 | Panel `/kurir/notifikasi` + tandai dibaca selesai; pemicu notifikasi tugas/laporan menunggu TKR2 dan TKR4. |

## 4. Kondisi kode saat ini

- Login, penguncian akun, peran `kurir` (T0.1, T0.2); `edukom:create-user` untuk membuat akun lewat command.
- Undangan aktivasi Tentor: broker `invitations` (berlaku 7 hari) + halaman `/aktivasi/{token}` (AD-05) — perlu digeneralisasi untuk Kurir dan Teknisi.
- `Notifier` + panel notifikasi di layout Admin (T0.4, AD-40).
- Belum ada layout `/kurir`, halaman profil, maupun riwayat tugas.

## 5. Pekerjaan

- [ ] Layout `/kurir` mobile-first: navigasi bawah (Tugas, Pindai, Laporan, Notifikasi, Profil), ikon lonceng dengan jumlah belum dibaca.
- [ ] Generalisasi halaman `/aktivasi/{token}` agar berlaku untuk semua peran yang diundang; setelah aktivasi diarahkan ke beranda peran (`/kurir/tugas`).
- [ ] Sementara AD-36 belum dibangun: akun Kurir dibuat lewat `edukom:create-user --role=kurir` + kirim undangan (catat di `DECISIONS.md`, lanjutan keputusan K7).
- [ ] Profil: ubah nomor kontak (kolom lain lihat pertanyaan terbuka), ganti kata sandi (memakai alur yang sama dengan Admin; sesi lain dibatalkan saat ganti kata sandi, SEC-03).
- [ ] Riwayat tugas `/kurir/riwayat`: tugas Selesai milik sendiri, penyaring tanggal; rincian unit, sekolah, waktu serah terima (dari `handover_records`).
- [ ] Notifikasi Kurir (di dalam sistem saja, keputusan Lampiran E no. 5): `assignment.created`, `assignment.updated`, `assignment.cancelled`, `assignment.meeting_changed`, `device_issue.verified` (dikonfirmasi/ditolak/selesai). Masing-masing memuat jenis, data terkait, waktu, tautan ke halaman tindakan; tandai satu/semua sudah dibaca.
- [ ] Notifikasi tidak memuat data pribadi yang tidak perlu; kegagalan kirim tidak membatalkan proses pemicu (AC-AD-40.4).
- [ ] Audit: `user.activated`, `user.profile_updated`, `user.password_changed`.

## 6. Rancangan data

Tidak ada tabel baru bila `users` sudah memuat `phone`, `invited_at`, `activated_at` (cek; bila belum, tambahkan kolom
yang sama seperti pada `tutors`). Notifikasi memakai tabel `notifications` Laravel dari T0.4.

## 7. API dan halaman

- `POST /aktivasi/{token}` (tamu), `GET/PUT /api/v1/me/profile`, `PUT /api/v1/me/password`.
- `GET /api/v1/me/notifications`, `POST /api/v1/me/notifications/{id}/read`, `POST /api/v1/me/notifications/read-all`.
- `GET /api/v1/courier/assignments/history`.
- Endpoint `me/*` dipakai bersama Teknisi (TK-04).

## 8. Ditunda / ketergantungan

- ❌ AD-36 (Admin membuat akun Kurir dan mengirim undangan dari antarmuka).
- ❌ AD-31, AD-09, AD-33 (pemicu notifikasi); TKR0 cukup menyiapkan kelas notifikasi + penerima.

## 9. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.
- Token undangan sekali pakai dan kedaluwarsa; akun Kurir nonaktif tidak dapat masuk.
- Kurir tidak dapat membuka `/admin/*`, `/owner/*`, `/tentor/*`, `/teknisi/*` → 403 + tercatat.
- Riwayat hanya berisi tugas Selesai milik sendiri.
- Tandai sudah dibaca hanya untuk notifikasi milik sendiri.

## 10. Pertanyaan terbuka

- Kolom profil apa yang boleh diubah Kurir sendiri (nama, surel)? SRS hanya menyebut "kontak dan kata sandi". Usulan: nomor kontak + kata sandi; nama dan surel diubah Admin.
- Masa sesi Kurir (SEC-03: "masa Tentor dan Kurir menyusul").

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-16 | TKR0: status implementasi diperbarui (Layout dan akun Kurir) |
| 2026-12-11 | Dibuat dari SRS revisi dosen 2026-12-07 § KR-06 |
