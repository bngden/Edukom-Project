# PRD TN-14 — Presensi Masuk dan Pulang

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-14 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/presensi` |
| Task | TT2.1 |
| Status | 🟡 |
| Pasangan sisi Admin/Owner | AD-20 (pemantauan), AD-21/22 (koreksi & validasi), AD-01.13 (area sekolah) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-14 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor dan Tentor Pengganti untuk melakukan presensi masuk dan presensi pulang pada setiap sesi melalui telepon genggam saat berada di sekolah mitra, sebagai pengganti lembar presensi fisik. Tentor memilih sesi miliknya pada hari tersebut, termasuk sesi pengganti yang sudah disahkan, lalu sistem membaca lokasi saat tombol presensi ditekan dan memeriksanya terhadap area sekolah. Data yang dicatat adalah sesi, waktu presensi dari sistem, lokasi, dan hasil pemeriksaan. Untuk sesi berurutan di sekolah yang sama, presensi pulang dan presensi masuk sesi berikutnya dapat dilakukan dengan satu tindakan. Tentor dapat melihat riwayat presensinya dan diarahkan ke pengajuan koreksi bila presensi gagal karena kendala teknis.

## 2. User story

**TN-14.1** Sebagai Tentor, saya ingin memilih sesi hari ini lalu melakukan presensi masuk dan pulang dari telepon genggam saat berada di sekolah agar kehadiran saya tercatat tanpa lembar presensi fisik.

**TN-14.2** Sebagai Tentor, saya ingin mengetahui jarak saya ke sekolah dan alasan bila presensi ditolak agar saya dapat memperbaikinya di tempat.

**TN-14.3** Sebagai Tentor, saya ingin melakukan presensi pulang sekaligus presensi masuk sesi berikutnya di sekolah yang sama dengan satu tindakan agar pencatatan sesi berurutan tidak memakan waktu.

**TN-14.4** Sebagai Tentor Pengganti, saya ingin melakukan presensi pada Pertemuan yang ia gantikan dan sudah disahkan agar kehadiran saya tercatat atas nama saya.

**TN-14.5** Sebagai Tentor, saya ingin melihat riwayat presensi saya beserta status dan penandanya serta diarahkan ke pengajuan koreksi bila presensi gagal agar sesi yang saya ajar tetap dapat dihitung.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-14.1 | Tentor melihat daftar sesi miliknya pada hari tersebut, termasuk sesi pengganti yang sudah disahkan, lalu memilih sesi yang akan dipresensi. | ✅ | `AttendanceCheckIns`, `TentorCheckInTest` |
| AC-TN-14.2 | Presensi hanya diterima bila tentor berada di dalam area sekolah. Bila di luar area, sistem menampilkan jarak ke sekolah dan menolak presensi. | ✅ | `AttendanceCheckIns`, `TentorCheckInTest` |
| AC-TN-14.3 | Presensi masuk dan pulang hanya dapat dilakukan dalam rentang waktu yang ditetapkan Owner, dan waktu presensi mengikuti waktu sistem sehingga tidak dapat diubah tentor. | ✅ | Waktu server; antrean offline memakai jam HP bila selisih ≤ 120 menit dan ditandai Admin-verifikasi. |
| AC-TN-14.4 | Presensi masuk setelah sesi dimulai diberi penanda Terlambat. Keterlambatan yang melebihi toleransi tetap tercatat dan memerlukan klarifikasi. | ✅ | `AttendanceCheckIns`, `TentorCheckInTest` |
| AC-TN-14.5 | Presensi pulang hanya dapat dilakukan setelah presensi masuk pada hari yang sama. Tentor menerima pengingat bila belum melakukan presensi pulang. | ✅ | Pengingat dijadwalkan tiap 5 menit (jam selesai dan `checkout_reminder_time`). |
| AC-TN-14.6 | Sesi yang dibatalkan, dijadwalkan ulang, atau jatuh pada hari libur tidak dapat dipresensi, dan presensi ganda pada sesi yang sama ditolak. | ✅ | `AttendanceCheckIns`, `TentorCheckInTest` |
| AC-TN-14.7 | Tentor melihat riwayat presensinya beserta status, penanda, dan alasan penolakan. | ✅ | `AttendanceCheckIns`, `TentorCheckInTest` |
| AC-TN-14.8 | Bila presensi gagal karena kendala teknis, tentor diarahkan ke pengajuan koreksi presensi (TN-15). | ✅ | Pesan penolakan dan halaman mengarahkan ke koreksi; tautan ke `/tentor/presensi/koreksi` tersedia (TT2.5). |
| AC-TN-14.9 | Lokasi dibaca hanya saat tombol presensi ditekan dan hanya diterima bila ketelitiannya memenuhi batas yang ditetapkan Owner. Sistem tidak melacak lokasi tentor secara terus-menerus, dan setiap percobaan tercatat beserta waktu dan hasilnya. | ✅ | `AttendanceCheckIns`, `TentorCheckInTest` |
| AC-TN-14.10 | Tentor wajib mengizinkan akses lokasi pada peramban. Bila izin ditolak, sistem menampilkan petunjuk untuk mengaktifkannya. | ✅ | Peta izin ditolak → petunjuk mengaktifkan lokasi di halaman. |

## 4. Kondisi kode saat ini (branch `feat/TT2.1-presensi`)

- Tabel `attendances` dan `attendance_attempts` (kolom baru `check_in_offline`, `check_out_offline`, `checkout_reminders`, `received_at`, `offline`). `AttendanceCheckIns` (masuk/pulang/pulang+masuk/riwayat/pengingat), `TentorPresensiController`, halaman `/tentor/presensi` dengan antrean offline localStorage. Penandaan Tidak Hadir tetap di sisi Admin.

## 5. Pekerjaan

- [x] Domain `AttendanceCheckIns::checkIn/checkOut(Meeting, Tutor, lat, lng, accuracy)` — catat setiap percobaan; tolak di luar area (tampilkan jarak), di luar rentang waktu, ketelitian buruk, sesi batal/dijadwal ulang/libur, ganda.
- [x] Penanda Terlambat / melebihi toleransi → perlu klarifikasi (AD-22).
- [x] Sesi berurutan di sekolah sama: satu tindakan pulang + masuk.
- [x] Halaman `/tentor/presensi`: sesi hari ini, tombol presensi (Geolocation API, `enableHighAccuracy`), petunjuk izin lokasi, riwayat.
- [x] Penjadwal pengingat presensi pulang.
- [ ] HTTPS wajib untuk Geolocation (catat di CLAUDE.md) — ⏸ CLAUDE.md tidak boleh diubah agent; menunggu staging HTTPS.

## 6. Rancangan data

Keterlambatan dihitung dari `check_in_at` vs jam mulai (tanpa kolom baru); klarifikasi memakai status `needs_clarification`. Migrasi `2026_12_18_000002_add_tentor_checkin_columns`.

**Keputusan offline (pengguna, 2026-12-13):** presensi dari antrean offline memakai jam HP saat tombol ditekan bila selisih dengan jam server ≤ 120 menit (di luar itu jam server dipakai); ditandai `offline`, tidak disahkan otomatis, Admin memverifikasi.

## 7. API dan halaman

- `GET /api/v1/tentor/attendance/today` · `POST /api/v1/tentor/meetings/{id}/check-in` · `POST …/check-out` · `POST /api/v1/tentor/attendance/check-out-and-in` · `GET /api/v1/tentor/attendance/history`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Di luar radius → ditolak + jarak; percobaan tercatat.
- [x] Di luar rentang waktu atau ketelitian > batas → ditolak.
- [x] Terlambat & melebihi toleransi ditandai.
- [x] Pulang tanpa masuk ditolak; ganda ditolak; sesi batal/libur ditolak.
- [x] Sesi pengganti yang disahkan dapat dipresensi.
- [x] Waktu dari server, bukan klien.

## 10. Pertanyaan terbuka

- Uji lapangan: domain HTTPS untuk staging (Geolocation butuh HTTPS)?

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT2.1 selesai; keputusan presensi offline memakai jam HP wajar + verifikasi Admin |
