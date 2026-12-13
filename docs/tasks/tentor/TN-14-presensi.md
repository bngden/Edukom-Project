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
| AC-TN-14.1 | Tentor melihat daftar sesi miliknya pada hari tersebut, termasuk sesi pengganti yang sudah disahkan, lalu memilih sesi yang akan dipresensi. | ⬜ |  |
| AC-TN-14.2 | Presensi hanya diterima bila tentor berada di dalam area sekolah. Bila di luar area, sistem menampilkan jarak ke sekolah dan menolak presensi. | 🟡 | `schools.latitude/longitude/geofence_radius_m` + `attendance_attempts.distance_meters` ada; logika pemeriksaan belum. |
| AC-TN-14.3 | Presensi masuk dan pulang hanya dapat dilakukan dalam rentang waktu yang ditetapkan Owner, dan waktu presensi mengikuti waktu sistem sehingga tidak dapat diubah tentor. | 🟡 | Parameter `checkin_open_minutes_before_start`, `checkout_open_minutes_before_end` ada. |
| AC-TN-14.4 | Presensi masuk setelah sesi dimulai diberi penanda Terlambat. Keterlambatan yang melebihi toleransi tetap tercatat dan memerlukan klarifikasi. | 🟡 | Parameter `late_tolerance_minutes` ada. |
| AC-TN-14.5 | Presensi pulang hanya dapat dilakukan setelah presensi masuk pada hari yang sama. Tentor menerima pengingat bila belum melakukan presensi pulang. | 🟡 | Parameter `checkout_reminder_time` ada; pengingat belum. |
| AC-TN-14.6 | Sesi yang dibatalkan, dijadwalkan ulang, atau jatuh pada hari libur tidak dapat dipresensi, dan presensi ganda pada sesi yang sama ditolak. | ⬜ |  |
| AC-TN-14.7 | Tentor melihat riwayat presensinya beserta status, penanda, dan alasan penolakan. | 🟡 | `attendance_attempts` (accepted, reject_reason) ada. |
| AC-TN-14.8 | Bila presensi gagal karena kendala teknis, tentor diarahkan ke pengajuan koreksi presensi (TN-15). | ⬜ |  |
| AC-TN-14.9 | Lokasi dibaca hanya saat tombol presensi ditekan dan hanya diterima bila ketelitiannya memenuhi batas yang ditetapkan Owner. Sistem tidak melacak lokasi tentor secara terus-menerus, dan setiap percobaan tercatat beserta waktu dan hasilnya. | 🟡 | `attendance_attempts.accuracy_meters` + parameter `max_location_accuracy_meters` ada. |
| AC-TN-14.10 | Tentor wajib mengizinkan akses lokasi pada peramban. Bila izin ditolak, sistem menampilkan petunjuk untuk mengaktifkannya. | ⬜ |  |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- Tabel `attendances` (check_in/out + lokasi, status), `attendance_attempts`; domain `Attendances` hanya baca (AD-20). Penandaan Tidak Hadir (`absent_marking_time`) di sisi Admin.

## 5. Pekerjaan

- [ ] Domain `AttendanceCheckIns::checkIn/checkOut(Meeting, Tutor, lat, lng, accuracy)` — catat setiap percobaan; tolak di luar area (tampilkan jarak), di luar rentang waktu, ketelitian buruk, sesi batal/dijadwal ulang/libur, ganda.
- [ ] Penanda Terlambat / melebihi toleransi → perlu klarifikasi (AD-22).
- [ ] Sesi berurutan di sekolah sama: satu tindakan pulang + masuk.
- [ ] Halaman `/tentor/presensi`: sesi hari ini, tombol presensi (Geolocation API, `enableHighAccuracy`), petunjuk izin lokasi, riwayat.
- [ ] Penjadwal pengingat presensi pulang.
- [ ] HTTPS wajib untuk Geolocation (catat di CLAUDE.md).

## 6. Rancangan data

Tabel ada. Tambah `attendances.late_minutes`, `needs_clarification` bila belum ada.

## 7. API dan halaman

- `GET /api/v1/tentor/attendance/today` · `POST /api/v1/tentor/meetings/{id}/check-in` · `POST …/check-out` · `POST /api/v1/tentor/attendance/check-out-and-in` · `GET /api/v1/tentor/attendance/history`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [ ] Di luar radius → ditolak + jarak; percobaan tercatat.
- [ ] Di luar rentang waktu atau ketelitian > batas → ditolak.
- [ ] Terlambat & melebihi toleransi ditandai.
- [ ] Pulang tanpa masuk ditolak; ganda ditolak; sesi batal/libur ditolak.
- [ ] Sesi pengganti yang disahkan dapat dipresensi.
- [ ] Waktu dari server, bukan klien.

## 10. Pertanyaan terbuka

- Uji lapangan: domain HTTPS untuk staging (Geolocation butuh HTTPS)?

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
