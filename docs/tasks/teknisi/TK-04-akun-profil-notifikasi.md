# PRD TK-04 — Akun, Profil, dan Notifikasi Teknisi

| Atribut | Nilai |
|---|---|
| Kode SRS | TK-04 (revisi 2026-12-07) |
| Peran | Teknisi |
| Menu | `/aktivasi/{token}`, `/teknisi/profil`, `/p/{qr_token}`, panel notifikasi |
| Task | TTK0 |
| Status | ✅ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TK-04, § 5.4.1, § 5.4.3 |
| Diperbarui | 2026-12-11 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Teknisi untuk mengaktifkan akun dari undangan, masuk ke sistem, mengelola profil dan kata sandinya, membuka profil perangkat dengan memindai label QR, serta menerima notifikasi. Notifikasi Teknisi meliputi tiket perbaikan baru, perangkat yang sudah tiba di kantor, dan hasil konfirmasi Admin atas pengajuan Tidak Dapat Diperbaiki.

## 2. User story

**TK-04.1** Sebagai Teknisi, saya ingin mengaktifkan akun dari undangan, masuk ke sistem, serta mengubah kontak dan kata sandi agar akun saya siap dipakai dan aman.

**TK-04.2** Sebagai Teknisi, saya ingin membuka profil dan riwayat perbaikan perangkat dengan memindai label QR agar saya cepat mengenali unit yang saya tangani.

**TK-04.3** Sebagai Teknisi, saya ingin menerima notifikasi tiket baru, perangkat yang sudah tiba, dan hasil konfirmasi Admin agar pekerjaan perbaikan tidak tertunda.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TK-04.1 | Teknisi mengaktifkan akun melalui undangan dari Admin dengan menetapkan kata sandi, lalu masuk ke sistem dengan akun tersebut dan dapat mengubah kontak serta kata sandinya. | ✅ | `/teknisi/akun` memakai controller Lapangan bersama Kurir; aktivasi `/aktivasi/{token}` umum; setelah masuk `/beranda` → `/teknisi`. |
| AC-TK-04.2 | Teknisi dapat membuka profil dan riwayat perbaikan perangkat dengan memindai label QR, tanpa akses ke data penggajian maupun administrasi siswa. | ✅ | `/teknisi/pindai` → `/p/{kode aset}` (D1 QR berisi tautan, tetap D16); Teknisi melihat riwayat lengkap termasuk tiket perbaikan; tindakan/suku cadang/biaya menyusul TTK2. Teknisi 403 + `access_denials` di rute peran lain. |
| AC-TK-04.3 | Notifikasi disampaikan di dalam sistem dan memuat jenis kejadian, data terkait, waktu, serta tautan ke halaman tindakan, dengan keterangan Belum Dibaca atau Sudah Dibaca. | ✅ | `repair_ticket.created`, `repair_ticket.device_arrived`, `repair_ticket.unrepairable_decided` ke `Recipients::technicians()` (aktif saja); tautan ke `/teknisi/tiket/{id}` tersambung otomatis saat TTK1 menambah rutenya. |

## 4. Kondisi kode saat ini

- Login, peran `teknisi` (T0.1, T0.2), `Notifier` (T0.4), undangan aktivasi Tentor (AD-05).
- Bila irisan Kurir sudah dikerjakan: `/aktivasi/{token}` umum, endpoint `me/profile`, `me/password`, `me/notifications`, komponen pemindai QR, rute `/p/{qr_token}` (KR-05, KR-06) — **pakai ulang, jangan dibuat ulang**.

## 5. Pekerjaan

- [ ] Layout `/teknisi` responsif (desktop + ponsel): menu Tiket, Pindai Perangkat, Notifikasi, Profil.
- [ ] Aktivasi akun: halaman umum `/aktivasi/{token}` → arahkan ke `/teknisi/tiket`. Sementara AD-36 belum ada: `edukom:create-user --role=teknisi` + undangan.
- [ ] Profil: ubah kontak + kata sandi (sama dengan KR-06).
- [ ] Profil perangkat via QR (`/p/{qr_token}`, `DeviceProfiles::forRole`) — tampilan Teknisi: identitas perangkat, status, lokasi, kendala terbuka, tiket aktif (tautan), **riwayat perbaikan** lengkap (tiket, tindakan, suku cadang, biaya, Teknisi, tanggal).
- [ ] Batas akses: middleware + Policy menolak Teknisi pada rute penggajian, presensi, siswa, kelas, laporan Pertemuan (403 + `access_denials`). Resource perangkat untuk Teknisi tidak memuat data siswa/penggajian.
- [ ] Notifikasi Teknisi: `repair_ticket.opened` (tiket baru, dipicu AD-33.3), `repair_ticket.device_arrived` (dipicu penjemputan KR-03), `repair_ticket.unrepairable_decided` (dipicu AD-33.5). Memuat jenis, data terkait, waktu, tautan ke `/teknisi/tiket/{id}`; tandai satu/semua sudah dibaca.

## 6. Rancangan data

Tidak ada tabel baru (lihat KR-06). Penerima notifikasi Teknisi: semua pengguna aktif berperan `teknisi` (`Recipients::technicians()`).

## 7. API dan halaman

- Dipakai bersama Kurir: `POST /aktivasi/{token}`, `GET/PUT /api/v1/me/profile`, `PUT /api/v1/me/password`, `GET /api/v1/me/notifications` (+ `read`, `read-all`).
- `GET /api/v1/devices/by-qr/{qr_token}` — Resource Teknisi menyertakan riwayat perbaikan.
- Halaman `/teknisi/profil`, `/teknisi/pindai`, `/p/{qr_token}`.

## 8. Ditunda / ketergantungan

- KR-05, KR-06 (bila belum dikerjakan, TTK0 yang membangun bagian bersama dan TKR memakai ulang).
- ❌ AD-36 (akun Teknisi dari antarmuka Admin), ❌ AD-30 (perangkat + QR), ❌ AD-33 (pemicu tiket baru dan hasil konfirmasi).

## 9. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.
- Teknisi → 403 di seluruh rute `/owner`, `/admin`, `/tentor`, `/kurir`, serta endpoint penggajian/siswa; tercatat di `access_denials`.
- Profil QR untuk Teknisi memuat riwayat perbaikan; untuk Kurir tidak.
- Tamu memindai QR → login dulu, tanpa data perangkat.
- Ketiga jenis notifikasi terkirim ke semua Teknisi aktif dengan tautan yang benar; Teknisi nonaktif tidak menerima.

## 10. Pertanyaan terbuka

- Notifikasi "perangkat sudah tiba" dikirim ke semua Teknisi atau hanya `handled_by` tiket? Tiket yang baru tiba umumnya masih Dibuka (belum ada `handled_by`), jadi usulan: semua Teknisi aktif.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-11 | Dibuat dari SRS revisi dosen 2026-12-07 § TK-04 |
