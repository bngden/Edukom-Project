# Task Admin — Rencana dan Indeks PRD (SIM-Edukom)

- **Acuan:** `docs/srs/SRS_Edukom_Revisi.md` (revisi dosen **2026-12-07**, AD-01–AD-40). Rincian angka yang tidak ada di
  revisi: `docs/srs/SRS_Edukom_Lama.md`. Kode sebelum revisi: `docs/srs/arsip/SRS_Edukom_Revisi_2026-11.md`.
- **PRD per fitur:** `docs/tasks/admin/AD-xx-*.md` (40 berkas, indeks di bagian 7) · **Status harian:** `docs/PROGRESS.md`
- **Rencana awal** (disetujui 2026-11-29, AD-01–AD-34) tetap berlaku untuk urutan, tetapi kode kebutuhannya kini mengikuti
  penomoran baru (lihat bagian 1). Prioritas dokumen: `DECISIONS.md` → file task → PRD → SRS revisi → SRS lama → Stitch.

Legenda: ✅ selesai & test lulus · 🟡 ada kode, belum sesuai revisi / belum lengkap · ⬜ belum · ⏸ ditunda (menunggu modul lain)
· ❌ modul peran lain belum dibangun (TN, KR, TK, OW fase 3).

## 1. Peta penomoran (arsip 2026-11 → revisi 2026-12-07)

Komentar di kode yang ditulis sebelum 2026-12-07 memakai kode **arsip**. Saat menyentuh berkas, perbarui kodenya.

| Arsip | Revisi 07-12 | Nama | Catatan perubahan |
|---|---|---|---|
| AD-01 | AD-01 | Sekolah Mitra dan Kerja Sama | User story dipecah AD-01.1–01.6; AC 9 → 13 |
| AD-02 | AD-02 | Formulir, Kelas, dan Peserta | AD-02.1–02.4; aturan NISN/NIS lebih tegas |
| AD-03 | AD-03 | Katalog Program dan Pemantauan Target | **Penetapan program dihapus**; program dipilih di kesepakatan |
| AD-04 | AD-04 | Pembagian Kelompok dan Perencanaan Sesi | Jam sekolah tidak lagi masukan; + jumlah tentor bertugas |
| AD-05 | AD-05 | Data dan Status Keaktifan Tentor | Surel wajib; akun + undangan aktivasi wajib |
| AD-06 | AD-06 | Kesepakatan Jadwal dan Kalender Sekolah | **Kesepakatan per kelompok Final**, blangko, Lengkap/Belum Lengkap |
| AD-07 | AD-07 + **AD-08** | Penyusunan Jadwal · Penerbitan Jadwal | Dipecah dua; 10 pemeriksaan; status Siap Terbit |
| AD-08 | AD-09 | Penjadwalan Ulang dan Pembatalan | + Pertemuan pengganti setelah presensi |
| AD-09 | AD-10 | Pemantauan Kesiapan Operasional | |
| AD-10–AD-13 | AD-11–AD-14 | Kewajiban dokumen, verifikasi dokumen, kegiatan penilaian, verifikasi laporan | nomor +1 |
| AD-14 | AD-15 | Daftar Tindak Lanjut | Tempat semua penanda **Perlu Ditinjau** (dulu KU-07) |
| AD-15–AD-34 | AD-16–AD-35 | Izin, presensi, honorarium, aset, laporan | nomor +1 |
| KU-09 | AD-36 | Akun Pengguna dan Hak Akses | |
| KU-01 | AD-37 | Penentuan Jarak Domisili Tentor ke Sekolah | |
| KU-04 | AD-38 | Pengelolaan Berkas dan Lampiran | |
| KU-05 | AD-39 (+ OW-14) | Riwayat Perubahan Data Operasional | |
| KU-03 | AD-40 | Akun, Profil, dan Notifikasi Admin | |
| KU-02 | AC-AD-01.13 | Pemeriksaan lokasi | |
| KU-07 | AD-15 | Penanda Perlu Ditinjau | |
| KU-10 | OW-15 | Masa simpan | sudah dibangun irisan Owner |

## 2. Fondasi yang sudah tersedia dari irisan Owner

| Fondasi | Dipakai Admin untuk |
|---|---|
| T0.1 Autentikasi, T0.2 `role:admin`, `access_denials` | semua task |
| T0.3 `Audit::record` | semua perubahan data penting (AD-39) |
| T0.4 `Notifier`, `Recipients` | pemberitahuan ke Owner/Tentor/Kurir (AD-08, AD-09) |
| T0.5 `PayrollPeriod`, `PeriodGuard`, `VersionTimeline` | AD-23, AD-24, data bertanggal berlaku |
| T1.1 `PolicyParameters` | durasi sesi, jeda antarsekolah, radius bawaan, batas akses tentor nonaktif |
| T1.2–T1.3 `HonorRates` | AD-24 |
| T1.4 `LeaveRejectionReason` | AD-16 |
| T1.5 Masa simpan (`retention_targets`) | berkas MoU, blangko, formulir |
| `TracksUsage` / `reference_usage` | larangan hapus data induk yang sudah dipakai |

## 3. Fase R — Revisi SRS 2026-12-07 (dikerjakan lebih dulu)

Urutan mengikuti ketergantungan data. `migrate:fresh` diizinkan (keputusan D7), jadi migration Admin boleh diubah langsung.
Bagian yang butuh modul peran lain **ditunda** dan dicatat di PRD (keputusan D8).

| Task | Isi | Kode | PRD | Status |
|---|---|---|---|---|
| TA-R0 | Struktur docs, PRD AD-01–AD-40, perbaikan tombol dialog FE | — | semua | ✅ 2026-12-07 |
| TA-R1 | Sekolah mitra & kerja sama sesuai revisi | AD-01 | [AD-01](AD-01-sekolah-mitra.md) | 🟡 kode selesai, `php artisan test` lulus 2026-12-07; menunggu uji manual |
| TA-R2 | Identitas siswa (NISN/NIS/kemungkinan ganda), tanggal mulai ikut wajib, unggah CSV | AD-02 | [AD-02](AD-02-formulir-kelas-peserta.md) | 🟡 kode selesai, `php artisan test` lulus 2026-12-07; menunggu uji manual |
| TA-R3 | Tentor: surel wajib, akun + undangan aktivasi, batas akses tentor nonaktif | AD-05 | [AD-05](AD-05-tentor.md) | 🟡 kode selesai, `php artisan test` (fitur terkait) lulus 2026-12-07; menunggu uji manual |
| TA-R4 | Kesepakatan per kelompok Final + program dari katalog, hapus penetapan program, jam sekolah Sen–Sab | AD-06, AD-03.2 | [AD-06](AD-06-kesepakatan-kalender.md), [AD-03](AD-03-program.md) | 🟡 kode + test selesai, menunggu uji manual |
| TA-R5 | Penyusunan jadwal per kesepakatan, 10 pemeriksaan, Selesaikan Penyusunan, halaman `/admin/jadwal` | AD-07 | [AD-07](AD-07-penyusunan-jadwal.md) | 🟡 kode + test selesai 2026-12-08, menunggu uji manual |
| TA-R6 | Penerbitan jadwal: pratinjau, konfirmasi laptop, Kembalikan ke Draf, terbit atomik, Penugasan Sah, notifikasi | AD-08 | [AD-08](AD-08-penerbitan-jadwal.md) | 🟡 |
| TA-R7 | Penanda Perlu Ditinjau + Daftar Tindak Lanjut dasar | AD-15 (dipakai AD-01.11, 02.9, 04.7, 06.10, 07.7) | AD-01/02/04/06/07 | 🟡 |
| TA-R8 | Pemantauan target per kelompok × program × semester | AD-03.3–03.5 | [AD-03](AD-03-program.md) | 🟡 kode + test selesai 2026-12-08; Terlaksana ⏸ TN-07, kurikulum ⏸ TN-04 |
| TA-R9 | Penjadwalan ulang dan pembatalan Pertemuan | AD-09 | [AD-09](AD-09-jadwal-ulang-pembatalan.md) | 🟡 kode + test selesai 2026-12-08; presensi/laporan ⏸ TN-14/TN-07, pengganti ⏸, Kurir ⏸ AD-31 |

AD-04 hanya butuh penyesuaian kecil (lihat [PRD AD-04](AD-04-kelompok-sesi.md)); dikerjakan di TA-R4 (masukan) dan TA-R7 (penanda).

## 4. Fase lanjutan (setelah Fase R) — kode baru

| Fase | Task | Isi | Kode | Ketergantungan |
|---|---|---|---|---|
| Penjadwalan | TA2.5 | Kesiapan operasional + kendala nonperangkat | AD-10 | TA-R6, TA3.2 |
| Rujukan & Aset | TA3.1 | Daftar rujukan perangkat | AD-34 | pola T1.4 |
| | TA3.2 | Inventaris perangkat + label QR | AD-30 | TA3.1 (paket QR: tanya dulu) |
| | TA3.3 | Pengajuan pengadaan | AD-29 | TA3.1; ❌ OW-09 |
| | TA3.4 | Distribusi + serah terima | AD-31, AD-32 | TA-R6, TA3.2; ❌ KR |
| | TA3.5 | Verifikasi laporan kendala perangkat | AD-33 | TA3.2; ❌ TN/KR |
| Administrasi | TA4.1 | Kewajiban dokumen + kelengkapan | AD-11 | TA-R6 |
| | TA4.2 | Kegiatan penilaian | AD-13 | TA-R5 |
| | TA4.3 | Verifikasi dokumen tentor | AD-12 | TA4.1; ❌ TN-05 |
| | TA4.4 | Verifikasi laporan Pertemuan | AD-14 | TA-R6; ❌ TN-07 |
| Izin & Pengganti | TA5.1–5.4 | Izin, pengganti, tentor nonaktif, tanpa pengganti, rekap | AD-16–AD-19 | TA-R6; ❌ TN-09–TN-12, OW-05 |
| Presensi & Honor | TA6.1–6.8 | Presensi, koreksi, validasi, rekap/periode, honorarium, slip, sanggahan, pembayaran | AD-20–AD-27 | TA-R6; ❌ TN-14–TN-17, OW-07/08 |
| Lintas modul | TA7.1 | Peninjauan komponen honor & parameter (baca saja) | AD-28 | ✅ T1.1–T1.3 — kapan saja |
| | TA7.2 | Daftar Tindak Lanjut lengkap | AD-15 | TA-R7 + tiap modul menambah sumber |
| | TA7.3 | Pencarian dan ekspor laporan | AD-35 | modul sumber; batas ekspor = K6 |
| | TA7.4 | Akun pengguna & hak akses, berkas, riwayat, akun/notifikasi Admin | AD-36, AD-38–AD-40 | sebagian sudah ada dari T0.x |

## 5. Status per kebutuhan (ringkas, 2026-12-07)

| Kode | Status | Catatan |
|---|---|---|
| AD-01 | 🟡 | TA-R1 selesai di kode (menunggu uji). AC-01.11 ✅ (TA-R7). Ditunda: AC-01.13 (TN-14/KR-02) |
| AD-02 | 🟡 | TA-R2 selesai di kode (menunggu uji): aturan identitas revisi + unggah CSV. AC-02.9 ✅ (TA-R7) |
| AD-03 | 🟡 | Katalog ✅, penetapan program dihapus (TA-R4) ✅; pemantauan target + peringatan ✅ (TA-R8); isi katalog resmi menunggu data. Ditunda: Terlaksana (TN-07), tautan kurikulum (TN-04) |
| AD-04 | 🟡 | ✅ untuk inti; Perlu Ditinjau ✅ (TA-R7) |
| AD-05 | 🟡 | TA-R3 selesai di kode (akun + undangan + batas akses login). Ditunda: AC-05.6 (AD-16), AC-05.7 (AD-17), batas rute laporan (TN-07) |
| AD-06 | ✅ | Kesepakatan per kelompok Final, blangko, Lengkap/Belum Lengkap, jam sekolah Sen–Sab (TA-R4) |
| AD-07 | 🟡 | TA-R5: jadwal per kesepakatan, 10 pemeriksaan, Selesaikan Penyusunan, halaman (menunggu uji). Tindak Lanjut laptop ✅ (TA-R7). Ditunda: ketersediaan TN-01, laptop AD-30 |
| AD-08 | 🟡 | TA-R6 selesai; laporan kosong (TN-07), dashboard tentor, kebutuhan distribusi (AD-31) ⏸ |
| AD-09 | 🟡 | TA-R9 selesai di kode: jadwal ulang (10 pemeriksaan, riwayat), pembatalan (kategori, alasan, koordinasi), notifikasi tentor. Ditunda: presensi/laporan (TN-14/TN-07), Pertemuan pengganti, Kasus Penggantian (AD-17), Kurir (AD-31) |
| AD-10–AD-40 | ⬜ | Lihat bagian 4 |

## 6. Cara kerja

Satu task = satu sesi agent = satu commit `feat(TA-Rx): …`. Prompt:

```text
Baca CLAUDE.md, docs/tasks/admin/README.md, dan docs/tasks/admin/AD-xx-<slug>.md. Kerjakan task TA-Rx.
Buat rencana dulu, tunggu persetujuan saya, baru kerjakan.
```

Di akhir task: perbarui bagian "Status implementasi" di PRD, `docs/PROGRESS.md`, log `docs/graphify/log/`, lalu
`python -m graphify save-result …` dan `python -m graphify update .` (lihat `docs/graphify/GRAPHIFY.md`).

## 7. Indeks PRD (AD-01–AD-40)

Setiap PRD memuat: kebutuhan fungsional, user story, tabel AC beserta status, kondisi kode, pekerjaan, rancangan data/API/halaman, hal yang ditunda, test wajib, dan pertanyaan terbuka.

| Kode | PRD | Task | Status |
|---|---|---|---|
| AD-01 | [Pengelolaan Data Sekolah Mitra dan Kerja Sama](AD-01-sekolah-mitra.md) | TA-R1 | 🟡 |
| AD-02 | [Pengelolaan Formulir, Kelas, dan Peserta](AD-02-formulir-kelas-peserta.md) | TA-R2 | 🟡 |
| AD-03 | [Pengelolaan Katalog Program dan Pemantauan Target](AD-03-program.md) | TA-R4 (katalog di kesepakatan), TA-R8 (pemantauan target) | 🟡 |
| AD-04 | [Pembagian Kelompok dan Perencanaan Sesi](AD-04-kelompok-sesi.md) | TA-R4 (masukan), TA-R7 (penanda) | 🟡 |
| AD-05 | [Pengelolaan Data dan Status Keaktifan Tentor](AD-05-tentor.md) | TA-R3 | 🟡 |
| AD-06 | [Pencatatan Kesepakatan Jadwal dan Kalender Sekolah](AD-06-kesepakatan-kalender.md) | TA-R4 | ✅ |
| AD-07 | [Penyusunan Jadwal](AD-07-penyusunan-jadwal.md) | TA-R5 | 🟡 |
| AD-08 | [Penerbitan Jadwal](AD-08-penerbitan-jadwal.md) | TA-R6 | 🟡 |
| AD-09 | [Penjadwalan Ulang dan Pembatalan Pertemuan](AD-09-jadwal-ulang-pembatalan.md) | TA-R9 | 🟡 |
| AD-10 | [Pemantauan Kesiapan Operasional](AD-10-kesiapan-operasional.md) | TA2.5 | 🟡 Kode selesai; unit perangkat menunggu TA3.2 |
| AD-11 | [Pengaturan Kewajiban Dokumen dan Status Kelengkapan Administrasi](AD-11-kewajiban-dokumen.md) | TA4.1 | 🟡 selesai 2026-12-13; AC-11.3 pengganti sementara ⏸ AD-22 |
| AD-12 | [Verifikasi Dokumen Administrasi Tentor](AD-12-verifikasi-dokumen.md) | TA4.3 | 🟡 selesai sisi Admin 2026-12-13; unggahan Tentor ⏸ TN-05 |
| AD-13 | [Pengelolaan Kegiatan Penilaian](AD-13-kegiatan-penilaian.md) | TA4.2 | 🟡 selesai sisi Admin 2026-12-13; AC-13.3 ⏸ TN-07 |
| AD-14 | [Verifikasi Laporan Pertemuan](AD-14-verifikasi-laporan.md) | TA4.4 | 🟡 selesai sisi Admin 2026-12-13; pengiriman laporan Tentor ⏸ TN-07 |
| AD-15 | [Daftar Tindak Lanjut](AD-15-tindak-lanjut.md) | TA-R7 (dasar), TA7.2 | 🟡 |
| AD-16 | [Peninjauan Izin dan Pengesahan Tentor Pengganti](AD-16-izin-pengganti.md) | TA5.1 | 🟡 selesai sisi Admin 2026-12-13; pengajuan izin dan respons kesediaan Tentor ⏸ TN-09–TN-12 |
| AD-17 | [Penanganan Penggantian karena Tentor Nonaktif](AD-17-penggantian-tentor-nonaktif.md) | TA5.2 | 🟡 selesai sisi Admin 2026-12-13; jawaban kesediaan oleh Tentor ⏸ TN-10 |
| AD-18 | [Penanganan Izin tanpa Pengganti](AD-18-izin-tanpa-pengganti.md) | TA5.3 | 🟡 selesai sisi Admin 2026-12-13; keputusan Owner ⏸ OW-05 |
| AD-19 | [Pemantauan Rekap Izin dan Penggantian](AD-19-rekap-izin.md) | TA5.4 | 🟡 selesai 2026-12-13; cetak dan ekspor asinkron ⏸ AD-35 |
| AD-20 | [Pemantauan Presensi Harian](AD-20-presensi-harian.md) | TA6.1 | 🟡 selesai sisi Admin 2026-12-13; pencatatan presensi oleh Tentor ⏸ TN-14 |
| AD-21 | [Peninjauan Koreksi Presensi](AD-21-koreksi-presensi.md) | TA6.2 | 🟡 selesai sisi Admin 2026-12-13; pengajuan koreksi oleh Tentor ⏸ TN-15 |
| AD-22 | [Validasi Presensi](AD-22-validasi-presensi.md) | TA6.3 | 🟡 selesai sisi Admin 2026-12-13; alasan terlambat oleh Tentor ⏸ TN-14 |
| AD-23 | [Rekap Presensi dan Penutupan Periode](AD-23-rekap-presensi-periode.md) | TA6.4 | ✅ selesai 2026-12-13; status Disetujui oleh Owner ⏸ OW-07/08 |
| AD-24 | [Perhitungan Honorarium](AD-24-perhitungan-honorarium.md) | TA6.5 | ✅ selesai 2026-12-13 |
| AD-25 | [Pengajuan Honorarium dan Pemantauan Slip](AD-25-pengajuan-honorarium-slip.md) | TA6.6 | 🟡 selesai sisi Admin 2026-12-13; keputusan Owner ⏸ OW-07, pembukaan slip ⏸ TN-17 |
| AD-26 | [Penanganan Sanggahan Honorarium](AD-26-sanggahan-honorarium.md) | TA6.7 | 🟡 selesai sisi Admin 2026-12-13; pengajuan Tentor ⏸ TN-16, keputusan Owner ⏸ OW-08 |
| AD-27 | [Pencatatan Pembayaran Honorarium](AD-27-pembayaran-honorarium.md) | TA6.8 | 🟡 selesai sisi Admin 2026-12-13; persetujuan Owner ⏸ OW-07 |
| AD-28 | [Peninjauan Komponen Honorarium dan Parameter Kebijakan](AD-28-peninjauan-komponen-parameter.md) | TA7.1 | ✅ selesai 2026-12-13 |
| AD-29 | [Pengajuan Pengadaan Aset](AD-29-pengadaan-aset.md) | TA3.3 | ✅ (OW-09 selesai di TO3a) |
| AD-30 | [Pengelolaan Inventaris Perangkat dan Label QR](AD-30-inventaris-qr.md) | TA3.2 | ✅ AC-30.4 selesai di TO3a |
| AD-31 | [Penugasan Distribusi Perangkat kepada Kurir](AD-31-distribusi-kurir.md) | TA3.4 | 🟡 sisi Admin selesai 2026-12-13; AC-31.7 ✅ (TA3.5); aksi Kurir ⏸ KR |
| AD-32 | [Pemantauan Serah Terima dan Konfirmasi Unit Hilang](AD-32-serah-terima-unit-hilang.md) | TA3.4 | 🟡 pemantauan + konfirmasi hilang selesai 2026-12-13; data pindai ⏸ KR |
| AD-33 | [Verifikasi Laporan Kendala Perangkat dan Tindak Lanjut](AD-33-laporan-kendala-perangkat.md) | TA3.5 | 🟡 selesai sisi Admin 2026-12-13; pembuatan oleh Tentor/Kurir dan ajuan Teknisi ⏸ |
| AD-34 | [Pengelolaan Daftar Rujukan Perangkat](AD-34-rujukan-perangkat.md) | TA3.1 | ✅ |
| AD-35 | [Pencarian dan Ekspor Laporan Administrasi](AD-35-laporan-ekspor.md) | TA7.3 | ✅ TA7.3 |
| AD-36 | [Pengelolaan Akun Pengguna dan Hak Akses](AD-36-akun-hak-akses.md) | TA7.4 | 🟡 Sisi Admin selesai TA7.4; AC-36.4 sebagian ⏸ |
| AD-37 | [Penentuan Jarak Domisili Tentor ke Sekolah](AD-37-jarak-domisili.md) | TA7.4 | 🟡 |
| AD-38 | [Pengelolaan Berkas dan Lampiran](AD-38-berkas-lampiran.md) | TA7.4 | 🟡 Aturan dasar siap; penerapan unggahan Tentor ⏸ |
| AD-39 | [Penelusuran Riwayat Perubahan Data Operasional](AD-39-riwayat-perubahan.md) | TA7.4 | 🟡 Riwayat di 5 detail + halaman riwayat |
| AD-40 | [Akun, Profil, dan Notifikasi Admin](AD-40-akun-profil-notifikasi.md) | TA7.4 | ✅ TA7.4 |
