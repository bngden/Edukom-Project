# Task Tentor — Rencana dan Indeks PRD (SIM-Edukom)

- **Acuan:** `docs/srs/SRS_Edukom_Revisi.md` § 3.4 (TN-01–TN-19, revisi dosen 2026-12-07).
- **PRD per fitur:** `docs/tasks/tentor/TN-xx-*.md` (19 berkas, indeks di bagian 8) · **Status harian:** `docs/PROGRESS.md`
- **Basis kode yang dianalisis:** branch `feat/TA7.4-akun-hak-akses` (`d23eaa8`, 2026-12-13): irisan Owner + Admin (AD-01–AD-40) sudah dibangun.
- Prioritas dokumen: `DECISIONS.md` → PRD → SRS revisi → SRS lama → desain Stitch.

Legenda: ✅ selesai · 🟡 fondasi data/domain sudah ada di sisi Admin, sisi Tentor belum · ⬜ belum · ⏸ ditunda.

## 1. Prinsip irisan Tentor (berlaku untuk semua PRD)

1. **Hanya data milik sendiri.** Setiap query melewati tentor yang sedang login (`User` → `Tutor` lewat `tutors.user_id`). Data tentor lain dijawab **404**, bukan 403, agar keberadaannya tidak terungkap. Peran selain Tentor dijawab 403 (`role:tentor`).
2. **Tentor Pengganti = Tentor.** Hak atas Pertemuan mengikuti **Penugasan Sah** (`meeting_tutors.is_valid_assignment`). Setelah pengganti disahkan, tentor asal kehilangan akses isi (materi, presensi, laporan) atas Pertemuan itu.
3. **Tentor tidak memutuskan.** Persetujuan izin/pengganti, hasil verifikasi, dan besaran honorarium tetap di Admin/Owner. Tentor hanya mengajukan, mengisi, dan melihat.
4. **Pakai domain yang sudah ada.** Banyak aksi sudah disiapkan oleh task Admin (lihat bagian 2). Rute Tentor memanggil fungsi itu, tidak menulis ulang aturan.
5. **Mobile-first.** Tentor bekerja dari telepon genggam di sekolah (presensi, laporan, QR). Halaman Blade + JS ringan, satu kolom, tombol besar. Geolocation butuh **HTTPS**.
6. **Waktu dari server.** Waktu presensi, pengiriman laporan, dan batas waktu memakai jam server (Asia/Jakarta), bukan jam perangkat.

## 2. Fondasi yang sudah tersedia (dibangun irisan Owner/Admin)

| Fondasi | Lokasi | Dipakai TN |
|---|---|---|
| Aktivasi akun dari undangan, login, ganti kata sandi, notifikasi di sistem | `ActivationController`, `PasswordController`, `NotificationController`, `Notifier` | TN-19 |
| Batas akses tentor nonaktif | `TutorAccounts::allowsLogin`, parameter `inactive_tutor_access_days` | TN-19.4 |
| Jadwal Terbit, Penugasan Sah, notifikasi terbit/ubah/batal | `Schedules`, `MeetingChanges`, `meeting_tutors` | TN-02 |
| Parameter waktu (tenggat materi & laporan, rentang presensi, toleransi, ketelitian lokasi, batas izin, batas respons, batas koreksi/sanggahan) | `ParameterCatalog` | TN-03, 07, 09–12, 14–16 |
| Kewajiban dokumen + unggah berversi | `DocumentObligations`, `DocumentReviews::submit` | TN-05, TN-08 |
| Kegiatan penilaian + siswa sasaran | `AssessmentActivities::targetStudents`, `missingRequired` | TN-06, TN-07 |
| Laporan Pertemuan berversi + verifikasi | `MeetingReportReviews::submit`, `meeting_reports` | TN-07 |
| Izin, Kasus Penggantian, permintaan pengganti, eskalasi | `leave_requests`, `replacement_cases`, `Replacements`, `SubstituteRequests`, `NoSubstitute` | TN-09–TN-13 |
| Presensi + percobaan + koreksi | `attendances`, `attendance_attempts`, `AttendanceCorrections::submit/provideInfo` | TN-14, TN-15 |
| Slip berversi, pembayaran, sanggahan | `PayrollSlips`, `PayrollPayments`, `PayrollObjections::submit` | TN-16, TN-17 |
| Perangkat, label QR, laporan kendala | `Devices`, `DeviceLabels`, `DeviceIssues::report` | TN-18 |
| Aturan berkas & akses lampiran | `app/Domain/Files` (AD-38) | TN-04, 05, 06, 10, 15, 18 |
| Jarak domisili ke sekolah | `TutorDistances` (AD-37) | TN-11 |

**Belum ada sama sekali:** rute/halaman `/tentor`, tabel ketersediaan (TN-01), materi rencana (TN-03), lampiran kurikulum (TN-04), draf laporan (TN-07), logika presensi masuk/pulang (TN-14), fungsi pengajuan izin (TN-09/10).

## 3. Pasangan TN ↔ sisi Admin/Owner

| TN | Mengisi data untuk | TN | Mengisi data untuk |
|---|---|---|---|
| TN-01 | AD-07, AD-17 | TN-11 | AD-16, AD-17 |
| TN-02 | (membaca AD-08, AD-09) | TN-12 | AD-17 |
| TN-03 | AD-14 | TN-13 | (membaca AD-19) |
| TN-04 | AD-03.6 | TN-14 | AD-20, AD-22 |
| TN-05 | AD-12 | TN-15 | AD-21, AD-22 |
| TN-06 | AD-13, AD-14 | TN-16 | AD-26, OW-08 |
| TN-07 | AD-14, AD-03.4, AD-15 | TN-17 | (membaca AD-25, AD-27) |
| TN-08 | (membaca AD-11) | TN-18 | AD-33, TK |
| TN-09, TN-10 | AD-16, AD-18 | TN-19 | AD-05, AD-36 |

Setelah tiap task Tentor selesai, perbarui status AC terkait di PRD Admin pasangannya (mis. ⏸ TN-07 di AD-03/AD-14/AD-15).

## 4. Fase dan task

Satu task = satu sesi agent = satu branch `feat/TTx.y-<slug>` = satu commit `feat(TT-x.y): …`.

| Fase | Task | Isi | TN | Ketergantungan | Status |
|---|---|---|---|---|---|
| 0 Fondasi | TT0.1 | Layout Tentor mobile-first (Stitch), rute `role:tentor` `/tentor`, `CurrentTutor` + pembatas data milik sendiri, beranda (Pertemuan hari ini, pekerjaan tertunda) | — | — | ✅ 2026-12-13 |
| | TT0.2 | Akun, profil (kontak), notifikasi + tautan tindakan, batas akses tentor nonaktif | TN-19 | TT0.1 | ✅ 2026-12-13 |
| 1 Jadwal | TT1.1 | Jadwal & penugasan, detail Pertemuan, unduh jadwal resmi | TN-02 | TT0.1 | ✅ 2026-12-13 |
| | TT1.2 | Ketersediaan + sambungan ke pemeriksaan jadwal & calon pengganti | TN-01 | TT0.1 | ✅ 2026-12-13 |
| 2 Pelaksanaan | TT2.1 | Presensi masuk/pulang dengan lokasi | TN-14 | TT1.1 | ✅ 2026-12-13 |
| | TT2.2 | Materi rencana + pengingat | TN-03 | TT1.1 | ✅ 2026-12-13 |
| | TT2.3 | Laporan Pertemuan (draf, isian wajib, Terlambat/Tanpa Presensi, offline, perbaikan) | TN-07 | TT2.1, TT2.2 | ✅ 2026-12-13 |
| | TT2.4 | Nilai & portofolio | TN-06 | TT2.3 | ✅ 2026-12-13 |
| | TT2.5 | Koreksi presensi & klarifikasi | TN-15 | TT2.1 | ✅ 2026-12-13 |
| 3 Izin & pengganti | TT3.1 | Pengajuan izin terencana & mendesak, tarik pengajuan | TN-09, TN-10 | TT1.1 | ✅ 2026-12-13 |
| | TT3.2 | Pemilihan calon pengganti | TN-11 | TT3.1, TT1.2 | ✅ 2026-12-13 |
| | TT3.3 | Tanggapan permintaan menjadi pengganti | TN-12 | TT3.2 | ✅ 2026-12-13 |
| | TT3.4 | Riwayat izin & penggantian | TN-13 | TT3.1 | ✅ 2026-12-13 |
| 4 Administrasi | TT4.1 | Dokumen administrasi | TN-05 | TT0.1 | ✅ 2026-12-13 |
| | TT4.2 | Lampiran kurikulum | TN-04 | TT1.1 | ✅ 2026-12-13 |
| | TT4.3 | Rekap administrasi pribadi | TN-08 | TT4.1, TT2.3 | ✅ 2026-12-13 |
| 5 Honor & perangkat | TT5.1 | Slip & status pembayaran | TN-17 | TT0.1 | ✅ 2026-12-13 |
| | TT5.2 | Sanggahan honorarium | TN-16 | TT5.1 | ✅ 2026-12-13 |
| | TT5.3 | Laporan kendala perangkat (QR / kode aset) | TN-18 | TT0.1 | ✅ 2026-12-13 |

Urutan ini mengutamakan alur harian tentor (jadwal → presensi → laporan) karena TN-07 dan TN-14 membuka banyak ⏸ di sisi Admin (AD-03, AD-09, AD-14, AD-15, AD-20).

## 5. Keputusan yang perlu disepakati sebelum TT0.1

| No | Pertanyaan | Usulan default |
|---|---|---|
| Q1 | Desain Stitch untuk Tentor sudah ada? | Bila belum: turunkan dari token desain Admin, layout satu kolom + navigasi bawah (Beranda, Jadwal, Presensi, Izin, Akun) |
| Q2 | Simpan offline laporan & kendala (TN-07.8, TN-18.4) | localStorage + antrean kirim saat `online`; PWA/service worker belakangan |
| Q3 | Pemindai QR (TN-18) | `BarcodeDetector` bila didukung, selain itu ketik kode aset; pustaka CDN hanya bila disetujui |
| Q4 | Rentang nilai (TN-06.3) | 0–100 bilangan bulat |
| Q5 | Tenggat materi rencana (K5) | H-1 23.59 WIB (nilai parameter saat ini) |
| Q6 | Format unduhan jadwal resmi & slip | Halaman cetak HTML (simpan PDF dari browser) + CSV, pola `ReportExports` |
| Q7 | Staging HTTPS untuk uji presensi | Wajib; tanpa HTTPS Geolocation ditolak browser |

## 6. Status per kebutuhan (2026-12-13)

| TN | Status | TN | Status | TN | Status |
|---|---|---|---|---|---|
| TN-01 | ⬜ | TN-02 | 🟡 | TN-03 | ⬜ |
| TN-04 | ⬜ | TN-05 | 🟡 | TN-06 | 🟡 |
| TN-07 | 🟡 | TN-08 | 🟡 | TN-09 | 🟡 |
| TN-10 | 🟡 | TN-11 | 🟡 | TN-12 | 🟡 |
| TN-13 | 🟡 | TN-14 | 🟡 | TN-15 | 🟡 |
| TN-16 | ✅ | TN-17 | ✅ | TN-18 | ✅ |
| TN-19 | 🟡 |  |  |  |  |

## 7. Cara kerja

```text
Baca CLAUDE.md, docs/tasks/tentor/README.md, dan PRD TN terkait. Kerjakan task TTx.y.
Buat rencana dulu, tunggu persetujuan saya, baru kerjakan.
```

Di akhir task: perbarui status AC di PRD TN **dan** PRD AD pasangannya, `docs/PROGRESS.md`, log `docs/graphify/log/`,
lalu `python -m graphify save-result …` dan `python -m graphify update .` (lihat `docs/graphify/GRAPHIFY.md`).

## 8. Indeks PRD (TN-01–TN-19)

Setiap PRD memuat: kebutuhan fungsional, user story, tabel AC + status, kondisi kode, pekerjaan, rancangan data, API & halaman, ketergantungan, test wajib, pertanyaan terbuka.

| Kode | PRD | Task | Status |
|---|---|---|---|
| TN-01 | [Pengisian Ketersediaan Waktu Mengajar](TN-01-ketersediaan.md) | TT1.2 | ✅ |
| TN-02 | [Melihat Jadwal Mengajar dan Penugasan](TN-02-jadwal-penugasan.md) | TT1.1 | 🟡 |
| TN-03 | [Pengisian Materi Rencana](TN-03-materi-rencana.md) | TT2.2 | ✅ |
| TN-04 | [Pengunggahan Lampiran Kurikulum Sekolah](TN-04-lampiran-kurikulum.md) | TT4.2 | ✅ |
| TN-05 | [Pengunggahan dan Perbaikan Dokumen Administrasi](TN-05-dokumen-administrasi.md) | TT4.1 | ✅ |
| TN-06 | [Pencatatan Nilai dan Portofolio Siswa](TN-06-nilai-portofolio.md) | TT2.4 | ✅ |
| TN-07 | [Pengisian dan Pengiriman Laporan Pertemuan](TN-07-laporan-pertemuan.md) | TT2.3 | ✅ |
| TN-08 | [Rekap Administrasi Pribadi](TN-08-rekap-administrasi.md) | TT4.3 | ✅ |
| TN-09 | [Pengajuan Izin Terencana](TN-09-izin-terencana.md) | TT3.1 | ✅ |
| TN-10 | [Pengajuan Izin Mendesak](TN-10-izin-mendesak.md) | TT3.1 | ✅ |
| TN-11 | [Pemilihan Calon Tentor Pengganti](TN-11-pilih-calon-pengganti.md) | TT3.2 | 🟡 (AC-11.3 belum diuji) |
| TN-12 | [Tanggapan atas Permintaan Menjadi Tentor Pengganti](TN-12-tanggapan-pengganti.md) | TT3.3 | ✅ |
| TN-13 | [Riwayat Izin dan Penggantian](TN-13-riwayat-izin.md) | TT3.4 | ✅ |
| TN-14 | [Presensi Masuk dan Pulang](TN-14-presensi.md) | TT2.1 | 🟡 |
| TN-15 | [Pengajuan Koreksi Presensi dan Klarifikasi Sesi](TN-15-koreksi-presensi.md) | TT2.5 | ✅ |
| TN-16 | [Pengajuan Sanggahan Honorarium](TN-16-sanggahan-honorarium.md) | TT5.2 | ✅ |
| TN-17 | [Slip dan Status Pembayaran Honorarium](TN-17-slip-pembayaran.md) | TT5.1 | ✅ |
| TN-18 | [Pelaporan Kendala Perangkat](TN-18-kendala-perangkat.md) | TT5.3 | ✅ |
| TN-19 | [Akun, Profil, dan Notifikasi Tentor](TN-19-akun-profil-notifikasi.md) | TT0.2 | ✅ |
