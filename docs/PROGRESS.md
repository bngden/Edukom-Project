# Progress — Irisan Owner

Status: ⬜ Belum · 🟡 Berjalan · ✅ Selesai · ⛔ Terhambat

Diperbarui oleh agent di akhir setiap task. Manusia memeriksa dan mengubah status ke ✅ setelah review dan merge.

## Ringkasan

| Task | Judul | Status | Branch | Selesai | Catatan singkat |
|---|---|---|---|---|---|
| T0.1 | Autentikasi (Laravel sudah terpasang) | 🟡 | feat/t0-1-autentikasi | 2026-11-25 | Menunggu review; 24 test lulus |
| T0.2 | Hak akses berbasis peran | 🟡 | feat/t0-2-hak-akses | 2026-11-25 | Menunggu review; 21 test baru lulus |
| T0.3 | Riwayat perubahan (audit trail) | 🟡 | feat/t0-3-audit-trail | 2026-11-25 | Menunggu review; 16 test baru lulus |
| T0.4 | Notifikasi di dalam sistem | 🟡 | feat/t0-4-notifikasi | 2026-11-25 | Menunggu review; 13 test baru lulus |
| T0.5 | Periode penggajian (minimal) dan pola data berversi | 🟡 | feat/t0-5-periode-versi | 2026-11-25 | Menunggu review; 10 test baru lulus |
| T1.1 | Parameter kebijakan berversi (OW-02, AD-27) | ⬜ | | | |
| T1.2 | Komponen honorarium dan tarif berversi (OW-01, AD-27) | ⬜ | | | |
| T1.3 | Tingkatan jarak uang transportasi (OW-01.4) | 🟡 | feat/t1-1-parameter-kebijakan | 2026-11-26 | API saja (UI ditunda); 28 test baru lulus; belum di-commit |
| T1.4 | Daftar alasan penolakan izin (OW-03) | 🟡 | feat/t1-1-parameter-kebijakan | 2026-11-26 | API saja (UI ditunda); test ditulis, **belum dijalankan**; belum di-commit |
| T1.5 | Masa simpan data dan pembersihan otomatis (OW-15) | 🟡 | feat/t1-1-parameter-kebijakan | 2026-11-26 | API saja (UI ditunda); test ditulis, **belum dijalankan**; belum di-commit |
| T1.6 | Beranda dan konsolidasi Fase 1 (dulu T1.5 lama) | 🟡 | feat/t1-1-parameter-kebijakan | 2026-11-26 | API saja (Beranda Blade & E2E ditunda); test ditulis, **belum dijalankan**; belum di-commit |
| T2.0 | (Manual) Perbaiki dan lengkapi desain di Stitch | ⬜ | | | |
| T2.1 | Setup frontend, koneksi Stitch MCP, dan design tokens | ⬜ | | | |
| T2.2 | Login, layout Owner, menu, Beranda, notifikasi | ⬜ | | | |
| T2.3 | Halaman Parameter Kebijakan | ⬜ | | | |
| T2.4 | Halaman Komponen Honor dan Tingkatan Jarak | ⬜ | | | |
| T2.5 | Halaman Alasan Penolakan Izin | ⬜ | | | |
| T2.6 | Halaman Riwayat Perubahan dan uji E2E irisan Owner | ⬜ | | | |
| TA0.1 | Beranda Admin berisi data nyata (rencana `docs/TASK_ADMIN.md`) | 🟡 | feat/ui-admin | 2026-11-30 | `AdminOverview` + API + halaman; test **lulus** (11/11); belum di-commit |
| TA2.1 | Kesepakatan & Kalender (AD-06 / ADM-07) | 🟡 | feat/ui-admin | 2026-11-30 | API + halaman 4 tab; migration terpasang; test **lulus** (29/29); belum di-commit |
| TA2.2 | Kelompok dan Rencana Sesi (AD-04 / ADM-04) | 🟡 | feat/ui-admin | 2026-12-01 | API + halaman; migration terpasang; test **lulus** (24/24); belum di-commit |
| TA2.3a | Jadwal: draf, Pertemuan, dan pemeriksaan publikasi (AD-07 / ADM-08) | 🟡 | feat/ui-admin | 2026-12-01 | API; migration terpasang; test **lulus** (26/26); halaman + penerbitan → TA2.3b |
| TA-R0 | Revisi SRS 07-12: docs, 40 PRD Admin, perbaikan tombol dialog | 🟡 | feat/admin-revisi-srs-0712 | 2026-12-07 | Menunggu review |
| TA-R1 | Revisi AD-01 Sekolah Mitra & Kerja Sama (SRS 07-12) | 🟡 | feat/ui-admin | 2026-12-07 | Kode selesai; pint + `php artisan test` (fitur terkait) lulus; **menunggu uji manual user**; belum di-commit |
| TA-R2 | Revisi AD-02 Formulir, Kelas, dan Peserta (SRS 07-12) | 🟡 | feat/ui-admin | 2026-12-07 | Kode selesai; pint + `php artisan test` (fitur terkait) lulus; **menunggu uji manual user**; belum di-commit |
| TA-R3 | Revisi AD-05 Tentor: akun + undangan aktivasi (SRS 07-12) | 🟡 | feat/ui-admin | 2026-12-07 | Kode selesai; pint + test terkait lulus (Tutor, Login, PolicyParameter, OwnerOverview); **menunggu uji manual user**; belum di-commit |
| TA-R4 | Kesepakatan per kelompok Final + program dari katalog; hapus penetapan program; jam sekolah Sen–Sab (AD-06, AD-03.2) | 🟡 | feat/ui-admin | 2026-12-07 | Kode selesai; pint lulus; `php artisan test` 702/703 lulus (1 gagal sudah ada sebelumnya, lihat log); **menunggu uji manual user**; belum di-commit |
| TA-R5 | Penyusunan jadwal per kesepakatan, 10 pemeriksaan, Selesaikan Penyusunan, halaman `/admin/jadwal` (AD-07) | 🟡 | feat/ui-admin | 2026-12-08 | Kode selesai; pint lulus; `php artisan test` 709/709 lulus; **menunggu uji manual user**; belum di-commit |
| ADM-DEMO | Seeder data contoh Admin (`AdminDemoSeeder`) | 🟡 | feat/ui-admin | 2026-12-01 | Seeder **dijalankan** ke `db_edukom` (berhasil); 2 test belum dijalankan |
| UI-AD | (Di luar rencana Owner) Halaman Blade Admin — layout, Beranda, kerangka 29 menu | 🟡 | feat/ui-admin | 2026-11-29 | Layout + kerangka menu; AdminPagesTest **lulus**; Beranda masih statis; belum di-commit |
| AD-01 | Sekolah Mitra dan Kerja Sama (modul Administrasi Pembelajaran) | 🟡 | feat/ui-admin | 2026-11-29 | API + UI; test **lulus**; tabel terpasang di `db_edukom` lewat `migrate:fresh` test; belum di-commit |
| AD-02 | Formulir, Kelas, dan Peserta | 🟡 | feat/ui-admin | 2026-11-29 | Formulir+kelas+siswa+pencocokan+perubahan keikutsertaan; impor ditunda (XLSX butuh paket baru); test **lulus** |
| AD-03 | Program Pembelajaran | 🟡 | feat/ui-admin | 2026-11-29 | Katalog + penetapan + cakupan berversi; test **lulus** |
| AD-05 | Data dan Status Keaktifan Tentor | 🟡 | feat/ui-admin | 2026-11-29 | Profil + status bertanggal + jarak manual; akun tentor ditunda; test **lulus** |

## Log per task

<!-- Salin templat di bawah untuk setiap task yang selesai. Terbaru di atas. -->

### REV-3 — Awalan kode aset (Laptop LAP, Charger CHG, Mouse MSE, Keyboard KBD) (2026-12-26)

- **Permintaan user:** halaman `/admin/pengaturan` tampilkan dan isi awalan untuk jenis perangkat saja (bukan kategori kendala); tambah test ke 5 file: awalan keempat jenis bawaan, jenis tanpa awalan pakai EDK, unggah CSV, seeder idempoten, validasi format/uniqueness/EDK, ubah tanpa code_prefix tetap awalan, Kurir pindai LAP/KBD.
- **Hasil:** 
  - `PengaturanController.php` + `pengaturan.blade.php`: tampilkan awalan di daftar, form input awalan di tambah/ubah untuk jenis saja
  - `CodePrefixRules.php`: validasi 2–5 kapital, unik per jenis, EDK ditolak
  - `DeviceTypeSeeder.php`: LAP, CHG, MSE, KBD ditambahkan ke bawaan
  - 7 test baru: DeviceInventoryTest +3 (awalan keempat jenis, tanpa awalan EDK, CSV), DeviceReferenceTest +6 (API validasi format/duplika/EDK, halaman tampilkan/form, ubah tanpa prefix, kategori kendala tidak terima), KurirDeviceProfileTest +1 (pindai LAP/KBD), KurirHandoverTest +1 (pindai dan serahkan LAP/KBD)
  - Pint: 0 masalah (15 file diperiksa)
  - Test: 64/64 lulus (DeviceReferenceTest 17→17, DeviceInventoryTest 17→20, DeviceAssetCodeMigrationTest 27→27, KurirDeviceProfileTest 7→8, KurirHandoverTest 12→13)
- **Ditunda:** tidak ada.

### TT-DOCS — Rencana dan PRD irisan Tentor (2026-12-13)
- **Permintaan user:** analisis SRS untuk menyusun docs task Tentor dengan struktur seperti Admin.
- **Hasil:** `docs/tasks/tentor/README.md` (prinsip data milik sendiri, fondasi yang sudah dibangun Admin, pasangan TN↔AD, task TT0.1–TT5.3, pertanyaan Q1–Q7, indeks) + 19 PRD `TN-xx-*.md` (narasi, user story, AC dari SRS + status per AC, kondisi kode, pekerjaan, rancangan data/API/halaman, test, pertanyaan). Jumlah AC tiap PRD dicocokkan dengan SRS.
- **Celah sisi Admin yang ditemukan:** `DocumentReviews::submit` tidak menandai versi lama (AC-TN-05.5); `DeviceIssues::report` selalu menandai Rusak (AC-TN-18.3); `assessment_entries` belum punya `tutor_id` (AC-TN-06.4).
- **Test:** tidak ada perubahan kode.
- **Berikutnya:** jawab Q1–Q7 di README Tentor, lalu TT0.1.

### TA7.4 — TA7.4 profil dan notifikasi Admin (AD-40)
- Tanggal: 2026-12-13. Profil (`/admin/akun/profil`, `PUT /api/v1/auth/profile`), halaman Notifikasi dengan status baca dan tandai semua. Suite 1058 lulus.

### TA7.4 — TA7.4 riwayat perubahan (AD-39)
- Tanggal: 2026-12-13. Partial riwayat di detail; halaman `/admin/pengaturan/riwayat`; `AuditLogQuery::operationalOnly` untuk Admin. Suite 1058 lulus.

### TA7.4 — TA7.4 berkas dan lampiran (AD-38)
- Tanggal: 2026-12-13. `FileRules` (jenis, ukuran, alasan penolakan, akses berkas kesehatan); tes akses unduhan tanpa login. Suite 1058 lulus.

### TA7.4 — TA7.4 akun pengguna (AD-36)
- Tanggal: 2026-12-13. Halaman `/admin/pengaturan/akun` + API `/api/v1/users`: buat Kurir/Teknisi + undangan, nonaktifkan, aktifkan, atur ulang kata sandi. Pembatasan data per peran menunggu modul Tentor/Kurir/Teknisi. Suite 1058 lulus.

### TA7.3 — Pencarian dan ekspor laporan rinci (AD-35)
- Tanggal: 2026-12-13. Empat laporan, ekspor CSV/cetak, batas K6, berkas asinkron + notifikasi, audit. Suite 1044 lulus.

### TA7.2 — Daftar Tindak Lanjut lengkap (AD-15) (2026-12-13)

- **Selesai:** jenis butir siswa belum ditempatkan, target, pengingat tanggal, Kasus Penggantian; sinkronisasi terjadwal. 10 test baru; suite 1039 lulus. Materi rencana ⏸.

### TA7.1 — Peninjauan komponen honor dan parameter (AD-28) (2026-12-13)

- **Selesai:** halaman baca-saja daftar dan riwayat; Admin tidak dapat mengubah. 8 test baru; suite 1029 lulus.

### TA6.8 — Pembayaran honorarium (AD-27) (2026-12-13)

- **Selesai:** pencatatan, cicilan, transfer massal, rencana/tertunda, pembatalan beralasan, ekspor CSV. 13 test baru; suite 1021 lulus.
- **Ditunda:** persetujuan Owner (OW-07).

### TA6.7 — Sanggahan honorarium (AD-26) (2026-12-13)

- **Selesai:** antrean, tanggapan, usulan penyesuaian, pencatatan pada periode berjalan. 11 test baru; suite 1014 lulus.
- **Ditunda:** pengajuan Tentor (TN-16), keputusan Owner (OW-08).

### TA6.6 — Pengajuan honorarium dan slip (AD-25) (2026-12-13)

- **Selesai:** ajukan, tarik, penolakan kembali ke Admin, penerbitan slip, revisi berversi. 11 test baru; suite 1009 lulus.
- **Ditunda:** keputusan Owner (OW-07), pembukaan slip (TN-17).

### TA6.5 — Perhitungan honorarium (AD-24) (2026-12-13)

- **Selesai:** perhitungan per komponen, penanda jarak, penyesuaian, peringatan, rincian. 14 test baru; suite 998 lulus.
- **Berikutnya:** pengajuan dan slip (AD-25).

### TA6.4 — Rekap presensi dan penutupan periode (AD-23) (2026-12-13)

- **Selesai:** rekap, ekspor, penutupan dengan penghalang, kunci data, buka kembali. 16 test baru; suite 990 lulus.
- **Ditunda:** persetujuan honorarium Owner (OW-07/08).

### TA6.3 — Validasi presensi (AD-22) (2026-12-13)

- **Selesai:** pengesahan otomatis, Perlu Klarifikasi, Tidak Hadir otomatis, keputusan manual dan massal. 15 test baru; suite 980 lulus.
- **Ditunda:** alasan terlambat dari Tentor (TN-14).

### TA6.2 — Koreksi presensi (AD-21) (2026-12-13)

- **Selesai:** antrean, tinjauan, keputusan (terima/tolak/minta info), jam pulang koreksi tanpa mengubah data asli. 14 test baru; suite 965 lulus.
- **Ditunda:** pengajuan dan unggah bukti oleh Tentor (TN-15).

### TA6.1 — Presensi harian (AD-20) (2026-12-13)

- **Selesai:** daftar presensi berpenyaring, penanda, catatan percobaan. 11 test baru; suite 957 lulus.
- **Ditunda:** pencatatan presensi dan percobaan oleh Tentor (TN-14).

### TA5.4 — Rekap izin dan penggantian (AD-19) (2026-12-13)

- **Selesai:** rekap per tentor, penanda ambang, ekspor CSV beraudit dan berbatas. 11 test baru; suite 946 lulus.
- **Ditunda:** dokumen siap cetak dan ekspor asinkron (AD-35, TA7.3).

### TA5.3 — Izin tanpa pengganti (AD-18) (2026-12-13)

- **Selesai:** penanda Perlu Tindak Lanjut, eskalasi otomatis/dini, pencatatan keputusan pada jadwal. 17 test baru; suite 941 lulus.
- **Ditunda:** antarmuka keputusan Owner (OW-05).

### TA5.2 — Penggantian karena tentor nonaktif (AD-17) (2026-12-13)

- **Selesai:** pembentukan kasus otomatis, calon bebas bentrok, permintaan kesediaan massal, kedaluwarsa, pembatalan; AC-05.7 ✅. 13 test baru; suite 930 lulus.
- **Ditunda:** jawaban calon lewat antarmuka Tentor (TN-10); ketersediaan tentor pada peringkat.

### TA5.1 — Peninjauan izin dan pengesahan pengganti (AD-16) (2026-12-13)

- **Selesai:** antrean, peringkat calon, pemeriksaan kelayakan, pengesahan massal Sementara/Tetap, tolak izin/calon, penetapan langsung, pembatalan, koreksi, pengingat. 14 test baru; suite 917 lulus.
- **Ditunda:** pengajuan izin dan respons kesediaan oleh Tentor (TN-09–TN-12); pengaturan parameter oleh Owner (OW-05).

### TA4.4 — Verifikasi laporan Pertemuan (AD-14) (2026-12-13)

- **Selesai:** antrean, detail beku + perbedaan, keputusan per kriteria, kunci laporan terverifikasi, Tidak Terlaksana, jejak keputusan. 15 test baru; suite 903 lulus.
- **Ditunda:** pengisian/pengiriman laporan oleh Tentor (TN-07); pembukaan kembali oleh Owner (OW-06).

### TA4.3 — Verifikasi dokumen (AD-12) (2026-12-13)

- **Selesai:** antrean, keputusan per kriteria, versi terbaru, kunci konkurensi, jejak keputusan, pengingat tanggal tidak efektif. 12 test baru; suite 894 lulus.
- **Ditunda:** unggahan oleh Tentor (TN-05); `DocumentReviews::submit` siap dipanggil.

### TA4.2 — Kegiatan penilaian (AD-13) (2026-12-13)

- **Selesai:** buat/ubah/nonaktifkan kegiatan per sekolah+program, pilih Pertemuan atau rentang tanggal, siswa sasaran, pemeriksaan kegiatan wajib (`missingRequired`), penanda Perlu Ditinjau. 17 test baru; suite 883 lulus.
- **Ditunda:** pengisian nilai/portofolio dan blokir pengiriman laporan oleh Tentor (TN-07).

### TA4.1 — Kewajiban dokumen dan kelengkapan (AD-11) (2026-12-13)

- **Selesai:** pengaturan 6 jenis dokumen, kewajiban otomatis dari penerbitan jadwal, batal dengan alasan, kelengkapan administrasi + koreksi. 12 test baru; suite 872 lulus.
- **Ditunda:** tentor pengganti sementara (AD-22); unggahan oleh Tentor (TN-05) dan verifikasi (TA4.3).

### TA3.5 — Laporan kendala perangkat (AD-33) (2026-12-13)

- **Selesai:** daftar+filter+prioritas, tolak, konfirmasi kerusakan (tiket perbaikan), tutup bukan kerusakan, konfirmasi tidak dapat diperbaiki, detail dengan riwayat dan penugasan; AC-31.7 (penugasan dari laporan). 16 test baru; suite 860 lulus.
- **Ditunda:** pelaporan oleh Tentor/Kurir dan pengajuan Teknisi menunggu modul peran tersebut (domain siap).

### TA3.4 — Distribusi dan serah terima (AD-31, AD-32) (2026-12-13)

- **Selesai:** penugasan Kurir (pengantaran/penjemputan/cadangan), unit layak pilih + cegah tumpang tindih, ubah/ganti Kurir/batal, saring, pantau unit, konfirmasi hilang, notifikasi, perubahan jadwal Pertemuan memberi tahu Admin. `InventoryDeviceCounts` menggantikan `NullDeviceCounts` (AD-10 kini terhubung). 17 test baru; suite 850 lulus.
- **Ditunda:** AC-31.7 (dari laporan kendala, AD-33); pindai/foto/mulai/selesai oleh Kurir (KR); metode domain sudah siap.

### TA3.3 — Pengajuan pengadaan aset (AD-29) (2026-12-13)

- **Selesai:** kirim pengajuan bernomor + lampiran, peringatan stok minimum dan pengajuan serupa, ubah/batal/salin, saring, notifikasi ke Owner, halaman `/admin/pengadaan`. Parameter baru `min_device_stock`. 11 test baru; suite 839 lulus; pint bersih.
- **Ditunda:** keputusan Owner dan pemberitahuannya (OW-09); batas jumlah perangkat ≤ disetujui (AC-30.4) menyusul bila OW-09 ada.

### TA3.2 — Inventaris perangkat + label QR (AD-30) (2026-12-13)

- **Selesai:** daftarkan satu per satu atau CSV, nomor seri unik, lokasi kantor/sekolah, enam status, nonaktif tanpa hapus, cari/saring, label QR SVG (satu/banyak/cetak ulang), halaman `/admin/inventaris`. 10 test baru; suite 830 lulus; pint bersih. Paket QR bacon/bacon-qr-code atas persetujuan user.
- **Ditunda:** AC-30.4 (tautan pengadaan) menunggu TA3.3. `DeviceCounts` AD-10 tetap `NullDeviceCounts` karena alokasi per Pertemuan baru ada di TA3.4.

### TA3.1 — Daftar rujukan perangkat (AD-34) (2026-12-13)

- **Selesai:** jenis perangkat dan kategori kendala (tambah, ubah nama, nonaktifkan/aktifkan, geser urutan, hapus bila belum dipakai), API dan halaman `/admin/pengaturan`, riwayat perubahan. 13 test baru; suite 820 lulus; pint bersih.
- **Catatan:** modul pemakai (AD-29/30/33) mendaftarkan tabelnya di `edukom.reference_usage[DeviceReferenceItem::class]` dan memakai `DeviceReferences::options()`.

### TA2.5 — Kesiapan operasional + kendala nonperangkat (AD-10) (2026-12-13)

- **Selesai:** status kesiapan per Pertemuan Terbit, koreksi Admin berdampingan, kendala nonperangkat dengan riwayat, butir Tindak Lanjut `readiness` otomatis, halaman `/admin/kesiapan-operasional`. 26 test baru; suite 813 lulus; pint bersih.
- **Ditunda (D8):** jumlah unit dialokasikan/terdistribusi dari AD-30/31; sementara `NullDeviceCounts` → Tidak Diketahui. Sambungkan di TA3.2 dengan mengganti binding `DeviceCounts`.
- **Catatan:** `readiness_warning_window_days` belum bernilai; selama kosong tidak ada butir Tindak Lanjut kesiapan.

### TA-R9 — Penjadwalan ulang dan pembatalan Pertemuan (AD-09) (2026-12-08)

- **Data:** migration baru `2026_12_08_000002_create_meeting_changes`: tabel `meeting_reschedules` (tanggal dan jam lama dan baru, alasan, pelaku) dan kolom `meetings.cancel_category`, `cancel_reason`, `coordination_result`, `cancelled_at/by`, `replaces_meeting_id` (kerangka Pertemuan pengganti, belum dipakai). Enum `MeetingCancelCategory` (Dibatalkan Sekolah, Libur, Dibatalkan Edukom), model `MeetingReschedule`, morph alias `meeting`.
- **Domain:** `MeetingChanges::reschedule` mengunci Pertemuan Terbit yang belum dimulai, memindahkannya, menjalankan sepuluh pemeriksaan (`ScheduleChecks::forSchedule` untuk Pertemuan itu saja) di dalam transaksi; Tidak Lolos → 409 `RESCHEDULE_FAILED` (errors.checks) dan seluruh perubahan dibatalkan. Tanggal baru wajib di dalam masa kesepakatan dan tidak boleh bentrok dengan Pertemuan lain pada baris jadwal yang sama. Pertemuan tetap yang sama (id, tentor, Penugasan Sah), riwayat tersimpan, hitungan terhadap target tidak berubah. `MeetingChanges::cancel`: kategori, uraian alasan, dan hasil koordinasi wajib; status Dibatalkan; tidak dapat dibatalkan, dijadwalkan ulang, atau diterbitkan lagi (409 `MEETING_CANCELLED`); `MEETING_NOT_PUBLISHED`, `MEETING_PAST`. `FollowUps::resolveForMeeting` menyelesaikan otomatis butir Perlu Ditinjau pada Pertemuan yang dibatalkan; `followMeetingDate` membawa tanggal butir yang masih Terbuka. Audit `meeting.rescheduled`/`meeting.cancelled` di dalam transaksi. Notifikasi `meeting.rescheduled`/`meeting.cancelled` ke tentor yang ditugaskan (akun aktif, tanpa data siswa).
- **API (admin):** `POST /api/v1/schools/{school}/schedules/{schedule}/meetings/{meeting}/reschedule` dan `.../cancel` (kepemilikan diperiksa 404).
- **Halaman `/admin/jadwal`:** pada jadwal Terbit muncul bagian Pertemuan: tabel menurut tanggal dengan tombol Jadwalkan ulang dan Batalkan, dialog masing-masing (galat tampil di dalam dialog), "Semula ..." untuk yang dijadwalkan ulang, kategori dan koordinasi untuk yang Dibatalkan; Pertemuan yang sudah dimulai diberi keterangan, tanpa tombol. Draf dan Siap Terbit tidak berubah. Partial `admin/partials/published-meetings.blade.php`.
- **Verifikasi visual nyata:** Chrome headless pada DB lokal sementara `db_edukom_visual` (dihapus setelahnya; DB online tidak disentuh), 1440px dan 390px: jadwal Terbit dengan bagian Pertemuan, dialog jadwal ulang dengan galat "di luar masa pelaksanaan", jadwal ulang berhasil ("Semula ..."), pembatalan (dicoret, kategori, koordinasi). Perbaikan dari hasilnya: galat dipindah ke dalam dialog (sebelumnya tertutup lapisan dialog).
- **Test:** `tests/Feature/Admin/MeetingChangesTest.php` (33 kasus: jadwal ulang lolos dan Pertemuan lain tidak berubah, hitungan target, empat jenis penolakan pemeriksaan tanpa perubahan, bentrok, tanggal baris yang sama, isian salah, status dan sudah dimulai, pembatalan lengkap dan tiga kategori, isian wajib, Dibatalkan terkunci, 404 lintas sekolah, butir Perlu Ditinjau, notifikasi dan tanpa notifikasi saat gagal, halaman, matriks akses, 401). **`php artisan test` penuh: 790 lulus, 0 gagal**; pint lulus.
- **Asumsi (disetujui user 2026-12-08):** (1) tanggal baru di dalam masa kesepakatan; (2) Admin memilih tanggal dan jam mulai, jam selesai dari durasi sesi; (3) Pertemuan yang jam mulainya sudah lewat ditolak sampai TN-14 dan TN-07 ada; (4) butir Perlu Ditinjau pada Pertemuan yang dibatalkan selesai otomatis; (5) jadwal ulang tidak membuka butir Perlu Ditinjau karena sepuluh pemeriksaan sudah dijalankan; (6) kategori Libur hanya label, perlakuan honorarium di AD-23/24; rute memakai pola per sekolah dan jadwal, bukan `/meetings/{id}` seperti tertulis di PRD.
- **Ditunda:** cek presensi dan laporan (TN-14, TN-07), AC-09.4 dan 09.5 (Pertemuan pengganti setelah presensi; hanya kolom `replaces_meeting_id`), penutupan Kasus Penggantian (AD-17), notifikasi Kurir (AD-31).
- **Perlu dikonfirmasi:** (a) tanggal baru dibatasi satu kali per pekan per kelompok atau tidak (sekarang hanya bentrok jam dan baris yang sama yang ditolak); (b) pemberitahuan jadwal ulang memuat tanggal dan jam lama dan baru; (c) test flaky yang sudah ada: `CalendarTest` "sekolah yang punya kesepakatan dan kelas..." kadang gagal karena `SchoolClassFactory` mengacak nama kelas dan bisa menghasilkan `4A` yang sama (unique constraint); bukan dari TA-R9, perlu nama kelas tetap pada test itu.
- **DB online:** belum disentuh. Migration `2026_12_08_000002` perlu `migrate --force` ke `db_edukom` bila diizinkan.

### TA-R8 — Pemantauan target per kelompok × program × semester (AD-03) (2026-12-08)

- **Data:** tanpa migration.
- **Domain:** `App\Domain\Program\ProgramTargets`: `rows($agreement)` (pasangan kelompok × program unik + target `planned_meetings`) dan `forSchool($school, $tahun, $semester)` (kesepakatan versi terbaru tanpa `supersededBy`; satu query agregat Pertemuan Terbit per kelompok × program pada jadwalnya). Tiap baris: `target`, `published`, `completed` (selalu `null` = Belum tersedia, bukan 0), `shortfall`, `unmet` (Terbit < target). `ScheduleBoard::targets` (pratinjau TA-R6) kini memakai `ProgramTargets::rows` agar susunan baris dan target sama; pratinjau tetap menghitung Pertemuan non-Dibatalkan (sebelum terbit), tampilannya tidak berubah.
- **API (admin):** `GET /api/v1/schools/{school}/program-targets?academic_year=2026/2027&semester=odd|even` (422 bila parameter salah; peran lain 403; tanpa login 401).
- **Halaman `/admin/program`:** panel Pemantauan Target di bawah katalog: saringan sekolah, tahun ajaran, semester; lencana status jadwal (belum disusun/Draf/Siap Terbit/Terbit) dan hitungan Target Belum Terpenuhi; tabel kelompok, program, Target, Terbit, Terlaksana ("Belum tersedia"), peringatan dengan kekurangan; tautan Buka halaman Jadwal. Memakai token dan komponen yang sudah ada.
- **Verifikasi visual nyata:** Chrome headless (DevTools Protocol, tanpa paket baru) pada DB lokal sementara `db_edukom_visual` (dihapus setelahnya; DB online tidak disentuh), 1440px dan 390px: jadwal Draf (kuning), Siap Terbit (kuning), Terbit (merah, Terbit 3 dan 4 dari target 16 dan 8), semua target terpenuhi (hijau), periode tanpa kesepakatan. Diperbaiki dari hasilnya: jarak antara katalog dan panel (`mt-12` belum ada di build), di HP kolom Target dan Terbit terpotong sehingga kolom Program dan Peringatan disembunyikan dan dipindah ke bawah nama kelompok, lencana HP diperpendek jadi "Kurang N"; lencana satu baris dipisah ke `resources/views/admin/partials/target-warning.blade.php`. Tidak ada overflow horizontal halaman.
- **Test:** `tests/Feature/Program/ProgramTargetsTest.php` (20 kasus: angka per kelompok × program, Dibatalkan tidak dihitung, peringatan muncul dan hilang, Draf/Siap Terbit tidak dihitung Terbit, kesepakatan tanpa jadwal, versi lama diabaikan, periode kosong, validasi, matriks akses API dan halaman, 401, halaman web). **`php artisan test` penuh: 757 lulus, 0 gagal**; pint lulus.
- **Asumsi (disetujui user 2026-12-08):** (1) Target Belum Terpenuhi hanya tampil di panel, belum menjadi butir Daftar Tindak Lanjut; (2) jadwal belum terbit/Draf → Terbit 0 dan kekurangan tetap tampil tetapi **kuning** ("Belum terbit · kurang N", user memilih opsi B); merah "Target Belum Terpenuhi" hanya bila jadwal sudah Terbit; (3) kesepakatan versi terbaru dihitung apa pun statusnya Lengkap/Belum Lengkap; (4) program nonaktif tetap tampil bila ada pada kesepakatan; (5) sekolah dipilih (bawaan sekolah aktif pertama), tahun ajaran dan semester bawaan periode berjalan seperti halaman Jadwal; (6) Pertemuan yang dijadwalkan ulang tetap dihitung satu selama TA-R9 mengubah Pertemuan yang sama atau membatalkan yang lama.
- **Ditunda:** Terlaksana (laporan Pertemuan, TN-07); tautan kurikulum AC-AD-03.6 (TN-04); butir Tindak Lanjut "Target Belum Terpenuhi" (AD-15; aturan SRS lama AC-ADM-03.8: Terlaksana + terjadwal belum dilaporkan < target) bila diminta.
- **Perlu dikonfirmasi:** cara TA-R9 (jadwal ulang) memperlakukan Pertemuan agar hitungan Terbit tetap satu per Pertemuan.
- **DB online:** tidak disentuh (tanpa migration).

### TA-R7 — Penanda Perlu Ditinjau + Daftar Tindak Lanjut dasar (AD-15) (2026-12-08)

- **Data:** migration baru `2026_12_08_000001_create_follow_ups_table` (`type`, `cause`, `status`, `open_key` unik selama Terbuka, sekolah/jadwal/Pertemuan/kelompok, `meeting_date`, `source_type/id/label`, `reason`, `raised_at`, penyelesaian). Parameter kebijakan baru `follow_up_urgent_days` (Operasional, bawaan 7 hari). Morph alias `follow_up`.
- **Domain:** `FollowUps::reviewMeetings` memeriksa ulang Pertemuan Terbit yang belum lewat dengan pemeriksaan jadwal yang sama (`ScheduleChecks::forSchedule` kini menerima status dan id): Tidak Lolos → Perlu Ditinjau (tanpa ganda), lolos lagi → selesai otomatis. Dipanggil dari `SchoolCooperations::update` (AC-01.11), `Tutors::changeStatus`, `GroupMemberships::change` (AC-04.7), `EnrollmentChanges` pindah kelas/keluar/aktif kembali (AC-02.9), `SchoolHours::replace`, `NationalHolidays` dan `NonEffectiveDates` tambah/ubah/hapus (AC-06.10). Keanggotaan dan keikutsertaan tidak punya pemeriksaan → hanya selesai lewat Admin. Laptop Belum Diperiksa: satu butir per jadwal saat Selesaikan Penyusunan, selesai otomatis saat jadwal kembali ke Draf (AC-07.7). Tandai selesai: catatan wajib, 409 `FOLLOW_UP_RESOLVED`, audit `follow_up.resolved`. Daftar tidak pernah mengubah jadwal.
- **API (admin):** `GET /api/v1/follow-ups` (status, type, school_id, date_from, date_to; mendesak dulu lalu tanggal Pertemuan), `POST /api/v1/follow-ups/{id}/resolve`.
- **Halaman `/admin/tindak-lanjut`** (menu aktif): tab Terbuka/Selesai/Semua, saringan, kelompok Mendesak lalu Berikutnya, setiap butir berisi tanggal dan jam Pertemuan, jenis, kelompok dan sekolah, alasan, penyebab dan waktu timbul, tautan Buka jadwal dan Buka data yang berubah, dialog Tandai selesai dengan catatan wajib; butir Selesai menampilkan pelaku atau "Selesai otomatis".
- **Verifikasi visual nyata:** Chrome headless pada DB lokal sementara (jadwal diterbitkan lewat UI, lalu libur, tanggal tidak efektif, tentor nonaktif, dan pindah kelompok dipicu), 1440px dan 390px: daftar 19 butir dengan Mendesak, dialog catatan kosong, tab Selesai, saringan tanpa hasil. Diperbaiki: saringan mobile dua kolom, tautan Hapus saringan sejajar.
- **Test:** `tests/Feature/Admin/FollowUpTest.php` (20 kasus: tiap sumber penanda, selesai otomatis, tanpa ganda, Draf/Siap Terbit/lewat tidak ditandai, laptop, urutan dan isi butir, saringan, tandai selesai, tanpa parameter mendesak, halaman, matriks akses, 401). Fungsi bantu jadwal dipindah ke `tests/Support/ScheduleHelpers.php` (dimuat `tests/Pest.php`). `PolicyParameterTest` 37 → 38 parameter. **`php artisan test` penuh: 737 lulus, 0 gagal** (AdminPagesTest berkurang 6 kasus karena Tindak Lanjut bukan kerangka lagi); pint lulus.
- **Asumsi (disetujui user):** (1) mendesak = Perlu Ditinjau dengan Pertemuan dalam `follow_up_urgent_days` hari; (2) "laporan belum dikirim" = Pertemuan Terbit yang belum lewat sampai TN-07; (3) data tentor = perubahan status saja.
- **Ditunda:** sumber ketersediaan tentor (TN-01) dan kegiatan penilaian (AD-12); jenis butir lain AD-15 didaftarkan modulnya (TA-R8, AD-10, AD-16, dst.). Pertemuan yang dijadwalkan ulang/dibatalkan (TA-R9) nantinya ikut menyelesaikan butirnya.
- **Perlu dikonfirmasi:** satu perubahan keanggotaan menandai setiap Pertemuan kelompok sesudahnya (pada data demo 12 butir); bila terlalu ramai, butir dapat digabung per kelompok × perubahan pada TA7.2.
- **DB online (izin user 2026-12-08):** `migrate --force` (tabel `follow_ups`) + `db:seed --class=PolicyParameterSeeder --force` ke `db_edukom` berhasil; tabel dan parameter `follow_up_urgent_days` sudah dicek ada.

### TA-R6 — Penerbitan jadwal (AD-08) (2026-12-08)

- **Data:** `schedules` + `laptop_check_confirmed_at/by`, `return_note`, `returned_at/by`, `published_at/by` (migration `2026_12_01_000004` diubah, D7).
- **Domain:** `ScheduleBoard::preview` (target `planned_meetings`, beban tentor per pekan, laptop per tanggal dengan Pertemuan bertumpuk dijumlahkan, rekap 10 hal); `Schedules::confirmLaptopCheck`, `returnToDraft` (catatan wajib), `publish` (transaksi + `lockForUpdate`, periksa ulang; gagal → semua Draf + 409 `PUBLISH_FAILED`; tanpa konfirmasi laptop → 409 `LAPTOP_CHECK_UNCONFIRMED`; sukses → Terbit, Penugasan Sah, satu notifikasi `schedule.published` per tentor, audit). Jadwal bukan Siap Terbit → 409 `SCHEDULE_NOT_READY`.
- **API (admin):** `GET …/schedules/{id}/preview`, `POST …/confirm-laptop-check`, `…/return-to-draft`, `…/publish` (`confirm_laptop_check` opsional).
- **Halaman `/admin/jadwal`:** panel Pratinjau penerbitan (identitas → temuan laptop + centang konfirmasi → target → beban tentor → laptop → 10 pemeriksaan → Kembalikan ke Draf / Terbitkan), dialog Kembalikan ke Draf dengan catatan wajib, pesan gagal terbit di atas tabel Pertemuan Tidak Lolos, ringkasan Terbit (waktu, pelaku, jumlah Pertemuan, tentor dengan Penugasan Sah). Perbaikan TA-R5: kartu kalender tanpa garis status berwarna (status dalam teks "x dari y Pertemuan lolos"), semua tombol kirim memakai `data-pending-label`, tabel Tidak Lolos bertumpuk di mobile. `app.js`: pending label memakai `event.submitter` (tombol di luar form). `Format::dateTime`.
- **Verifikasi visual nyata:** Chrome headless (DevTools Protocol, tanpa paket baru) pada DB lokal sementara, 1440px dan 390px: Draf dengan Tidak Lolos, Siap Terbit + pratinjau, tombol Menerbitkan…, galat konfirmasi laptop, dialog catatan kosong, Kembalikan ke Draf, gagal terbit (tentor nonaktif), Terbit. Diperbaiki dari hasilnya: overflow grid pratinjau di mobile, nama kelompok terpotong, pesan gagal terbit tidak terlihat dekat daftar, catatan pengembalian lama tetap tampil.
- **Test:** 10 test baru di `ScheduleTest` (pratinjau, perangkat sekolah, konfirmasi laptop, terbit sukses + notifikasi, gagal terbit, kembalikan, status salah, dua alur halaman, matriks akses). **`php artisan test` penuh: 723 lulus, 0 gagal**; pint lulus.
- **Asumsi (disetujui user):** (1) target = `planned_meetings` per semester, kekurangan tidak menghalangi terbit; (2) kebutuhan laptop = `ceil(anggota ÷ siswa per laptop)` sampai PRD laptop/Kurir; (3) Kembalikan ke Draf hanya dari Siap Terbit.
- **Ditunda:** laporan kosong (TN-07), dashboard tentor (TN), kebutuhan distribusi + laptop Tersedia (AD-30/AD-31, Kurir G1–G6).
- **DB online (izin user 2026-12-08):** `migrate:fresh` + `db:seed` + `AdminDemoSeeder` ke `db_edukom` berhasil (kolom penerbitan ada; 1 jadwal Draf, 14 Pertemuan, kesepakatan s.d. 31 Des 2026).

### Perbaikan TA-R4/R5 — Kesepakatan per semester dan terkunci bila jadwal bukan Draf (2026-12-08)

- **Keputusan user (usulan D12, D13 untuk `DECISIONS.md`):** D12 kesepakatan berlaku per semester; D13 kesepakatan tidak dapat diubah bila jadwalnya Siap Terbit/Terbit, hanya selama Draf; hari kosong/acara ditangani Pertemuan pengganti per Pertemuan (AD-09, TA-R9), bukan mengubah seluruh jadwal.
- **Kode:** `Semester::bounds()` (Ganjil 1 Jul–31 Des, Genap 1 Jan–30 Jun). `ScheduleAgreements::save`: `ends_on` kosong = akhir semester atau akhir kerja sama bila lebih dulu; tanggal mulai/akhir di luar semester → 422. `ScheduleAgreements::revise`: jadwal bukan Draf → 409 `AGREEMENT_SCHEDULED`; jadwal Draf → `Schedules::moveToAgreement` (baris sama membawa tentor + dasar koordinasi dan Pertemuan dibentuk ulang, baris hilang dihapus, baris baru tanpa Pertemuan; audit `schedule.agreement_revised`). `ScheduleAgreement::schedule()`, `isScheduleLocked()`; halaman Kesepakatan menyembunyikan "Ubah (catat versi baru)" bila terkunci.
- **Test:** `CalendarTest` (tanggal akhir = akhir semester, di luar semester ditolak, akhir kerja sama lebih dulu), `ScheduleTest` (jadwal Draf pindah ke versi baru, terkunci setelah Siap Terbit + halaman). **`php artisan test` penuh: 713 lulus, 0 gagal**; pint lulus.
- **DB online:** `migrate:fresh` + `db:seed` + `AdminDemoSeeder` diulang (kesepakatan Ganjil demo kini berakhir 31 Des 2026).

### TA-R5 — Penyusunan jadwal per kesepakatan (AD-07) (2026-12-08)

- **Data (D7 → `migrate:fresh`):** migration `2026_12_01_000002_create_meeting_tables` dihapus, diganti `2026_12_01_000004_create_schedule_tables` (merujuk `schedule_agreement_rows`): `schedules` (satu per kesepakatan, status draft/ready/published, completed_at/by), `schedule_rows` (tentor 1–2 per baris kesepakatan, `skipped_dates`), `meetings` (`schedule_id`, `schedule_row_id`, unik per baris + tanggal), `meeting_tutors` tetap. Model `ScheduleDraft` dihapus; `Schedule`, `ScheduleRow` baru. `MeetingStatus` + `Ready` (Siap Terbit); enum `ScheduleStatus`; label pemeriksaan Ditolak → **Tidak Lolos**.
- **Domain `app/Domain/Scheduling/`:** `Schedules` (create dari kesepakatan Lengkap versi terbaru; assignRow membentuk Pertemuan mingguan starts_on–ends_on melewati libur/tidak efektif/sudah lewat, id Pertemuan tetap saat tunjuk ulang; clearRow; complete → Siap Terbit + kunci), `ScheduleChecks` (10 hal SRS; bentrok terhadap Pertemuan Draf/Siap Terbit/Terbit lain termasuk jadwal yang sama), `ScheduleBoard` (papan baris, kelompok tanpa Pertemuan, panel tentor Aktif + Pertemuan di sekolah lain). Audit `schedule.created/row_assigned/row_cleared/completed` pada subjek sekolah.
- **API (`role:admin`):** `GET/POST /schools/{s}/schedules`, `GET …/{id}`, `GET …/{id}/tutors`, `PUT/DELETE …/{id}/rows/{agreementRow}`, `POST …/{id}/complete` (menggantikan 5 rute `/schedule-drafts`). Kode galat: `AGREEMENT_INCOMPLETE`, `AGREEMENT_SUPERSEDED`, `SCHEDULE_EXISTS`, `SCHEDULE_NOT_DRAFT`, `SCHEDULE_ROWS_UNASSIGNED`, `SCHEDULE_HAS_FAILED_MEETINGS`, `SCHEDULE_EMPTY`.
- **Web:** `/admin/jadwal` (`JadwalController`): pilih kesepakatan → kalender mingguan Sen–Sab (garis kiri kartu = hasil pemeriksaan), dialog Tunjuk tentor (dasar koordinasi per tentor), panel kelompok tanpa Pertemuan + tentor Aktif, tabel Pertemuan Tidak Lolos, tanggal dilewati, tombol Selesaikan Penyusunan. Menu Jadwal bukan lagi kerangka.
- **Config:** `reference_usage` Program (+`meetings`), Tutor (+`schedule_rows`), School (`schedules` menggantikan `schedule_drafts`).
- **Seeder demo:** jadwal Draf Depok dari kesepakatan Lengkap, 4 baris bertentor; baris terakhir tanpa dasar koordinasi (contoh Tidak Lolos).
- **Test:** `ScheduleTest` (baru, menggantikan `ScheduleDraftTest`): pembentukan, tanggal dilewati, tunjuk ulang, validasi, contoh Lolos/Tidak Lolos setiap 10 hal, Selesaikan ditolak/berhasil + terkunci, panel tentor, halaman web, matriks akses. `AdminDemoSeederTest` disesuaikan. `OwnerPhase1AccessTest › setiap rute api/v1 …` (gagal sejak rute Admin ditambahkan) diubah: rute di luar matriks Owner wajib `auth:sanctum` + `role:`. ScheduleTest + AdminDemoSeederTest: 42 lulus. **`php artisan test` penuh (MySQL lokal `db_edukom_test`): 709 lulus, 0 gagal (79 detik)**; `pint --test` lulus. MySQL lokal Laragon dinyalakan manual oleh agent (`mysqld --standalone`).
- **Asumsi:** (1) Pertemuan hanya dibentuk untuk tanggal yang jam mulainya belum lewat; sisanya tercatat "Sudah lewat saat jadwal disusun". (2) Selesaikan juga ditolak bila ada baris kesepakatan tanpa tentor. (3) Jam sekolah belum dicatat = Tidak Lolos; parameter jeda kosong = Belum Diperiksa. (4) Ketersediaan tentor selalu Belum Mengisi sampai TN-01.
- **Ditunda:** Tindak Lanjut untuk laptop Belum Diperiksa (TA-R7), Kembalikan ke Draf + terbit (TA-R6), penjadwalan Kurir (di luar SRS, dirinci setelah jadwal; lihat analisis G1–G6 di percakapan 2026-12-08).
- **DB online (izin user 2026-12-08):** `migrate:fresh` + `db:seed` + `AdminDemoSeeder` ke `db_edukom` berhasil (1 jadwal Draf, 4 baris, 110 Pertemuan); `npm run build` diulang.
- **Terjawab:** kesepakatan bila jadwal bukan Draf → terkunci (D13, lihat perbaikan di atas).

### TA-R4 — Kesepakatan per kelompok Final + program dari katalog (2026-12-07)

- **Data (D7, migration Admin diubah langsung → `migrate:fresh`):** `program_assignments` + `_classes` dihapus (D10); `schedule_agreement_slots` + `_classes` diganti `schedule_agreement_rows` (program, kelompok, hari 1–6, jam mulai; migration baru `2026_12_01_000003` karena merujuk `learning_groups`); `schedule_agreements` + `starts_on`, `ends_on`, `blanko_path/name`, isian lain boleh kosong; `school_hours` unik per hari; `schedule_drafts`/`meetings` merujuk `program_id`.
- **Domain:** `ScheduleAgreements::create/update/revise`. Status Lengkap/Belum Lengkap dihitung (`AgreementStatus`, `missingFields()`). Belum Lengkap diubah langsung (PATCH); Lengkap hanya lewat versi baru (409 `AGREEMENT_COMPLETE` / `AGREEMENT_INCOMPLETE` / `AGREEMENT_SUPERSEDED`). Tahun ajaran tanpa kerja sama → 422; `ends_on` kosong diisi akhir kerja sama. Baris ditolak (D9): program nonaktif, kelompok sekolah/tahun lain, pembagian Draf, tingkat di luar sasaran, sesi di luar jam sekolah, jam sekolah hari itu belum dicatat. Audit `schedule_agreement.created/updated/revised`.
- **Jadwal draf:** pemeriksaan (a) program aktif + kelompok Final, (b) tingkat vs sasaran program, (c) wajib kesepakatan Lengkap versi terbaru.
- **API:** `PATCH /schools/{s}/schedule-agreements/{a}`, `GET …/{a}/blanko`; rute penetapan program dihapus. Program "dipakai" = baris kesepakatan atau draf jadwal.
- **Web:** dialog kesepakatan (Tambah / Lengkapi / Ubah versi baru, tabel baris, unggah blangko), kartu status + daftar isian kosong, tab Jam Sekolah tabel Sen–Sab; bagian penetapan dihapus dari halaman Program; Beranda menampilkan "Kesepakatan Lengkap".
- **Seeder demo:** Depok Lengkap (2 baris), Kanisius Belum Lengkap (tanpa blangko); jam sekolah satu rentang per hari Sen–Sab.
- **Test:** `CalendarTest` ditulis ulang, `ScheduleDraftTest`, `ProgramTest`, `AdminOverviewTest`, `AdminDemoSeederTest` disesuaikan. **DB test dipindah ke MySQL lokal Laragon `db_edukom_test`** (keputusan user 2026-12-07; `phpunit.xml`), seluruh suite ±70 detik. Penyesuaian karena pindah DB: `actingAsRole` memanggil `auth()->forgetGuards()` (guard sanctum menahan user pertama saat ganti peran dalam satu test); 4 test owner tidak lagi bergantung urutan key JSON (MySQL mengurutkan ulang key JSON); dua query `distinct()` + relasi ber-`orderBy` di `PesertaKelasController` diberi `reorder()` (ditolak MySQL 8). Hasil: **702 lulus, 1 gagal** — `OwnerPhase1AccessTest › setiap rute api/v1 tercantum di matriks akses`. Kegagalan ini sudah ada sejak rute Admin ditambahkan, bukan dari TA-R4: matriks Owner belum memuat rute Admin.
- **Perlu dikonfirmasi:** masa simpan berkas blangko (belum didaftarkan di `retention_targets`); daftar program resmi untuk katalog; test pengaman matriks: batasi ke rute Owner, atau tambahkan rute Admin ke matriks.

### TA-R3 — Revisi AD-05 Tentor (2026-12-07)

- **Data:** `tutors.email` NOT NULL unik; `tutors.invited_at`, `activated_at` (migration Admin diubah langsung, D7 → perlu `migrate:fresh`).
- **Domain:** `App\Domain\Tutor\TutorAccounts` — `ensureAccount` (satu akun Tentor per tentor, nama/surel disamakan), `sendInvitation` (token broker `invitations` di `config/auth.php`, berlaku 7 hari / `AUTH_INVITATION_EXPIRE_MINUTES`; surel `TutorInvitationMail` setelah commit, gagal kirim hanya di-log), `activate`, `allowsLogin`. `Tutors::create/update` memanggilnya; `resendInvitation`; hapus tentor ikut menghapus akun yang belum aktif, tentor berakun aktif tidak dapat dihapus. Aturan "minimal satu kontak" diganti surel wajib.
- **Login:** `LoginUser` menolak tentor Nonaktif setelah `inactive_tutor_access_days` sejak tanggal berlaku (403 `TUTOR_ACCESS_ENDED`).
- **Parameter baru** (katalog Owner): `inactive_tutor_access_days`, grup Operasional, bawaan **30 hari (asumsi, perlu konfirmasi Owner)**. Jumlah parameter katalog 36 → 37 (`PolicyParameterTest` disesuaikan).
- **API:** `POST /api/v1/tutors/{tutor}/invitation` (admin; 409 `ACCOUNT_ALREADY_ACTIVATED`); `TutorResource.account` (admin, owner).
- **Web:** `/aktivasi/{token}?email=` + `POST /aktivasi` (tamu); detail tentor menampilkan status akun + tombol "Kirim ulang undangan"; pesan sukses di halaman login.
- **Seeder demo:** surel tentor `tnt001@edukom.test` … `tnt005@edukom.test`; undangan ditulis ke `storage/logs/laravel.log` (`MAIL_MAILER=log`).
- **Test:** `TutorAccountTest` (baru), `TutorTest` disesuaikan. Run: TutorTest + LoginTest lulus; TutorAccountTest 11/12 (1 gagal karena test masih login saat membuka halaman tamu — diperbaiki); PolicyParameterTest 1 gagal (jumlah katalog — diperbaiki). Run dihentikan sistem (memori) sebelum OwnerOverviewTest. Ulang 2026-12-07: PolicyParameterTest + OwnerOverviewTest 41 lulus + 1 diperbaiki lalu lulus (jumlah katalog 37); test kirim ulang undangan lulus saat diulang. Semua test terkait TA-R3 lulus.
- **Ditunda:** AC-05.6 (AD-16), AC-05.7 Kasus Penggantian (AD-17), pembatasan "hanya kirim laporan" (TN-07). Sesi tentor yang sudah login tidak diputus saat masa akses habis (hanya dicek saat login).
- **Perlu dikonfirmasi:** lama masa akses tentor nonaktif (bawaan 30 hari); SMTP untuk surel undangan.

### Uji otomatis TA-R1 + TA-R2 (2026-12-07)

- Run 1 (School, Enrollment, ScheduleDraft, Group, AdminOverview, AdminPages): 319 lulus, 9 gagal.
- Perbaikan: (1) `peserta-kelas.blade.php` galat 500 — `@php(...)` sebaris di antara blok `@php` membuat Blade salah memasangkan `@endphp`, diganti bentuk blok; (2) `StudentImport` membaca ulang baris judul sebagai data (SplFileObject memutar ulang saat foreach) sehingga nomor baris bergeser dan berkas kosong lolos; (3) `SchoolController::deactivate` hilang karena docblock tak tertutup; (4) test lokasi sekolah masih mengirim NPSN kosong.
- Run 2 (SchoolTest, StudentImportTest, AdminPagesTest, AdminDemoSeederTest, CalendarTest, ProgramTest, TutorTest + test jadwal yang gagal): 272 lulus, 0 gagal. Semua view Blade dikompilasi dan di-lint: bersih.
- Data demo diisi ulang setelah test.

### TA-R2 — Revisi AD-02 Formulir, Kelas, dan Peserta (2026-12-07)
- **Acuan:** `docs/tasks/admin/AD-02-formulir-kelas-peserta.md`. Keputusan user: unggah berkas **CSV saja** (tanpa paket baru).
- **Aturan identitas** (`StudentMatcher`, berurutan): (1) NISN sudah terdaftar di sekolah mana pun → siswa baru ditolak, Admin hanya dapat "Pakai data siswa yang ada" (`create_new` → 422); bila siswa itu sudah terdaftar tahun ini → Sudah Terdaftar / Kelas Tidak Sesuai seperti sebelumnya; (2) NIS dipakai siswa lain di sekolah yang sama → **Ditolak** tanpa pilihan (hasil baru `Rejected`); (3) nama (disamakan penulisannya) + kelas sama → Kemungkinan Ganda, Admin pilih pakai data lama (= Sudah Terdaftar) atau simpan baru. Aturan lama "nama beda tipis" dan alasan "Identitas Bertentangan" dihapus.
- **API:** kode galat per alasan `STUDENT_NISN_EXISTS`, `STUDENT_POSSIBLE_DUPLICATE`, `STUDENT_CLASS_MISMATCH` (409) dan `STUDENT_NIS_TAKEN` (422), data berisi siswa lama + `allows_new_student`. `started_on` wajib.
- **Unggah CSV:** `StudentImport` + `POST /api/v1/schools/{id}/students/import`, `GET /api/v1/students/import-template`, versi web `POST /admin/peserta-kelas/{id}/siswa/impor` dan `GET /admin/peserta-kelas/templat-siswa.csv`. Kolom `nama;kelas;tanggal_mulai;nis;nisn` (pemisah `;` atau `,`, BOM dibuang), tanggal `2026-07-13`/`13/07/2026`/`13/7/2026`, maks. 500 baris & 2 MB; satu transaksi per baris; audit ringkasan `student_import.completed`.
- **Halaman** (skill `frontend-design`, token Stitch yang ada): dialog Tambah siswa menampilkan perbandingan "Data yang Anda isi" vs "Siswa yang sudah terdaftar" dengan baris penyebab ditandai, tombol sesuai alasan (NISN: hanya pakai data lama; Kelas Tidak Sesuai: tanpa tombol keputusan); dialog Unggah berkas 3 langkah; blok "Hasil unggah" dengan tabel Baris | Nama | Alasan. Ikon baru `upload_file.svg`, `download.svg`.
- **Test:** `StudentMatcherTest` ditulis ulang, `EnrollmentTest` bagian pendaftaran ditulis ulang, `StudentImportTest` baru (impor campuran, unggah ulang, berkas salah, templat, akses, halaman, dialog perbandingan). **Belum dijalankan**. Pint, `view:cache`, `route:list` lulus; cek baca saja di data demo: nama+kelas sama → Kemungkinan Ganda, NIS terpakai → Ditolak.
- **Asumsi:** baris impor yang perlu keputusan (NISN terdaftar, kemungkinan ganda, kelas lain) tidak diputuskan otomatis, dilaporkan agar didaftarkan lewat "Tambah siswa"; sumber konfirmasi tetap wajib untuk keputusan (dari SRS lama AC-ADM-02.7).
- **Ditunda:** AC-02.9 Perlu Ditinjau (TA-R7).
- **Catatan:** seeder demo sempat gagal karena bug `School::deviceSourceFor()` (TA-R1) — sudah diperbaiki, `migrate:fresh` + `db:seed` + `AdminDemoSeeder` dijalankan ulang dan berhasil.

### TA-R1 — Revisi AD-01 Sekolah Mitra dan Kerja Sama (2026-12-07)
- **Acuan:** `docs/tasks/admin/AD-01-sekolah-mitra.md` (SRS revisi 2026-12-07). Keputusan user: peta pakai **Leaflet lewat npm**, kabupaten/kota tetap **teks bebas**.
- **Data** (migration `2026_11_28_000001` diubah langsung, D7 → wajib `migrate:fresh`): `schools.npsn` wajib, `contact_name` → `pic_name` (wajib), `contact_phone` wajib, `device_source` dipindah ke `school_cooperations`; `school_cooperations` + `device_source`, `document_number`, `note`; dihapus `semester_scope`, `pic_name/pic_phone`, `cancelled_*`. Enum `SemesterScope` dan status `Dibatalkan` dihapus.
- **Aturan:** pencarian NPSN sama persis atau nama mengandung kata (AC-01.1); tanggal kerja sama terisi otomatis dari tahun ajaran 1 Jul–30 Jun dan boleh diubah, batas "harus di dalam tahun ajaran" **dihapus** karena revisi mengizinkan tanggal MoU berbeda (AC-01.5); penanda **MoU Belum Diunggah** (`mou_missing`, AC-01.8); fitur **batalkan kerja sama dihapus** (rute API `…/cancel` dan web `…/batal`); sumber perangkat dibaca per tahun ajaran lewat `School::deviceSourceFor()` di `SessionPlans`, `ScheduleChecks` (k), dan halaman Kelompok (AC-01.10); `GET /api/v1/schools/{id}/upcoming-meetings` + daftar di dialog Nonaktifkan, Pertemuan tidak diubah (AC-01.12).
- **Halaman:** form tambah/ubah sekolah memakai peta (`_location.blade.php` + `resources/js/location-picker.js`, dimuat hanya bila ada peta; klik/geser penanda, lingkaran radius), kerja sama memakai `_cooperation-fields.blade.php` (pilih tahun ajaran → tanggal terisi), kolom daftar sekolah menampilkan tahun ajaran + sumber perangkat kerja sama aktif.
- **Paket baru:** `leaflet` ^1.9.4 (devDependency, atas persetujuan user). Ubin peta dari OpenStreetMap (butuh internet).
- **Test:** `SchoolTest`, `SchoolCooperationTest` ditulis ulang (+NPSN wajib, kontak/PIC wajib, pencarian, sumber perangkat per kerja sama, MoU Belum Diunggah, tanggal di luar tahun ajaran, halaman web); `ScheduleDraftTest` (+Pertemuan mendatang sebelum nonaktif), `GroupTest`, `AdminOverviewTest` disesuaikan. **Belum dijalankan** — diuji manual oleh user. Pint lulus, `view:cache` lulus, `npm run build` lulus.
- **Langkah uji manual:** `php artisan migrate:fresh` → `php artisan db:seed` → `php artisan db:seed --class=AdminDemoSeeder` → `npm run build` → `php artisan serve` → masuk admin@edukom.test → `/admin/sekolah-mitra`.
- **Asumsi:** tahun ajaran 1 Juli–30 Juni (sama dengan SRS lama); Pertemuan mendatang = tanggal ≥ hari ini dan status bukan Dibatalkan, maks. 100; sekolah tanpa kerja sama pada tahun ajaran itu dianggap memakai laptop Edukom saat menghitung rencana sesi.
- **Ditunda:** AC-01.11 Perlu Ditinjau (TA-R7), AC-01.13 pemeriksaan lokasi (TN-14/KR-02).

### TA-R0 — Revisi SRS 2026-12-07: struktur docs, PRD AD-01–AD-40, perbaikan tombol dialog (2026-12-07)
- **Permintaan user:** dosen merevisi SRS (AD-01–AD-09); buat folder docs per peran, pisahkan task Owner, satu PRD jelas per fitur Admin (AD-01–AD-40), perbaiki tombol FE yang tidak merespons.
- **Docs:** `docs/tasks/owner/` (TASK_OWNER, T*.md, API_OWNER dipindah), `docs/tasks/admin/README.md` (rencana + peta penomoran arsip → revisi + indeks), 40 PRD `docs/tasks/admin/AD-xx-*.md` (narasi, user story, AC dari SRS + status per AC; AD-01–AD-09 berisi analisis kode, pekerjaan, rancangan data/API, test, pertanyaan). SRS revisi 07-12 → `docs/srs/SRS_Edukom_Revisi.md` (+`media/`), versi 2026-11 → `docs/srs/arsip/`. `docs/README.md`, `CLAUDE.md` (peta dokumen), `DECISIONS.md` D7–D11.
- **Tombol FE:** semua tombol dialog bergantung JS; bila `public/hot` sisa `npm run dev` mati, JS tidak termuat → tombol diam. Perbaikan: atribut bawaan `commandfor` + `command="show-modal"` pada 35 tombol pembuka (tetap bekerja tanpa JS di browser baru), "Buat Baru" di halaman yang sama kini membuka dialog (hashchange), tombol "Menyimpan…" dipulihkan setelah Back (bfcache), peringatan Console bila dialog tidak ditemukan. Catatan troubleshooting di `CLAUDE.md`.
- **Test:** tidak dijalankan (lingkungan agent tanpa `vendor`/DB). `node --check resources/js/app.js` lulus.
- **Perlu dikonfirmasi:** pertanyaan terbuka di PRD AD-01, AD-02, AD-03, AD-05 (kab/kota, peta, format impor, daftar program blangko, SMTP).
- **Berikutnya:** TA-R1 (AD-01).

### Perbaikan: Sekolah Mitra galat 500 karena ikon hilang (2026-12-01)
- **Dilaporkan user:** `/admin/sekolah-mitra` galat `file_get_contents(...resources/svg/icons/desktop_windows.svg): Failed to open stream`.
- **Penyebab:** `DeviceSource::icon()` (AD-01) mengembalikan `desktop_windows` untuk sekolah berkomputer sendiri, tetapi berkas SVG-nya tidak pernah ditambahkan. `<x-icon>` membaca berkas langsung, jadi galat baru muncul ketika ada sekolah berkomputer sendiri — data demo pertama yang memilikinya. Test lama tidak menangkapnya karena factory memilih sumber perangkat secara acak dan test halaman tidak memuat sekolah seperti itu.
- **Perbaikan:** `resources/svg/icons/desktop_windows.svg` (Material Symbols, sama dengan ikon lain). Seluruh nama ikon dari menu, grup, aksi Buat Baru, dan enum diperiksa: 27 ikon, tidak ada lagi yang hilang.
- **Pencegahan:** test baru di `AdminPagesTest` — setiap ikon menu, grup, aksi Buat Baru, dan `DeviceSource` wajib punya berkas SVG. **Ditulis, belum dijalankan.**
- **Verifikasi (tanpa menulis DB):** 20 halaman Admin dibuka dengan data demo — semua 200: Beranda, Sekolah Mitra (daftar, semua status, detail dua sekolah), Peserta & Kelas (3 tab), Program (dua sekolah), Tentor (daftar, aktif, cuti), Kesepakatan & Kalender (4 tab), Kelompok (dua sekolah), Jadwal.

### Seeder data contoh Admin (2026-12-01)
- **Permintaan user:** buatkan seeder data Admin untuk contoh atau test.
- **Perubahan:** `database/seeders/AdminDemoSeeder.php` (pola `DemoSeeder` milik Owner; tidak mengubah `DemoSeeder` maupun `DatabaseSeeder`). Hanya `APP_ENV=local`, butuh akun Admin aktif (dari `db:seed`), idempoten (dilewati bila sekolah demo sudah ada). Semua data dibuat **lewat Domain Actions** sehingga aturan bisnis dan riwayat perubahan ikut berjalan, dengan Admin sebagai pelaku:
  - 3 sekolah (laptop Edukom, komputer sekolah, nonaktif) + kerja sama berjalan dan yang sudah berakhir;
  - 3 program (satu tidak ditetapkan), 4 penetapan (satu Belum Lengkap);
  - 5 kelas, formulir, 62 siswa;
  - 5 tentor (satu cuti dengan tanggal kembali, satu keluar) + rekening + jarak manual;
  - jam sekolah (Senin dengan istirahat, Jumat lebih pendek), libur nasional, Penilaian Tengah Semester per tingkat, kesepakatan jadwal;
  - kelompok 4A+4B Final dan 5A Draf, rencana sesi;
  - dua draf jadwal mulai Senin depan: satu siap terbit, satu ditolak karena belum ada dasar koordinasi.
  - Tahun ajaran dan semester mengikuti tanggal hari ini.
- **Dokumentasi:** baris perintah ditambahkan di bagian "Perintah" `CLAUDE.md` (hanya menambah).
- **Test:** `tests/Feature/Admin/AdminDemoSeederTest.php` (2: ditolak di luar local / tanpa Admin; isi lengkap, idempoten, dan pelaku audit Admin) — **ditulis, belum dijalankan**. Lint dan `pint` lulus. Uji coba seeder dalam transaksi yang di-rollback ke `db_edukom` ditolak harness, jadi belum ada verifikasi terhadap data sungguhan.
- **Dijalankan (izin user):** `php artisan db:seed --class=AdminDemoSeeder` ke `db_edukom` berhasil (8,7 menit): 3 sekolah, 3 kerja sama, 5 kelas, 2 formulir, 62 siswa, 3 program, 4 penetapan, 5 tentor (2 perubahan status), 12 rentang jam sekolah, 1 libur, 2 tanggal tidak efektif, 2 kesepakatan, 2 pembagian (3 kelompok), 1 rencana sesi, 2 draf jadwal (8 Pertemuan; draf pertama siap terbit, draf kedua ditolak karena tanpa dasar koordinasi), 158 baris riwayat. Akun dan parameter tidak berubah.

### TA2.3a — Jadwal: draf, Pertemuan, dan pemeriksaan publikasi (AD-07 / ADM-08) (2026-12-01)
- **Permintaan user:** TA2.3 dipecah; kerjakan TA2.3a dulu. Default disetujui: ketersediaan tentor = Belum Mengisi sehingga tiap tentor wajib dasar koordinasi (AC-ADM-08.5 j, 08.8); laptop = Belum Diperiksa sampai modul Aset (AC-ADM-08.7); jeda antarsekolah = penolakan dengan parameter `inter_school_gap_warning_minutes`; satu draf = satu kelompok + satu penetapan program + tentor + pola.
- **Ringkasan perubahan:**
  - **Migration** `2026_12_01_000002_create_meeting_tables`: `schedule_drafts`, `meetings` (unik per draf + tanggal; jam selesai disimpan karena durasi sesi berversi), `meeting_tutors` (posisi, dasar koordinasi, penanda Ketersediaan Belum Dikonfirmasi, Penugasan Sah untuk TA2.3b).
  - **Domain `app/Domain/Scheduling/`:** `ScheduleDrafts` (buat, ubah = bentuk ulang tanpa duplikat dan id tetap pada tanggal yang sama, hapus selama Draf, tanggal pola melewati libur dan tanggal tidak efektif beserta alasan, batas semester Ganjil 1 Jul–31 Des dan Genap 1 Jan–30 Jun), `ScheduleChecks` (a–k per Pertemuan: Lolos / Ditolak + alasan / Belum Diperiksa; ringkasan `publishable`).
  - **API** (`role:admin`, 5 rute): daftar, detail + hasil pemeriksaan, buat, ubah, hapus draf.
  - Sekolah dengan draf/Pertemuan tidak dapat dihapus (`config/edukom.php`, tambahan).
- **Asumsi:** batas semester (Ganjil 1 Juli–31 Desember, Genap 1 Januari–30 Juni) sejalan dengan asumsi tahun ajaran AD-01; kalender akademik resmi belum ada.
- **File bersama (hanya tambahan):** `routes/api.php`, `config/edukom.php`.
- **Test:** `tests/Feature/Admin/ScheduleDraftTest.php` (23 `it`: pembentukan, pola melewati libur/tanggal tidak efektif, bentuk ulang tanpa duplikat, validasi, setiap pemeriksaan a–k termasuk contoh bentrok SRS AC-ADM-08.6, akses semua peran). **Dijalankan (izin user, `db_edukom`): 26 lulus, 0 gagal** (81 assertion, 29 menit). Migration TA2.3a terpasang lewat `migrate:fresh`. `db:seed` (izin user) membuat ulang 2 akun, 36 parameter, 4 komponen honor, 4 alasan; 0 migration Pending.
- **Menyusul TA2.3b:** penerbitan satu kesatuan dalam transaksi + Penugasan Sah, halaman `/admin/jadwal` (kalender + susun jadwal), dan penanda Perlu Ditinjau (KU-07).

### TA2.2 — Kelompok dan Rencana Sesi (AD-04 / ADM-04) (2026-12-01)
- **Permintaan user:** lanjut tanpa commit. Empat default disetujui: A (laptop layak pakai) dan T (tentor per hari) diisi manual sampai modul Aset/ketersediaan tentor aktif; hari dipilih dari Qmaks terbesar (sama dengan rumus SRS bila jam tiap hari sama); nama kelompok otomatis "Kelompok A, B, …" dan dapat diubah; N = siswa Tervalidasi yang aktif.
- **Ringkasan perubahan:**
  - **Migration** `2026_12_01_000001_create_learning_group_tables` (5 tabel): `group_divisions` (L, S, B, status, tanggal Final), `group_division_classes` (satu kelas satu pembagian), `learning_groups`, `group_memberships` (bertanggal berlaku, ditutup bukan dihapus), `session_plans` (masukan + hasil JSON). Nama indeks eksplisit (dicek `--pretend`).
  - **Domain `app/Domain/Grouping/`:** `GroupMath` (C = min(L×S, B), G = ceil(N÷C), pembagian merata, Qmaks, rencana sesi p/Q/H, sisa tentor, sumber daya kurang), `GroupDivisions` (buat + usulan, ubah data dasar, usulkan ulang, simpan Draf, Tetapkan Final, ganti nama, pemeriksaan belum ditempatkan/ganda/melebihi kapasitas), `GroupMemberships` (perubahan bertanggal setelah Final, boleh mundur, tolak tanggal sama), `SessionPlans`.
  - **API** (`role:admin`, 11 rute) dan **halaman** `/admin/kelompok` (menggantikan kerangka): data dasar, penempatan per siswa, Tetapkan Final, ubah keanggotaan, ubah nama, rencana sesi.
  - **SRS menang atas desain:** batas peserta per kelompok (B) diisi Admin, bukan dikunci/dihitung; seret-dan-lepas diganti pilihan kelompok per siswa (tanpa paket JS baru).
  - Sekolah dengan pembagian/rencana sesi tidak dapat dihapus (`config/edukom.php`, tambahan); kelas yang sudah dibagi tidak dapat dihapus.
- **Ditunda:** penanda Perlu Ditinjau (AC-ADM-04.8) → TA2.3; Daftar Tindak Lanjut "Belum Ditempatkan" (AC-ADM-04.6) → TA7.2 (sementara tampil di halaman Kelompok).
- **File bersama (hanya tambahan):** `routes/api.php`, `routes/web.php`, `config/edukom.php`.
- **Test:** `tests/Feature/Admin/GroupTest.php` (21 `it`, termasuk contoh SRS 04.2, 04.3, 04.10 a–c dan semua peran) — **ditulis, belum dijalankan**. Diverifikasi tanpa DB: `GroupMath` 12 contoh SRS lulus, lint, `pint`, seluruh view dikompilasi dan hasil PHP-nya lolos `php -l`, render halaman kosong, 224 rute terdaftar.
- **Run test (izin user, `db_edukom`, 20,7 menit):** **23 lulus, 1 gagal**. Migration TA2.2 terpasang lewat `migrate:fresh`.
- **Kegagalan, diperbaiki:** hitung rencana sesi galat 500 — `SessionPlans::calculate` memanggil `modelKeys()` pada hasil `flatMap` (Collection biasa, bukan Eloquent). Diganti `pluck('id')`. Bug ini akan muncul setiap kali Admin menghitung rencana sesi.
- **Run ulang test yang gagal (izin user):** **lulus** (11 assertion, 7 menit). Seluruh `GroupTest` kini lulus (24/24).
- **`db:seed` (izin user):** 2 akun, 36 parameter, 4 komponen honor, 4 alasan penolakan dibuat ulang; semua migration Ran (0 Pending).

### TA2.1 — Kesepakatan & Kalender (AD-06 / ADM-07) (2026-11-30)
- **Permintaan user:** urutan task mengikuti nomor (TA2 setelah TA1); kerjakan TA2.1. Analisis jam disetujui: jam sekolah per sekolah per semester; kesepakatan di luar jam sekolah = peringatan, bukan penolakan.
- **Ringkasan perubahan:**
  - **Migration** `2026_11_30_000001_create_schedule_calendar_tables` (7 tabel): `school_hours`, `national_holidays`, `schedule_agreements` (+`supersedes_id`), `schedule_agreement_slots`, `schedule_agreement_classes`, `non_effective_dates`, `non_effective_date_targets`. Semua nama indeks eksplisit < 64 karakter (dicek `--pretend`).
  - **Domain `app/Domain/Calendar/`:** `ClockTime` (jam "07.30"/"07:30", rentang setengah terbuka `[mulai, selesai)`), `SchoolCalendar` (durasi sesi dari parameter, sesi harus muat utuh dalam satu rentang jam sekolah, Belum Diperiksa bila data belum ada, kelas formulir yang berlaku, kalender rentang, rumus terkena), `ScheduleAgreements` (buat, revisi = kesepakatan baru yang merujuk yang lama, peringatan jam), `SchoolHours` (ganti satu semester, rentang tidak beririsan, audit sebelum-sesudah), `NationalHolidays`, `NonEffectiveDates`.
  - **Aturan AC:** kelas kesepakatan wajib termasuk kelas pada formulir sekolah terbaru (formulir perbaikan menggantikan); kesepakatan tidak pernah diubah/dihapus, hanya direvisi, dan versi yang sudah diganti tidak dapat direvisi (409 `AGREEMENT_SUPERSEDED`); libur ganda 409 `HOLIDAY_DATE_TAKEN`; tanggal tidak efektif per seluruh sekolah / tingkat / kelas, sepanjang hari (tanpa jam) atau jam tertentu; rumus AC-ADM-07.3 di `NonEffectiveDate::affects()`.
  - **API** (`role:admin`, 15 rute): libur nasional CRUD, kesepakatan (daftar, detail, buat, revisi), jam sekolah (lihat, ganti), tanggal tidak efektif (daftar, buat, ubah, hapus), kalender rentang.
  - **Halaman** `/admin/kesepakatan-kalender` (4 tab sesuai Stitch: Kesepakatan, Jam Sekolah, Libur Nasional, Tanggal Tidak Efektif dengan kalender bulanan). Teks desain "otomatis ditandai tidak efektif dan tidak dihitung ke presensi" diganti sesuai SRS: jadwal tidak diubah otomatis.
  - **Pemakaian data induk:** sekolah dengan kesepakatan/jam/tanggal tidak efektif tidak dapat dihapus (`config/edukom.php`, tambahan); kelas yang dipakai kesepakatan atau tanggal tidak efektif tidak dapat dihapus (`SchoolClasses::delete`).
  - Riwayat dicatat dengan subjek sekolah (libur nasional: subjek `national_holiday`), jadi `AppServiceProvider` tidak diubah.
- **File bersama (hanya tambahan):** `routes/api.php`, `routes/web.php`, `config/edukom.php`.
- **Asumsi:** jam sekolah per sekolah per semester, sama untuk semua kelas; status kesepakatan Berlaku/Diganti (bukan Aktif/Direncanakan dari desain); libur dan tanggal tidak efektif boleh diubah/dihapus dengan audit; sumber informasi teks bebas dengan saran; bawaan semester Juli–Desember = Ganjil; ikon `schedule`/`info` dari desain diganti ikon yang sudah ada (`history`/`help`) agar tidak menambah aset.
- **Ditunda ke TA2.3:** penanda Perlu Ditinjau pada Pertemuan terdampak (AC-AD-06.4, KU-07) — butuh tabel Pertemuan.
- **Test:** `tests/Feature/Admin/CalendarTest.php` (23 `it`, termasuk dataset 4 tab dan semua peran) — **ditulis, belum dijalankan**. Diverifikasi tanpa DB: `ClockTime` 13 contoh SRS lulus (termasuk AC-ADM-08.6 dan 04.10c), lint, `pint`, view compile, 206 rute terdaftar.
- **Run test (izin user, `db_edukom`, 2 jam 45 menit):** `tests/Feature/Admin` + `AuthPagesTest` + `OwnerPagesTest` → **64 lulus, 7 gagal**. `AdminOverviewTest` (TA0.1) dan 2 test pengalihan Admin **lulus**. Migration TA2.1 terpasang lewat `migrate:fresh` (23 migration Ran).
- **7 kegagalan, diperbaiki:**
  - 5× halaman galat 500 (`ParseError: unexpected elseif`): `@php($x = ...)` satu baris di dalam `@if/@foreach` dikompilasi Blade menjadi PHP rusak. Diganti blok `@php ... @endphp` (3 tempat). Seluruh view dikompilasi ulang dan hasil PHP-nya lolos `php -l`.
  - `is_current` bernilai null saat kesepakatan baru: `whenLoaded()` tidak memanggil closure bila relasinya null → diganti `when($this->relationLoaded(...))`.
  - Test salah tulis: path galat `slots.0.starts_at` memakai `assertJsonValidationErrors`.
- **Kecepatan:** `CalendarTest` menjalankan seluruh `PolicyParameterSeeder` di tiap test (~3 menit/test di DB daring); kini hanya `session_duration_minutes`.
- **Run ulang `CalendarTest` (izin user):** **29 lulus, 0 gagal** (128 assertion, 13,7 menit — sebelumnya ~1,5 jam). TA2.1 terbukti lulus.
- **`db:seed` (izin user):** akun owner@ dan admin@edukom.test, 36 parameter, 4 komponen honor, 4 alasan penolakan dibuat ulang; semua migration Ran (0 Pending).

### TA0.1 — Beranda Admin berisi data nyata (2026-11-29)
- **Permintaan user:** lanjut poin 2 — `docs/TASK_ADMIN.md` disetujui, kerjakan TA0.1.
- **Ringkasan perubahan:**
  - `App\Domain\Admin\AdminOverview::for($admin, $today)` (pola `OwnerOverview`): sekolah aktif/nonaktif + sekolah aktif tanpa kerja sama berjalan; kerja sama berjalan + 5 yang paling dekat berakhir; siswa aktif hari ini (scope `activeOn`) + menunggu validasi; tentor aktif/nonaktif (status berlaku hari ini dihitung di DB, cuti berakhir pada tanggal kembali, sama dengan `Tutor::statusOn`); penetapan program Siap/Belum Lengkap (sekolah aktif); periode penggajian bulan berjalan (tanpa periode = Terbuka, T0.5); notifikasi belum dibaca. 11 query, semua agregat/terbatas.
  - `GET /api/v1/admin/overview` (`auth:sanctum`, `role:admin`) → `AdminOverviewController`.
  - `Web\Admin\BerandaController` mengirim data ke `admin/beranda.blade.php`: kartu Data induk (tautan ke menu, catatan peringatan), Akses cepat (tetap), Periode penggajian, Kerja sama berjalan. Blok modul yang belum ada (pertemuan hari ini, kesiapan perangkat, stok) tidak ditampilkan dengan angka karangan.
- **Asumsi:** "kerja sama akan berakhir" tidak memakai ambang 30 hari (tidak ada di SRS dan tidak boleh di-hardcode); diganti daftar 5 kerja sama aktif yang paling dekat berakhir. Penetapan program dihitung untuk tahun ajaran tahun lalu/tahun ini dan tahun ini/tahun depan (batas tahun ajaran belum diatur, sama dengan asumsi AD-01).
- **File:** `app/Domain/Admin/AdminOverview.php`, `app/Http/Controllers/Api/V1/AdminOverviewController.php`, `app/Http/Controllers/Web/Admin/BerandaController.php`, `resources/views/admin/beranda.blade.php`, `routes/api.php` (tambahan), `tests/Feature/Admin/AdminOverviewTest.php`, `docs/TASK_ADMIN.md`.
- **Test:** `tests/Feature/Admin/AdminOverviewTest.php` (8: sekolah & kerja sama, siswa aktif, status tentor dibandingkan `statusOn`, penetapan Siap/Belum Lengkap, periode, halaman = API, 403 semua peran lain, 401 tamu) — **ditulis, belum dijalankan** (menjalankan test mengosongkan `db_edukom`). Diverifikasi tanpa menulis DB: lint, `pint`, view compile, rute terdaftar, `AdminOverview` dan render halaman berhasil pada data `db_edukom` saat ini.

### Admin dialihkan ke /admin setelah masuk (2026-11-29)
- **Masalah (dilaporkan user):** Admin yang masuk mendarat di `/beranda` umum ("Modul untuk peran Admin belum tersedia") dan hanya melihat Beranda + Ganti kata sandi, karena pengalihan sempat dibatalkan agar file teman tidak berubah.
- **Keputusan user:** alihkan, dan ubah 2 test teman (diff ditunjukkan dan disetujui sebelum diterapkan).
- **Perubahan:** `app/Http/Controllers/Web/BerandaController.php` +4 baris (Admin → `admin.beranda`, murni tambahan); `tests/Feature/Web/AuthPagesTest.php` (test Admin kini mengharapkan redirect `/admin`; pesan "belum tersedia" kini diuji untuk Tentor, Kurir, Teknisi); `tests/Feature/Web/OwnerPagesTest.php` (Admin → `/admin`, Tentor tetap 200).
- **Test:** ditulis, **belum dijalankan** (menjalankan test mengosongkan `db_edukom` dan akun; perlu izin terpisah). Lint dan `pint` lulus.
- **Perlu dikabarkan ke teman:** dua test miliknya berubah harapan untuk peran Admin.

### Test Admin pertama kali dijalankan dan 11 kegagalan diperbaiki (2026-11-29)
- **Izin user:** test dijalankan ke `db_edukom` (database bersama), satu kali per izin. Isi `db_edukom` dan akun ikut terhapus (`migrate:fresh`).
- **Run 1 (dihentikan):** semua gagal — 4 nama indeks di migration Data Induk melebihi batas 64 karakter MariaDB, sehingga `migrate:fresh` gagal dan diulang tiap test (~1 menit/test). Diperbaiki dengan nama indeks eksplisit (migration belum pernah berhasil dijalankan di mana pun, jadi bukan mengubah migration yang sudah berjalan).
- **Run 2:** `tests/Feature/{School,Enrollment,Program,Tutor}` + `AdminPagesTest` → **300 lulus, 11 gagal** (2.765 detik).
- **Bug kode yang diperbaiki (5):**
  - `StudentEnrollments::activeOn` membuang siswa Keluar di semua tanggal; kini hanya setelah `withdrawn_on` (AC-ADM-02.14).
  - `Tutors::changeStatus` galat 500 bila `reason_code` tidak dikirim (status Aktif).
  - Ubah cakupan penetapan program galat 500: scoped binding mencari relasi `School::assignments()` yang tidak ada. Rute memakai `withoutScopedBindings()`, kepemilikan diperiksa `ProgramAssignments::changeCoverage($school, ...)` (404 bila milik sekolah lain).
  - "Pakai siswa yang ada" galat 500 (duplikat unik) bila siswa itu sudah terdaftar tahun ajaran ini; kini keikutsertaannya diperiksa ulang → Sudah Terdaftar atau ditahan Kelas Tidak Sesuai (AC-ADM-02.10, 02.11).
- **Test yang salah diperbaiki (5):** urutan MoU (relasi terurut versi terbaru), ganti peran di tengah test (`auth()->forgetGuards()`), `assertSeeInOrder` dengan `&amp;` ganda, pemeriksaan "belum tersedia" kini hanya di menu sidebar, dialog tambah siswa butuh data sekolah+kelas. +1 test baru (pakai siswa yang ada di kelas lain → ditahan).
- **Run 3 (5 file yang tadinya gagal):** **286 lulus, 0 gagal** (691 assertion, 2.612 detik). Seluruh test Data Induk Admin kini terbukti lulus.
- **`db:seed` (izin user):** akun owner@ dan admin@edukom.test dibuat ulang; 36 parameter kebijakan (32 versi), 4 komponen honor, 4 alasan penolakan. `migrate:status`: semua Ran, 0 Pending (5 migration Data Induk terpasang lewat `migrate:fresh` test).
- **Belum:** seluruh suite (termasuk modul Owner) belum dijalankan.

### File bersama — hanya menambah, tidak mengubah isi lama (2026-11-29)
- **Keputusan user:** perubahan pada file bersama boleh selama hanya **menambah**; isi yang sudah ada tidak dihapus atau diubah.
- **Dikembalikan ke aslinya:** `app/Http/Controllers/Web/BerandaController.php` (pengalihan Admin `/beranda` → `/admin` dibatalkan), `tests/Feature/Web/AuthPagesTest.php`, `tests/Feature/Web/OwnerPagesTest.php`, `package-lock.json` (efek samping `npm install`).
- **Diubah jadi murni tambahan:** `resources/js/app.js` — baris scroll sidebar Owner dikembalikan utuh, sidebar Admin memakai baris baru sendiri.
- **Tetap (hanya menambah, `-0` baris):** `.gitignore`, `AppServiceProvider` (morph map `school`, `program`, `tutor`), `config/edukom.php` (`reference_usage`), `resources/css/app.css`, `resources/js/app.js`, `routes/api.php`, `routes/web.php`, `tests/Datasets/Roles.php`, `docs/PROGRESS.md`.
- **Akibat:** setelah masuk, Admin melihat halaman "modul belum tersedia" di `/beranda`; Beranda Admin dibuka lewat `/admin`. Pengalihan otomatis menunggu persetujuan pemilik `BerandaController`.

### Data Induk — audit ulang terhadap SRS dan perbaikan 4 celah (2026-11-29)
- **Branch:** feat/ui-admin (belum di-commit).
- **Permintaan user:** cek kelengkapan Data Induk terhadap task dan SRS, lalu perbaiki celah yang sudah dapat dipenuhi.
- **Ringkasan perubahan:**
  - **AC-AD-01.2 / AC-ADM-01.4:** alasan tetap membuat sekolah baru kini **diperiksa di server** (`SchoolDuplicates::assertResolved`, dipanggil `Schools::create`). Sebelumnya hanya UI yang meminta alasan; lewat API sekolah mirip dapat dibuat tanpa alasan.
  - **AC-ADM-01.3:** kandidat ganda mengikuti rumus SRS: nama yang sudah disamakan identik (lintas wilayah), atau beda ≤ 2 huruf (Levenshtein) pada kabupaten/kota yang sama. Sebelumnya `similar_text` ≥ 82%. Respons `GET /schools/duplicates` menambah `match_reason` (`same_name` | `similar_name`).
  - **AC-ADM-01.11:** sekolah nonaktif ditolak pada kelas, formulir, dan penetapan program baru → 409 `SCHOOL_INACTIVE` (`Schools::assertActive`).
  - **AC-AD-05.1:** titik lokasi domisili tentor wajib (sebelumnya opsional).
- **File:** `app/Domain/School/{SchoolDuplicates,Schools}.php`, `app/Domain/Enrollment/{EnrollmentForms,SchoolClasses}.php`, `app/Domain/Program/ProgramAssignments.php`, `app/Http/Requests/Api/V1/{TutorRules,StoreSchoolRequest}.php`, `app/Http/Controllers/Api/V1/SchoolController.php`, `resources/views/admin/sekolah-mitra/index.blade.php`, `resources/views/admin/tentor/{index,show}.blade.php`.
- **Test:** +7 (SchoolTest 4, TutorTest 1, EnrollmentTest 1, ProgramTest 1); total `it()` di tests/Feature/{School,Enrollment,Program,Tutor} = 133 — **ditulis, belum dijalankan** (`db:show --env=testing` masih menunjuk `db_edukom` bersama). Logika kandidat ganda diverifikasi tanpa DB (5 kasus + kata kunci saringan). `pint` dan lint lulus pada file Admin; view compile.
- **Asumsi:** koordinat sekolah tetap boleh kosong (ADM-01.5 menyebut wajib) karena titik sekolah sering baru diukur saat survei; presensi berbasis lokasi belum ada. Kolom menyimpan 7 desimal (SRS: 6) — lebih presisi, tidak bertentangan.
- **Perlu dikonfirmasi:** database test terpisah (`db_edukom_test`) sebelum test dijalankan; 5 migration Data Induk masih Pending.

### Data Induk — menutup AC yang belum terpenuhi dan backend separuh jalan (2026-11-28)
- **Branch:** feat/ui-admin (belum di-commit).
- **Permintaan user:** setelah audit, selesaikan dulu AC yang belum terpenuhi dan backend yang masih sebagian. Tidak menyentuh modul di luar Data Induk.
- **Ringkasan perubahan:**
  - **AD-02 perubahan keikutsertaan (AC-ADM-02.13, 02.14, 02.17) — sebelumnya tidak ada sama sekali.** Kolom `withdrawn_on` dan `withdraw_reason` tadinya hanya bisa dibaca, tidak pernah ditulis, sehingga status "Keluar" mustahil dicapai. Sekarang:
    - Migration `..._000005_create_enrollment_change_tables`: `student_enrollment_changes` (riwayat tiap perubahan + pelaku) dan `student_enrollment_periods` (setiap periode aktif, karena siswa yang keluar lalu kembali memakai keikutsertaan yang sama).
    - `EnrollmentChanges::transferClass/withdraw/reactivate/periodsFor` + enum `EnrollmentChangeType`. Sumber konfirmasi sekolah wajib untuk ketiga aksi; alasan wajib untuk siswa keluar; tanggal berlaku boleh mundur tetapi tidak sebelum tanggal mulai ikut; dua perubahan dengan tanggal berlaku sama → 409 `ENROLLMENT_CHANGE_EXISTS`.
    - Aktifkan kembali memakai keikutsertaan yang sama (tidak membuat baris baru) dan menambah periode aktif baru; periode lama tetap tersimpan.
    - 4 endpoint API + 3 rute web + dialog per siswa di tab Siswa.
  - **AC-ADM-01.12** (belum terpenuhi): batas area sekolah baru kini memakai nilai awal dari parameter `default_school_radius_meters` (150 m) bila Admin tidak mengisinya. Parameternya sudah ada sejak T1.1 tetapi tidak pernah dipakai.
  - **AC-ADM-01.8** (belum terpenuhi): tanggal kerja sama kini ditolak bila di luar tahun ajarannya (`SchoolCooperations::assertWithinAcademicYear`, diterapkan pada create dan update).
  - **AC-ADM-01.1** (belum terpenuhi): tombol "Tambah Sekolah" nonaktif sampai Admin menjalankan pencarian, dan pencarian kini juga menerima **nomor telepon kontak** (sebelumnya hanya nama, NPSN, wilayah).
  - **7 aksi yang tadinya hanya ada di API, sekarang punya UI**: ubah kerja sama, hapus sekolah, ubah kelas, hapus kelas, ubah program, hapus program, hapus tentor — plus **ubah cakupan penetapan program**, yang logikanya paling rumit (cakupan bertanggal berlaku, boleh mundur) tetapi sebelumnya sama sekali tak terjangkau dari halaman. Tombol hapus dinonaktifkan dengan tooltip bila datanya sudah dipakai.
- **File utama:** `database/migrations/2026_11_28_000005_create_enrollment_change_tables.php`; `app/Enums/EnrollmentChangeType.php`; `app/Models/{StudentEnrollmentChange,StudentEnrollmentPeriod}.php`; `app/Domain/Enrollment/EnrollmentChanges.php`; `app/Domain/School/{Schools,SchoolCooperations}.php`; `app/Models/{School,StudentEnrollment}.php`; `app/Http/Controllers/Api/V1/EnrollmentController.php`; `app/Http/Controllers/Web/Admin/{PesertaKelasController,ProgramController,SekolahMitraController,TentorController}.php`; 3 FormRequest API + 7 Web; `resources/views/admin/{peserta-kelas,program}.blade.php`, `resources/views/admin/sekolah-mitra/{index,show}.blade.php`, `resources/views/admin/tentor/show.blade.php`.
- **Test:** `tests/Feature/Enrollment/EnrollmentChangeTest.php` (14) dan 3 test tambahan di `SchoolTest.php` — **total test Data Induk 126** (sebelumnya 109). **Ditulis, belum dijalankan.**
- **Verifikasi yang dijalankan:** `pint --test` lulus; **17 pemeriksaan logika murni lulus** (batas tahun ajaran termasuk tepat 1 Jul dan 30 Jun, periode aktif termasuk hari pertama dan tepat hari berakhir, kewajiban alasan per jenis perubahan); **20 pemeriksaan render lulus** — kelima halaman + ketiga tab Peserta & Kelas, dan tombol baru dipastikan muncul (Pindah kelas, Catat keluar, Aktifkan kembali, ubah/hapus kelas, ubah/hapus program, Ubah cakupan, Ubah kerja sama, serta tombol tambah yang nonaktif sebelum mencari lalu aktif setelahnya); 11 rute aksi baru dipastikan resolve. Pesan validasi Indonesia diperiksa ke sumbernya, bukan dikira-kira.
- **Asumsi yang diambil:**
  - **Tahun ajaran "2026/2027" dianggap 1 Juli 2026 – 30 Juni 2027.** AC-ADM-01.8 sebenarnya menyebut "di luar semester sesuai cakupannya", tetapi batas semester berasal dari kalender akademik AD-06 yang belum dibangun, jadi untuk sekarang yang ditegakkan baru batas tahun ajarannya.
  - Periode aktif pertama dibuat saat perubahan pertama terjadi; keikutsertaan yang belum pernah berubah tidak punya baris periode dan periodenya diturunkan dari `started_on`.
  - Aktifkan kembali boleh sekaligus memindahkan kelas (opsional) agar Admin tidak perlu dua langkah.
- **Perlu dikonfirmasi:**
  - **Migration belum dijalankan: kini 5** (AD-01, AD-02, AD-03, AD-05, dan perubahan keikutsertaan). Jalankan `php artisan migrate`.
  - **126 test Data Induk belum pernah dijalankan sekali pun.** Seluruh verifikasi sejauh ini bersifat logika murni, render halaman, dan resolusi rute — belum ada yang menyentuh database.
  - **AD-04 (Kelompok) masih nol** — satu-satunya menu Data Induk tanpa isi. Rencana sesi butuh jam sekolah dari AD-06.
  - **Masih belum terpenuhi dan butuh modul lain:** impor berkas siswa (AC-ADM-02.5, 02.8, 02.9, perlu keputusan CSV vs XLSX dan 2 parameter baru); AC-ADM-02.18, 03.5, 03.7, 03.8 (butuh AD-04/AD-07); AC-ADM-05.2 (akun tentor, ditunda user), 05.3 bagian hitung ulang jarak, 05.7, 05.8; AC-ADM-01.9 dan 01.11 bagian daftar Pertemuan (butuh AD-07).
  - `docs/API_ADMIN.md` belum dibuat dan `scribe:generate` belum dijalankan ulang.

### AD-03 Program dan AD-05 Tentor — Data Induk (2026-11-28)
- **Branch:** feat/ui-admin (belum di-commit).
- **Permintaan user:** selesaikan modul di grup Data Induk. Sisa grup itu AD-03 (8 AC), AD-04 (11 AC), AD-05 (9 AC) = 28 kriteria. User memilih **AD-03 + AD-05 dulu**, karena rencana sesi AD-04 butuh jam sekolah dari AD-06 (Qmaks). Akun tentor + undangan aktivasi **ditunda** (pilihan user); jarak memakai **isian manual + perkiraan garis lurus**.
- **Ringkasan perubahan:**
  - Migration `..._000003_create_program_tables` (`programs`, `program_assignments`, `program_assignment_classes`) dan `..._000004_create_tutor_tables` (`tutors`, `tutor_status_changes`, `tutor_school_distances`). **Belum dijalankan.**
  - Enum `Semester`, `ProgramAssignmentStatus`, `TutorStatus`, `TutorInactiveReason`, `DistanceSource`.
  - **AD-03:** `Programs` (kode unik, min ≤ max, pertemuan > 0, nonaktifkan bukan hapus); `ProgramAssignments::create/changeCoverage/participantCountOn`. Status penetapan **dihitung** dari ada/tidaknya kelas dalam cakupan (AC-ADM-03.3), bukan kolom. Cakupan bertanggal berlaku: kelas yang keluar **ditutup** (`removed_from`), tidak dihapus, sehingga cakupan sebelum tanggal berlaku tetap terbaca (AC-ADM-03.6) dan tanggal boleh mundur. Peserta dihitung dari keanggotaan kelas dengan `distinct student_id` sehingga siswa di dua kelas tercakup dihitung **satu kali** (AC-ADM-03.4), dan hanya siswa `validated` yang aktif pada tanggal itu.
  - **AD-05:** `Tutors::create/update/changeStatus/delete` dan `TutorDistances::set/straightLineKm/overviewFor`. **Status tidak disimpan sebagai kolom**: status pada suatu tanggal = perubahan terakhir yang berlakunya ≤ tanggal itu (AC-ADM-05.5). **Cuti berakhir sendiri**: perubahan dengan `return_on` hanya berlaku sampai H-1 tanggal kembali, jadi tentor otomatis aktif lagi tanpa perubahan tambahan (AC-ADM-05.4). Dua perubahan dengan tanggal berlaku sama → 409 `STATUS_CHANGE_EXISTS`.
  - **Kerahasiaan data (AC-ADM-05.3, 05.9):** `TutorResource` hanya membuka alamat dan koordinat domisili untuk Admin; rekening untuk Admin dan Owner. **Nomor rekening tidak masuk riwayat perubahan** — audit `tutor.bank_account_changed` hanya mencatat nama bank dan `***`.
  - 17 endpoint API baru; halaman Blade `/admin/program` (katalog + penetapan per sekolah) dan `/admin/tentor` + `/admin/tentor/{tutor}` (profil, riwayat status, tabel jarak per sekolah). Kerangka menu tersisa **25**.
  - `Program` dan `Tutor` masuk morph map dan `edukom.reference_usage`.
- **File utama:** `app/Enums/{Semester,ProgramAssignmentStatus,TutorStatus,TutorInactiveReason,DistanceSource}.php`; `app/Models/{Program,ProgramAssignment,ProgramAssignmentClass,Tutor,TutorStatusChange,TutorSchoolDistance}.php`; `app/Domain/Program/{Programs,ProgramAssignments}.php`; `app/Domain/Tutor/{Tutors,TutorDistances}.php`; `app/Http/Controllers/Api/V1/{ProgramController,TutorController}.php`; `app/Http/Controllers/Web/Admin/{ProgramController,TentorController}.php`; `resources/views/admin/program.blade.php`, `resources/views/admin/tentor/{index,show}.blade.php`.
- **Test:** `tests/Feature/Program/ProgramTest.php` (17) dan `tests/Feature/Tutor/TutorTest.php` (22) — **39 test, ditulis, belum dijalankan.**
- **Verifikasi yang dijalankan:** `pint --test` lulus; `migrate --pretend` menghasilkan SQL valid untuk keenam tabel; **34 pemeriksaan logika murni lulus** (tingkat sasaran program termasuk batas, cakupan bertanggal berlaku termasuk hari pertama/terakhir, status tentor pada 4 titik waktu, **cuti otomatis berakhir tepat pada tanggal kembali**, perubahan terakhir yang menang, dan haversine — titik sama = 0 km, 0,03° lintang = 3,3 km, antar titik Yogyakarta = 8,7 km, koordinat kosong = null); ketiga halaman ter-render penuh dengan isi yang diperiksa (`Kelas 1–6`, `Belum Lengkap`, jumlah peserta, `Jarak Belum Tersedia`, `± 4,2 km`); seluruh 18 rute resolve; **diuji lewat HTTP sungguhan** — `/admin` dan `/admin/jadwal` HTTP 200, `/admin/program` dan `/admin/tentor` 500 **hanya** karena tabelnya belum dimigrasi (dipastikan bukan galat kode).
- **Asumsi yang diambil:**
  - Status penetapan program dan status tentor **dihitung**, bukan disimpan — konsisten dengan pola AD-01 (status kerja sama).
  - Jarak disimpan satu baris per pasangan tentor–sekolah (nilai berlaku terakhir) beserta tanggal penentuannya; versi riwayat jarak belum dibuat (lihat Perlu dikonfirmasi).
  - Perkiraan garis lurus (haversine) hanya **bantuan pengisian** dan ditandai jelas; yang disimpan selalu `source = manual`.
  - Satu program hanya boleh ditetapkan sekali per sekolah + tahun ajaran + semester (unique di DB).
- **Perlu dikonfirmasi:**
  - **Migration belum dijalankan.** Jalankan: `php artisan migrate` (kini ada **4** migration menunggu: AD-01, AD-02, AD-03, AD-05).
  - **AD-04 (Kelompok) belum dikerjakan** — satu-satunya menu Data Induk yang belum ada isinya. Rumusnya sudah jelas di AC-ADM-04.2/04.9 (C = min(L×S, B), G = ceil(N÷C), p = min(floor(T÷t), floor(A÷u)), Q = ceil(K÷p), H = ceil(Q÷Qmaks)), tetapi **Qmaks butuh jam sekolah dari AD-06**, jadi rencana sesi belum dapat dihitung utuh.
  - **AC-ADM-05.2 belum terpenuhi** (akun Tentor + undangan aktivasi) sesuai pilihan user. Kolom `tutors.user_id` sudah disiapkan agar penautan nanti tidak perlu mengubah tabel. Tabel `users` juga belum punya mekanisme token aktivasi.
  - **AC-ADM-05.3 bagian kedua belum terpenuhi**: perubahan koordinat tentor/sekolah belum menghitung ulang jarak penugasan, dan **KU-01.4** (jarak pada periode penggajian tertutup tidak berubah) belum dapat dijamin — keduanya butuh tabel penugasan dari AD-07.
  - **AC-ADM-05.7 belum terpenuhi**: perubahan menjadi nonaktif belum membuat Kasus Penggantian (IZN-06); butuh modul izin dan Pertemuan.
  - **AC-ADM-05.8 belum terpenuhi**: batas akses tentor nonaktif untuk melengkapi laporan (nilai awal 7 hari) perlu parameter baru di `ParameterCatalog` dan modul laporan.
  - **AC-ADM-03.5, 03.7, 03.8 belum terpenuhi**: pemeriksaan kelompok saat penjadwalan, lampiran kurikulum dari tentor, dan perbandingan target vs realisasi Pertemuan — semuanya butuh AD-04 dan AD-07.
  - `scribe:generate` belum dijalankan ulang (butuh tabel sudah ada).

### Sidebar & shell Admin — aksi utama dan navigasi bawah (2026-11-28)
- **Branch:** feat/ui-admin (belum di-commit).
- **Permintaan user:** jangan berhenti di sidebar; keseluruhan irisan Admin yang perlu disesuaikan dengan Stitch. Setelah ditelusuri, **empat** elemen Stitch belum ada: tombol "+ Buat Baru", navigasi bawah mobile, tombol bantuan, dan kolom cari global. User memilih **dua yang pertama**.
- **Ringkasan perubahan:**
  - **Tombol aksi utama "+ Buat Baru"** (design.md bagian 8): pil putih di bawah logo sidebar, membuka popover berisi 6 aksi — Sekolah mitra, Siswa, Kelas, Jadwal, Tentor, Pengajuan pengadaan. Daftarnya di `AdminMenu::createActions()`.
    - Aksi yang modulnya sudah ada menjadi tautan ke halaman + `#id-dialog`, sehingga dialog tambahnya langsung terbuka (ditangani di `app.js`, membaca `window.location.hash`).
    - **Penting:** kelayakan tautan diputuskan dari `AdminMenu::IMPLEMENTED`, **bukan** `Route::has()`. Semua slug punya rute (kerangka), jadi `Route::has()` membuat Jadwal/Tentor/Pengadaan tampak aktif padahal mengklik "Buat Baru → Jadwal" tidak membuat apa pun. Ketiganya sekarang tampil redup.
  - **Navigasi bawah mobile**: bar tetap di bawah (hanya `< md`) berisi Beranda · Tindak Lanjut · Jadwal · Menu, sesuai design.md bagian 8. Menu aktif ditandai `aria-current="page"` dan warna royal; butir "Menu" membuka drawer sidebar. Isi halaman diberi `max-md:pb-24` agar tidak tertutup.
  - Tombol hamburger di bar merek mobile **dihapus** karena menu kini dibuka dari navigasi bawah — sekarang hanya ada satu `data-drawer-toggle` di seluruh halaman (dipastikan lewat uji).
  - Ikon `add.svg` ditambahkan (Material Symbols, viewBox `0 -960 960 960` sama dengan ikon lain, divalidasi sebagai XML).
- **File:** `app/Domain/Admin/AdminMenu.php` (`createActions()`, `bottomNav()`); `resources/views/components/layouts/admin.blade.php`; `resources/js/app.js`; `resources/svg/icons/add.svg`; `tests/Feature/Web/AdminPagesTest.php`.
- **Test:** 3 test baru (aksi Buat Baru + pembedaan tautan/redup; fragment dialog dipastikan **benar-benar ada** di halaman tujuan; navigasi bawah + penanda aktif + satu tombol drawer) — total **12 test** di `AdminPagesTest.php`. **Ditulis, belum dijalankan.**
- **Verifikasi yang dijalankan:** `pint --test` lulus; `npm run build` lulus; 26 pemeriksaan render lulus; ketiga fragment (`tambah-sekolah`, `tambah-siswa`, `tambah-kelas`) dicocokkan dengan id dialog nyata di halaman tujuan, dan dipastikan ketiga dialog itu dirender di **luar** cabang `@if ($tab...)` sehingga tautannya bekerja di tab mana pun; **diuji lewat HTTP sungguhan** sebagai Admin — `/admin`, `/admin/jadwal`, `/admin/pengaturan` semuanya HTTP 200 dengan panel Buat Baru, navigasi bawah, 8 grup dropdown, dan tepat 3 aksi redup.
- **Asumsi yang diambil:**
  - "Siswa" dan "Kelas" di menu Buat Baru sama-sama menuju `/admin/peserta-kelas` dengan fragment berbeda, karena keduanya dikelola di halaman itu.
  - Navigasi bawah memakai butir dari design.md apa adanya; "Tindak Lanjut" dan "Jadwal" masih kerangka, jadi tampil redup sampai modulnya ada.
- **Perlu dikonfirmasi:**
  - **Kolom cari global belum dibuat** (ditunda user). Placeholder Stitch "Cari jadwal, sekolah, tentor…" menjanjikan tiga sumber, sedangkan jadwal dan tentor belum punya tabel — hasilnya akan setengah jalan. Layak dikerjakan setelah AD-05 dan AD-07.
  - **Tombol bantuan belum dibuat** (ditunda user). Isi bantuan belum diatur SRS.
  - Lencana jumlah per grup dan per menu (25, 4, 10, 3 di Stitch) tetap belum ada; angkanya butuh data dari modul yang belum dibangun.
  - Sidebar Owner masih memakai daftar yang selalu terbuka dan tanpa aksi utama ("Tinjau Persetujuan" di design.md). Di luar irisan Admin, jadi tidak diubah.

### Sidebar Admin — dropdown per grup sesuai Stitch (2026-11-28)
- **Branch:** feat/ui-admin (belum di-commit).
- **Permintaan user:** sidebar disesuaikan dengan Stitch yang memakai dropdown per grup.
- **Ringkasan perubahan:**
  - Grup menu sidebar Admin kini memakai `<details>`/`<summary>` bawaan HTML, bukan daftar yang selalu terbuka. Buka/tutup tetap bekerja **tanpa JavaScript** dan dapat dioperasikan dengan keyboard.
  - Seluruh `<details>` memakai `name="admin-nav"` yang sama, sehingga peramban otomatis menutup grup lain saat satu grup dibuka — sesuai desain Stitch ("only the active group is expanded").
  - **Grup yang memuat halaman yang sedang dibuka otomatis terbuka**; sisanya tertutup. Ditentukan di layout dengan `request()->routeIs()`.
  - `AdminMenu::groupIcons()` menambahkan ikon per grup sesuai ekspor Stitch (Utama `home`, Data Induk `domain`, Penjadwalan `event_available`, Administrasi `description`, Izin & Pengganti `published_with_changes`, Presensi & Honor `pin_drop`, Aset `inventory_2`, Lainnya `more_horiz`) — kedelapan ikon sudah ada di `resources/svg/icons/`.
  - Chevron memakai `chevron_right` yang diputar 90° saat grup terbuka (`group-open/nav:rotate-90`), bukan berkas SVG `expand_more` baru.
  - Butir menu diberi indentasi (`lg:pl-8`) agar hierarki grup → menu terlihat.
  - `.nav-group` di `app.css`: pada lebar tablet (768–1023 px) sidebar menyusut jadi rail ikon dan label grup disembunyikan, sehingga tidak ada cara membaca grup mana yang terbuka — di lebar itu seluruh grup **dipaksa terbuka** agar semua menu tetap terjangkau (`display` dan `content-visibility` keduanya dibatalkan, karena peramban lama dan baru menyembunyikan isi `<details>` dengan cara berbeda).
  - Perbaikan kecil: `resources/js/app.js` sebelumnya hanya men-scroll menu aktif pada `#owner-sidebar`; sekarang `#admin-sidebar` ikut.
- **File:** `app/Domain/Admin/AdminMenu.php`; `resources/views/components/layouts/admin.blade.php`; `resources/css/app.css`; `resources/js/app.js`; `tests/Feature/Web/AdminPagesTest.php`.
- **Test:** 2 test baru di `AdminPagesTest.php` (jumlah `<details>` = jumlah grup, `name` seragam, hanya grup halaman aktif yang terbuka pada 5 URL berbeda, dan tiap grup punya ikon yang berkasnya ada) — total 9 test di berkas itu. **Ditulis, belum dijalankan.**
- **Verifikasi yang dijalankan:** `pint --test` lulus; `npm run build` lulus (CSS 38,78 → 42,06 kB) dan selektor `nav-group`, `content-visibility`, `group-open`, serta `rotate-90` dipastikan ada di CSS hasil build; 17 pemeriksaan render lulus (grup terbuka benar di 5 URL, 8 `<details>`, seluruh 30 menu tetap ada, kedelapan label grup tampil); **diuji lewat HTTP sungguhan** sebagai Admin yang sudah login — `/admin` → Utama, `/admin/jadwal` → Penjadwalan, `/admin/inventaris` → Aset, ketiganya HTTP 200 dengan 8 grup.
- **Asumsi yang diambil:**
  - Memakai `<details>` bawaan, bukan JavaScript, agar tidak menambah pola baru dan tetap jalan tanpa JS.
  - Lencana jumlah per grup di Stitch (25, 4, 10, 3) tetap tidak dibuat, karena angkanya butuh data dari modul yang belum ada.
  - Label grup tetap sentence case ("Data Induk"), bukan HURUF BESAR seperti Stitch, mengikuti keputusan layout Owner.
- **Perlu dikonfirmasi:**
  - Sidebar Owner **belum** diubah dan masih memakai daftar yang selalu terbuka. Bila ingin seragam, pola yang sama dapat diterapkan ke `layouts/owner.blade.php` (grupnya hanya 5, jadi manfaatnya lebih kecil).

### AD-02 — Formulir, Kelas, dan Peserta (2026-11-28)
- **Branch:** feat/ui-admin (belum di-commit).
- **Ruang lingkup yang dipilih user:** AD-02 punya **18 kriteria penerimaan** di SRS lama (ADM-02; revisi hanya memuat 8 dan kehilangan rincian aturan pencocokan). User memilih **formulir + kelas + siswa + pencocokan identitas**, dan **impor memakai CSV** dulu tanpa paket baru. Perubahan keikutsertaan (pindah kelas, keluar, aktif kembali) dan impor berkas menjadi task lanjutan.
- **Ringkasan perubahan:**
  - Migration `2026_11_28_000002_create_enrollment_tables`: `school_classes`, `enrollment_forms`, `enrollment_form_classes`, `students`, `student_enrollments`. **Belum dijalankan.**
  - `App\Domain\Matching\NameNormalizer` — normalisasi nama **dipakai bersama** sekolah dan siswa, karena AC-ADM-02.6 mewajibkan nama siswa disamakan "dengan cara yang sama seperti nama sekolah". `SchoolDuplicates` (AD-01) di-refactor memakai helper ini, bukan salinannya sendiri.
  - `StudentMatcher` + `StudentMatch`: **6 aturan AC-ADM-02.6 berurutan, berhenti pada aturan pertama yang terpenuhi** — (a) NISN+nama sama → Cocok; (b) NISN sama, nama beda → Ditahan Identitas Bertentangan; (c) NIS sama di sekolah ini + nama sama → Cocok; (d) NIS sama, nama/NISN beda → Ditahan; (e) tanpa NIS/NISN, nama beda tipis (≤1 huruf untuk nama ≤10 huruf, ≤2 untuk lebih panjang) → Ditahan Kemungkinan Duplikasi; (f) selain itu → Siswa Baru. NIS/NISN kosong di salah satu sisi tidak dibandingkan; NIS dicari per sekolah, NISN lintas sekolah.
  - Enum `EnrollmentStatus` (hanya `Validated` yang `canJoinGroup()`), `StudentMatchResult` (`AlreadyEnrolled` sengaja **bukan** kesalahan, AC-ADM-02.10), `StudentHoldReason`.
  - `SchoolClasses`: nama kelas unik per sekolah + tahun ajaran, spasi berlebih dirapatkan, huruf besar/kecil tidak dibedakan (409 `CLASS_NAME_TAKEN`); tingkat 1–6; hapus hanya bila belum ada siswa.
  - `EnrollmentForms`: wajib berkas **atau** referensi (AC-ADM-02.1); formulir perbaikan lewat `supersedes_id` dan formulir lama tidak ditimpa (AC-ADM-02.2); `removedClasses()` melaporkan kelas yang dikeluarkan agar Admin mengonfirmasi siswa keluar sendiri — **tidak dijalankan otomatis** (AC-ADM-02.16).
  - `StudentEnrollments::enroll()`: baris Ditahan tidak membuat data apa pun sampai Admin mengirim `decision` + `confirmation_source` (AC-ADM-02.7); pendaftaran berulang tidak membuat data ganda (AC-ADM-02.10); `activeOn()` + scope `activeOn` untuk jendela aktif siswa (AC-AD-02.7 / AC-ADM-02.15).
  - `School::classes()` dan `enrollmentForms()`; relasi `classes` juga **diperlukan scoped route binding** untuk parameter `{class}` (Laravel mencari relasi plural camel) — diperiksa lewat `childRouteBindingRelationshipName`.
  - 8 endpoint API baru (total 22 di bawah `/schools`); halaman Blade `/admin/peserta-kelas` dengan 3 tab (Formulir, Kelas, Siswa) sesuai desain Stitch, pemilih sekolah + tahun ajaran, penyaring kelas/status, dan dialog tambah untuk ketiganya. Kerangka menu tersisa **27**.
  - `edukom.reference_usage` untuk `School` ditambah `school_classes`, `enrollment_forms`, `student_enrollments`.
- **File utama:** `app/Domain/Matching/NameNormalizer.php`; `app/Domain/Enrollment/{StudentMatcher,StudentMatch,SchoolClasses,EnrollmentForms,StudentEnrollments}.php`; `app/Enums/{EnrollmentStatus,StudentMatchResult,StudentHoldReason}.php`; `app/Models/{SchoolClass,Student,StudentEnrollment,EnrollmentForm}.php`; `app/Http/Controllers/Api/V1/EnrollmentController.php`; `app/Http/Controllers/Web/Admin/PesertaKelasController.php`; `resources/views/admin/peserta-kelas.blade.php`; 4 FormRequest API + 3 Web; 3 Resource; 4 factory.
- **Test:** `tests/Feature/Enrollment/StudentMatcherTest.php` (14, satu test per aturan a–f beserta kasus batasnya) dan `EnrollmentTest.php` (24) — **38 test, ditulis, belum dijalankan.**
- **Verifikasi yang dijalankan:** `pint --test` lulus; `migrate --pretend` menghasilkan 37 pernyataan SQL valid; **25 pemeriksaan logika murni lulus** (normalisasi nama siswa, ambang beda tipis pada batas 10 huruf, status keikutsertaan, `AlreadyEnrolled` bukan masalah, dan jendela aktif siswa termasuk **contoh uji eksplisit AC-ADM-02.15**: siswa yang mulai semester 2 tidak muncul pada tanggal semester 1); seluruh 8 rute API + 4 rute web resolve; relasi scoped binding `{class}` → `classes` dipastikan cocok; **kelima varian halaman (3 tab + 2 halaman AD-01) ter-render penuh** lewat `View::make` dengan data palsu; halaman `/admin` dan `/admin/jadwal` tetap HTTP 200 lewat HTTP sungguhan.
- **Asumsi yang diambil:**
  - Identitas siswa (`students`) dipisah dari keikutsertaannya (`student_enrollments`) agar satu siswa dapat dipakai ulang antar tahun ajaran, dengan unique `(student_id, school_id, academic_year)`.
  - NIS disimpan di **dua tempat**: di `students` sebagai identitas terakhir dan di `student_enrollments` karena NIS hanya unik dalam satu sekolah (dipakai aturan c/d).
  - Aturan (e) memakai `levenshtein`, bukan ambang persen, karena SRS menyebut jumlah huruf yang berbeda.
  - Baris yang tadinya ditahan lalu diputuskan Admin langsung berstatus `validated`; `pending_validation` disiapkan untuk alur impor nanti.
  - Tahun ajaran pada halaman diambil dari data yang ada (kelas + kerja sama), bukan daftar tetap.
  - `started_on` dikosongkan → hari ini. Nilai awal "tanggal mulai semester pertama" (AC-ADM-02.12) belum dapat dihitung karena kalender semester berasal dari AD-06.
- **Perbedaan disengaja dari Stitch:** kolom cari global, tombol "Unggah dari Templat", dan menu kebab (⋯) per baris tidak dibuat — kebab berisi Pindah Kelas / Catat Keluar / Aktifkan Kembali yang **memang belum dibangun** (lihat Perlu dikonfirmasi). Angka contoh Stitch (142 siswa) tidak dipakai.
- **Perlu dikonfirmasi:**
  - **Migration belum dijalankan.** Jalankan sendiri: `php artisan migrate` (dua migration: AD-01 dan AD-02).
  - **Belum dikerjakan dari AD-02** (disetujui user sebagai task lanjutan): impor berkas per-baris (AC-ADM-02.5, 02.8, 02.9), pindah kelas / siswa keluar / aktif kembali (AC-ADM-02.13, 02.14, 02.17), dan usulan siswa keluar otomatis dari formulir perbaikan (AC-ADM-02.16 bagian konfirmasi). Kolom `withdrawn_on`, `withdraw_reason`, dan status `Withdrawn` sudah ada di skema dan sudah diuji di tingkat model, tetapi **belum ada endpoint maupun UI** untuk mengubahnya.
  - **AC-ADM-02.5 belum terpenuhi penuh**: impor akan memakai CSV, bukan XLSX dengan templat resmi. Parameter batas ukuran (5 MB) dan jumlah baris (1.000) juga **belum ditambahkan ke `ParameterCatalog`** — perlu dua parameter baru saat impor dikerjakan.
  - **AC-ADM-02.18 (penanda Perlu Ditinjau) belum terpenuhi**: butuh kelompok (AD-04) dan Pertemuan (AD-07).
  - `scribe:generate` belum dijalankan ulang (butuh tabel sudah ada).
- **Catatan untuk task berikutnya:** AD-03 (Program) paling kecil berikutnya; atau selesaikan sisa AD-02 (impor + perubahan keikutsertaan) lebih dulu agar modul peserta utuh sebelum masuk AD-04 (Kelompok), yang bergantung pada siswa `validated`.

### AD-01 — Sekolah Mitra dan Kerja Sama (2026-11-28)
- **Branch:** feat/ui-admin (belum di-commit).
- **Permintaan user:** "lanjutkan membuat modul administrasi pembelajaran seperti di stitch". Modul itu mencakup **AD-01 s/d AD-13, 82 kriteria penerimaan, ~20 tabel** — terlalu besar untuk satu sesi dan `CLAUDE.md` melarang menggabungkan banyak task. User memilih **AD-01 lengkap** (opsi yang disarankan) dan **berkas MoU di disk lokal**.
- **Ringkasan perubahan:**
  - Migration `2026_11_28_000001_create_school_tables`: `schools`, `school_cooperations`, `school_cooperation_mous`. **Belum dijalankan** (lihat Perlu dikonfirmasi).
  - Enum `DeviceSource` (`edukom_laptop`, `school_computer` + `needsDeviceDelivery()` untuk AC-AD-01.4), `SemesterScope`, `CooperationStatus`.
  - Model `School` (`TracksUsage`, scope `search`), `SchoolCooperation` (status dihitung dari tanggal), `SchoolCooperationMou`.
  - `App\Domain\School\SchoolDuplicates`: deteksi sekolah mirip (AC-AD-01.1) dengan normalisasi singkatan (`SD N`/`SDN` → `SD Negeri`, `Muh.` → `Muhammadiyah`), ambang kemiripan 82, saringan awal di DB agar tabel tidak dimuat seluruhnya.
  - `Schools::create/update/deactivate/activate/delete`: audit `school.*`; perubahan titik lokasi/batas area dicatat terpisah sebagai `school.location_changed` (AC-AD-01.3); hapus hanya bila belum dipakai, selain itu 409 `REFERENCE_IN_USE` (AC-AD-01.9).
  - `SchoolCooperations::create/update/cancel/addMou`: tanggal beririsan ditolak 409 `COOPERATION_OVERLAP` (AC-AD-01.5, catatan yang dibatalkan tidak dihitung); pembatalan dengan alasan wajib (AC-AD-01.6); MoU disimpan sebagai versi baru dan versi lama tetap ada (AC-AD-01.7); berkas dihapus kembali lewat `DB::afterRollBack` bila transaksi batal.
  - **Riwayat kerja sama dicatat dengan subjek sekolahnya**, mengikuti pola `versionSubject()` irisan Owner, agar `GET /audit-logs?subject_type=school&subject_id=` memuat seluruh riwayat satu sekolah.
  - 14 endpoint API, morph alias `school`, dan `School` terdaftar di `edukom.reference_usage`.
  - Halaman Blade: `/admin/sekolah-mitra` (cari dulu + peringatan sekolah mirip + penyaring wilayah/status + tabel + dialog tambah) dan `/admin/sekolah-mitra/{school}` (form profil, blok lokasi & batas area, kartu kerja sama per periode, daftar versi MoU + unggah, dialog batalkan dan nonaktifkan). `sekolah-mitra` dikeluarkan dari daftar kerangka lewat `AdminMenu::IMPLEMENTED`, kerangka tersisa 28.
- **File utama:** `app/Enums/{DeviceSource,SemesterScope,CooperationStatus}.php`; `app/Models/{School,SchoolCooperation,SchoolCooperationMou}.php`; `app/Domain/School/{Schools,SchoolCooperations,SchoolDuplicates}.php`; `app/Http/Controllers/Api/V1/{SchoolController,SchoolCooperationController}.php`; `app/Http/Controllers/Web/Admin/SekolahMitraController.php`; `app/Http/Requests/Api/V1/{SchoolRules,CooperationRules,...}.php`; `app/Http/Requests/Web/Admin/*.php`; `app/Http/Resources/V1/{School,SchoolCooperation,SchoolMou}Resource.php`; `database/factories/{School,SchoolCooperation}Factory.php`; `resources/views/admin/sekolah-mitra/{index,show}.blade.php`.
- **Perbedaan disengaja dari Stitch:** kolom cari global, tombol bantuan/Ekspor, label HURUF BESAR, dan menu kebab (⋯) per baris tidak dibuat (mengikuti keputusan layout Owner); angka contoh Stitch (42 sekolah) tidak dipakai. Stitch menampilkan peta interaktif dengan tombol zoom dan "Koordinat Terverifikasi Lapangan" — diganti isian lintang/bujur/batas area biasa karena tidak ada pustaka peta di proyek dan SRS tidak mewajibkan verifikasi lapangan. Tab "Pertemuan" di desain detail belum dibuat (modul Penjadwalan belum ada).
- **Celah desain Stitch:** ekspor detail sekolah hanya memuat tab Profil; tab **Kerja Sama** dan **Pertemuan** tidak ada isinya, padahal AC-AD-01.5 s/d 01.7 seluruhnya tentang kerja sama dan MoU. Tata letak bagian itu saya susun sendiri mengikuti SRS.
- **Test:** `tests/Feature/School/SchoolTest.php` (17) dan `SchoolCooperationTest.php` (15) — **32 test, ditulis, belum dijalankan.**
- **Verifikasi yang dijalankan:** `./vendor/bin/pint --test` lulus; `php artisan migrate --pretend` menghasilkan SQL yang valid untuk ketiga tabel; 15 pemeriksaan logika murni lulus (normalisasi nama, ambang kemiripan, status kerja sama termasuk batas hari pertama/terakhir, pembatalan menang atas tanggal, enum perangkat, morph alias, registry); kedua view lolos `Blade::compileString`; 16 rute yang dipakai test dipastikan terdaftar.
- **Asumsi yang diambil:**
  - Status kerja sama **dihitung dari tanggal**, bukan disimpan sebagai kolom; hanya pembatalan yang disimpan (AC-AD-01.6).
  - Ambang kemiripan nama 82 dengan `similar_text`, bukan pustaka luar (CLAUDE.md melarang paket baru tanpa bertanya).
  - `duplicate_override_reason` hanya diminta bila daftar kandidat mirip tidak kosong; nilainya masuk kolom `reason` audit `school.created`.
  - NPSN boleh kosong (sekolah baru yang NPSN-nya belum keluar), tetapi unik bila diisi.
  - Titik lokasi dan batas area boleh kosong sampai diukur; halaman memberi peringatan bahwa presensi berbasis lokasi belum dapat diperiksa.
  - Sekolah yang sudah dipakai tetap **boleh dinonaktifkan** (yang dilarang hanya menghapus), dengan alasan wajib.
- **Perlu dikonfirmasi:**
  - **Migration belum dijalankan.** Jalankan sendiri: `php artisan migrate`. Aturan user melarang agent menjalankan migrate pada DB daring bersama.
  - **Berkas MoU sengaja TIDAK didaftarkan di `edukom.retention_targets`.** AC-AD-01.7 mewajibkan versi MoU lama tetap dapat dibuka, sedangkan pembersihan masa simpan akan menghapus berkasnya. `RetentionCatalog` juga belum punya jenis untuk MoU. Bila Owner memang ingin MoU punya masa simpan, perlu jenis baru `school_mou` + parameter `retention_school_mou_months`, dan AC-AD-01.7 perlu ditinjau.
  - **AC-AD-01.8 belum terpenuhi** (penanda Perlu Ditinjau pada Pertemuan di luar masa kerja sama): butuh tabel Pertemuan dari AD-07. Halaman dan dialog pembatalan sudah memberi tahu Admin untuk meninjau sendiri; hubungkan ke KU-07 saat modul Penjadwalan dibangun.
  - **AC-AD-01.9 bagian kedua belum terpenuhi** ("sebelum menonaktifkan, Admin melihat daftar Pertemuan yang belum berlangsung"): juga butuh AD-07.
  - `edukom.reference_usage` untuk `School` baru memuat `school_cooperations`. Modul peserta (AD-02), jadwal (AD-07), presensi, dan distribusi **wajib** menambah `[tabel, kolom]`-nya agar aturan "tidak dapat dihapus" tetap benar.
  - `scribe:generate` belum dijalankan ulang (butuh tabel sudah ada).
- **Catatan untuk task berikutnya:** AD-02 (Peserta & Kelas) adalah lanjutan paling wajar; impor siswa per-baris (AC-AD-02.4) sebaiknya satu task tersendiri.

### Halaman Blade Admin — Tahap 2: kerangka seluruh menu (2026-11-28)
- **Branch:** feat/ui-admin (belum di-commit).
- **Permintaan user:** "lanjutkan semua menu admin". Karena **tidak ada satu pun tabel/backend Admin** (14 migration yang ada semuanya fondasi + kebijakan Owner) dan **tidak ada dokumen task Admin** di `docs/tasks/`, membangun 29 menu sebagai fitur sungguhan berarti 4 modul baru dari nol (26 kebutuhan AD) — berminggu-minggu, dan `CLAUDE.md` melarang menggabungkan banyak task dalam satu sesi. User memilih **kerangka halaman** (opsi yang disarankan): rute + controller + Blade dengan empty state, tanpa migration dan tanpa data karangan.
- **Ringkasan perubahan:**
  - `App\Domain\Admin\AdminMenu` menjadi **satu-satunya sumber menu Admin** (30 butir, 8 grup): dipakai sidebar layout, pendaftaran rute, dan halaman kerangka, sehingga urutan menu dan daftar rute tidak dapat berbeda. Tiap butir memuat `slug`, `label`, `icon`, `srs` (kode kebutuhan), `title` (judul kebutuhan SRS), dan `waiting` (modul yang ditunggu).
  - Sidebar `layouts/admin.blade.php` tidak lagi memuat daftar menu sendiri; sekarang membaca `AdminMenu::groups()` (array menu yang sebelumnya ditulis tangan di layout dihapus).
  - `Admin\PlaceholderController` + `admin/placeholder.blade.php`: satu halaman kerangka untuk semua menu, menampilkan judul kebutuhan SRS, kode kebutuhan, modul yang ditunggu, dan tautan kembali ke Beranda. Slug tak dikenal → 404.
  - Rute dibuat dalam loop dari `AdminMenu::placeholderSlugs()` di grup `['auth','role:admin']` prefix `admin` name `admin.`; total **30 rute** (`admin.beranda` + 29 kerangka).
  - Kartu "Akses cepat" di Beranda kini menautkan ke halaman menunya (sebelumnya mati) dan menampilkan kode kebutuhan, bukan teks "Tersedia setelah modul terkait aktif".
- **File utama:** `app/Domain/Admin/AdminMenu.php`; `app/Http/Controllers/Web/Admin/PlaceholderController.php`; `resources/views/admin/placeholder.blade.php`; `resources/views/components/layouts/admin.blade.php`; `resources/views/admin/beranda.blade.php`; `routes/web.php`.
- **Pemetaan menu → kebutuhan SRS:** 29 menu memetakan seluruh AD-01 sampai AD-34. Gabungan dalam satu menu: Jadwal (AD-07 + AD-08), Pengesahan Pengganti (AD-15 + AD-16), Honorarium (AD-23 + AD-24), Distribusi (AD-30 + AD-31), Pengaturan (AD-33 + AD-27). Beranda tidak dipetakan ke kebutuhan AD.
- **Test:** `tests/Feature/Web/AdminPagesTest.php` diperluas — dataset `admin_pages` dibuat dari `AdminMenu::placeholderSlugs()` sehingga menu baru otomatis ikut diuji. Mencakup: sidebar + `aria-current`, tautan kartu Akses cepat, tiap halaman tampil beserta judul kebutuhannya, tidak ada lagi menu nonaktif di sidebar, penolakan 4 peran lain × 30 URL, tamu diarahkan ke `/login`, dan slug tak dikenal → 404. **Ditulis, belum dijalankan** (`RefreshDatabase` akan mengosongkan DB daring bersama).
- **Verifikasi yang dijalankan:** `./vendor/bin/pint --test` lulus; `php artisan route:list` menunjukkan 30 rute; ketiga view lolos `Blade::compileString`; pemeriksaan program memastikan seluruh 30 butir menu punya berkas ikon, rute, kode SRS, dan keterangan `waiting`; `npm run build` lulus.
- **Asumsi yang diambil:**
  - Semua menu memakai satu halaman kerangka yang sama, bukan 29 berkas Blade terpisah, supaya tidak ada tata letak karangan yang harus dibongkar saat modulnya dibangun.
  - Teks halaman memakai judul kebutuhan dari SRS, bukan teks contoh Stitch, dan tanpa angka tiruan (Stitch memakai 14 tindak lanjut, 22 laporan, 46 laptop).
  - Menu yang sebelumnya redup kini semuanya dapat diklik; keterangan "belum tersedia" berpindah dari sidebar ke dalam halaman.
- **Perlu dikonfirmasi:**
  - **Halaman ini belum fungsional.** Saat modulnya dibangun, tiap slug perlu controller sendiri dan barisnya dikeluarkan dari `placeholderSlugs()`.
  - **Ikon sidebar masih belum sesuai `design.md`** (sama seperti catatan Tahap 1): Peserta & Kelas / Kewajiban Dokumen / Verifikasi Dokumen sama-sama `description`; Kesepakatan & Kalender dan Jadwal sama-sama `event_available`; Kesiapan Operasional dan Presensi Harian sama-sama `pin_drop`; Kelompok memakai `swap_horiz`. Ikon yang diminta desain (`school`, `calendar_month`, `speed`, `folder`, `find_in_page`, `assignment`, `group`) belum ada di `resources/svg/icons/`.
  - **Isi DB daring sempat kosong** (tidak ada satu pun user, parameter kebijakan, dan komponen honor) ketika akun Admin dibuat 2026-11-27 — kemungkinan terhapus `migrate:fresh` dari sesi test sebelumnya. Akun `admin@edukom.test` dibuat ulang lewat `updateOrCreate` (kata sandi dari `SEED_ADMIN_PASSWORD`), tanpa `db:seed`. Akun Owner dan data kebijakan belum dipulihkan.
  - Urutan modul Admin yang dikerjakan lebih dulu belum ditentukan; `TASK_OWNER.md` Fase 3 menyarankan mulai dari Pengadaan aset (3a) karena prasyaratnya paling sedikit.

### Halaman Blade Admin — Tahap 1: layout dan Beranda (2026-11-27)
- **Branch:** feat/ui-admin (belum di-commit).
- **Ringkasan:** layout Admin (`components/layouts/admin.blade.php`) meniru layout Owner tanpa pola baru: sidebar 8 grup sesuai urutan `design.md` bagian 8 dan ekspor Stitch (Utama, Data Induk, Penjadwalan, Administrasi, Izin & Pengganti, Presensi & Honor, Aset, Lainnya), menu tanpa halaman tampil redup (`aria-disabled`), top bar dengan panel notifikasi dan menu akun, drawer di mobile dan rail ikon di tablet. Halaman `/admin` (`admin.beranda`) berisi Akses cepat 4 kartu, Pertemuan hari ini, dan Status operasional — semuanya masih penampung karena belum ada modul Admin di backend. Admin di `/beranda` dialihkan ke `/admin`.
- **Rute:** `Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')` di `routes/web.php`; baru `admin.beranda`.
- **File utama:** `resources/views/components/layouts/admin.blade.php`; `resources/views/admin/beranda.blade.php`; `app/Http/Controllers/Web/Admin/BerandaController.php`; `app/Http/Controllers/Web/BerandaController.php` (pengalihan Admin); `tests/Datasets/Roles.php` (`all_roles_except_admin`).
- **Perbedaan disengaja dari Stitch** (mengikuti keputusan yang sama seperti layout Owner): kolom cari, tombol bantuan dan Ekspor, subjudul tanggal, tombol "+ Buat Baru", label grup HURUF BESAR, lencana jumlah per menu, grup yang dapat dilipat, dan navigasi bawah di mobile tidak dibuat. Angka contoh Stitch (14 tindak lanjut, 22 laporan, 46 laptop) tidak dipakai karena datanya belum ada.
- **Test:** `tests/Feature/Web/AdminPagesTest.php` (4 test: sidebar + `aria-current`, menu nonaktif, penolakan peran lain, tamu diarahkan). **Ditulis, belum dijalankan** — `php artisan test` memakai DB `.env` dan `RefreshDatabase` menjalankan `migrate:fresh`, sehingga akan mengosongkan DB daring bersama. `./vendor/bin/pint --test` lulus; kedua view diperiksa lulus `Blade::compileString` dan seluruh 24 ikon sidebar dipastikan ada di `resources/svg/icons/`.
- **Asumsi yang diambil:**
  - "Tindak Lanjut" ditambahkan di grup Utama sebagai menu redup (disetujui user), sesuai `design.md` bagian 8 dan AC-KU-07.2 yang menyebut "Daftar Tindak Lanjut Admin".
  - Isi Beranda dibiarkan penampung sampai modul Penjadwalan, Presensi & Honor, dan Aset ada; tidak ada data tiruan.
- **Perlu dikonfirmasi:**
  - **Ikon sidebar belum sesuai `design.md`.** Beberapa menu memakai ikon yang sama karena berkas SVG-nya belum ada di `resources/svg/icons/`: Peserta & Kelas / Kewajiban Dokumen / Verifikasi Dokumen sama-sama `description`; Kesepakatan & Kalender dan Jadwal sama-sama `event_available`; Kesiapan Operasional dan Presensi Harian sama-sama `pin_drop`; Kelompok memakai `swap_horiz`. Ikon yang diminta desain (`school`, `calendar_month`, `speed`, `folder`, `find_in_page`, `assignment`, `group`, `diversity_3`) perlu ditambahkan dulu sebagai Material Symbols SVG; ekspor Stitch sendiri tidak konsisten antar layar, jadi `design.md` bagian 8 yang dipakai sebagai acuan.
  - Halaman Admin selain Beranda belum ada (26 layar lain di `design.md` bagian 11); semuanya masih menu redup.

### Halaman Blade Owner — Tahap 1: layout, Beranda, Riwayat Perubahan (2026-11-26)
- **Branch:** feat/t1-1-parameter-kebijakan (belum di-commit).
- **Ringkasan:** layout Owner (`components/layouts/owner.blade.php`) dengan sidebar urutan Stitch (Utama, Persetujuan, Pemantauan, Kebijakan + Masa Simpan Data, Pengaturan: Riwayat Perubahan), label grup sentence case, menu tanpa halaman tampil redup; animasi tab cekung saat hover/fokus/aktif (`.nav-item` di `app.css`, warna canvas, mati bila reduced motion); top bar dengan panel notifikasi dan menu akun; drawer di mobile, rail ikon di tablet. Halaman `/owner` (data `OwnerOverview`) dan `/owner/pengaturan/riwayat` (`AuditLogQuery` dipakai bersama API, label `AuditLabels`). Owner di `/beranda` dialihkan ke `/owner`. Rute web notifikasi: `POST /notifikasi/{id}/baca` (hanya tautan internal), `POST /notifikasi/baca-semua`. Komponen `x-chip`; 19 ikon Material Symbols.
- **Perbedaan disengaja dari Stitch:** subjudul/keterangan, kolom cari, tombol bantuan, dropdown periode, Ekspor, label HURUF BESAR, dan kartu berbayang dihapus; tombol "Tinjau Persetujuan" disembunyikan sampai modul persetujuan ada.
- **Test:** `tests/Feature/Web/OwnerPagesTest.php` (ditulis, belum dijalankan).
- **Ditunda (disetujui user):** grafik di Beranda menunggu data nyata dari modul Pembelajaran/Aset/Honorarium (Beranda final, T3.5).

### Halaman Blade Owner — Tahap 2–3: Parameter Kebijakan, Komponen Honor (2026-11-26)
- **Parameter:** `/owner/kebijakan/parameter` (per grup, tanpa grup Masa Simpan) dan `/owner/kebijakan/parameter/{key}` (nilai berlaku, perubahan terjadwal + batalkan, form nilai baru dengan input per tipe di `_value-input.blade.php`, riwayat nilai).
- **Komponen Honor:** `/owner/kebijakan/komponen-honor` (daftar + dialog Tambah) dan `/{id}` (ubah besaran atau editor tingkatan jarak dengan validasi langsung + pratinjau ringkasan, info komponen, nonaktifkan/batalkan, riwayat).
- **Teknis:** controller web memakai FormRequest API lewat subkelas di `app/Http/Requests/Web/Owner` (error bag per form + `CastsFormNumbers` karena form mengirim angka sebagai teks; batas km boleh koma); `ApiException` di request web non-GET kembali ke halaman sebelumnya pada bag `_bag`; kelas `.field`/`.btn*`/`.link` di `app.css`; `App\Support\Format::rupiah`; `VersionStatus::tone()`.
- **Test:** `tests/Feature/Web/OwnerPolicyPagesTest.php` (ditulis, belum dijalankan).

### Halaman Blade Owner — Tahap 4: Alasan Penolakan, Masa Simpan Data (2026-11-26)
- **Alasan Penolakan** (`/owner/kebijakan/alasan-penolakan`): penyaring Semua/Aktif/Nonaktif + cari, dialog Tambah/Ubah, urutan naik/turun (hanya saat daftar lengkap; `LeaveRejectionReasons::move`), Nonaktifkan/Aktifkan, Hapus dengan dialog konfirmasi (tombol nonaktif + tooltip bila sudah dipakai), jumlah pemakaian per alasan.
- **Masa Simpan Data** (`/owner/kebijakan/masa-simpan`): 5 jenis data dengan nilai berlaku/terjadwal; "Ubah" membuka halaman parameter yang sama (tautan kembali mengarah ke Masa Simpan); pembersihan terakhir dengan ringkasan per jenis; "Jalankan uji" (dry-run sinkron) menampilkan perkiraan.
- **Perbedaan disengaja dari task:** urutan memakai tombol naik/turun (aksesibel keyboard), bukan drag & drop; banner "tidak dapat dihapus" diganti tooltip pada tombol hapus yang nonaktif.
- **Test:** tambahan di `tests/Feature/Web/OwnerPolicyPagesTest.php` (ditulis, belum dijalankan).

### T1.6 — Beranda dan konsolidasi Fase 1 (2026-11-26)
- **Branch:** feat/t1-1-parameter-kebijakan (belum di-commit).
- **Acuan:** `docs/tasks/T1.6-beranda-konsolidasi-fase1.md` (SRS v3) digabung dengan T1.5 Konsolidasi versi API di `HEAD`. Halaman Beranda Livewire, uji browser E2E, cek responsif, dan axe ditunda ke tahap halaman Blade.
- **Ringkasan perubahan:** `GET /api/v1/owner/overview` (`App\Domain\Owner\OwnerOverview`); alias `subject_type` lewat `Relation::morphMap` (tanpa enforce, tanpa `User`); hook `versionSubject()` sehingga audit versi parameter/tarif/set tingkatan dicatat dengan subjek induknya (parameter / komponen honor); matriks akses 36 endpoint × 5 peran × tamu + test pengaman rute baru; `DemoSeeder` (local, manual, idempoten); `docs/API_OWNER.md`; CLAUDE.md (alias riwayat, perintah demo & masa simpan).
- **File utama:** `app/Domain/Owner/OwnerOverview.php`; `OwnerOverviewController`; `app/Providers/AppServiceProvider.php`; `app/Domain/Versioning/{HasEffectiveDating,VersionTimeline}.php`; `app/Models/{PolicyParameterVersion,HonorComponentRate,TransportTierSet}.php`; `database/seeders/DemoSeeder.php`; `docs/API_OWNER.md`; test `tests/Feature/Access/OwnerPhase1AccessTest.php`, `tests/Feature/Owner/OwnerOverviewTest.php`, `tests/Feature/Audit/ObjectHistoryTest.php`.
- **Endpoint baru:** `GET /api/v1/owner/overview` (owner).
- **Test:** ditulis, belum dijalankan (dijalankan user bersama T1.2–T1.5). Matriks akses ±37 test; perkiraan 15–30 menit di DB remote.
- **Asumsi yang diambil (disetujui user):**
  - Audit versi memakai subjek induk; alias `retention_policy` dan `admin_account` dari task tidak dibuat (masa simpan = parameter; modul akun Admin belum ada).
  - Matriks: peran yang boleh hanya diperiksa "bukan 401/403" (bisa 404/409/422 karena payload kosong).
  - `DemoSeeder` tidak ikut `db:seed`; dijalankan manual. Periode bulan lalu ditutup terakhir agar versi demo tidak tertolak.
  - `last_retention_run` di Beranda hanya pembersihan sungguhan (bukan uji).
- **Perlu dikonfirmasi:**
  - Data audit lama di DB dev yang memakai nama kelas penuh (`App\Models\...`) tidak ikut alias; DB test selalu bersih. Bila DB dev perlu konsisten, kosongkan dengan `migrate:fresh`.
  - `scribe:generate` belum dijalankan ulang: response call GET butuh tabel T1.2–T1.5 sudah di-migrate.
  - Entri log T1.1 dan T1.2 di file ini belum ditulis.

### T1.5 — Masa simpan data dan pembersihan otomatis (2026-11-26)
- **Branch:** feat/t1-1-parameter-kebijakan (belum di-commit; di-commit bersama T1.1–T1.4 setelah diuji).
- **Acuan:** `docs/tasks/T1.5-masa-simpan.md` (set SRS v3, OW-15), versi API; disetujui user dikerjakan sebelum konsolidasi (T1.6). Halaman Livewire, tangkapan layar, dan uji browser ditunda.
- **Ringkasan perubahan:** parameter `data_retention_months` (T1.1) diganti 5 parameter per jenis `retention_*_months` (nilai awal 6 bulan, 1–120), sehingga katalog jadi 36 parameter; `RetentionCatalog`; registry `edukom.retention_targets`; `RetentionPurger::run($dryRun)` (berkas dihapus + kolom dikosongkan, baris tetap; galat per jenis tidak menghentikan jenis lain); logika hapus audit dipindah ke `AuditPurger` dan dipakai bersama `edukom:purge-audit`; command `edukom:purge-retention [--dry-run]` terjadwal 02.00 WIB; tabel `retention_runs`; audit `retention.purged` (pelaku Sistem) + notifikasi `retention.purged` ke Owner; catatan "Masa simpan data" di CLAUDE.md.
- **File/migration utama:** `2026_11_26_000005_create_retention_runs_table`; `app/Domain/Retention/{RetentionCatalog,RetentionPurger}.php`; `app/Domain/Audit/AuditPurger.php`; `app/Console/Commands/{PurgeRetention,PurgeAudit}.php`; `app/Models/RetentionRun.php`; `RetentionController`, `RetentionRunResource`; `routes/{api,console}.php`; `app/Domain/Policy/ParameterCatalog.php`; `config/edukom.php`; test `tests/database/migrations/2026_11_26_900001_create_test_evidence_files_table.php`, `tests/Fixtures/TestEvidenceFile.php`.
- **Endpoint baru (owner):** `GET /api/v1/retention`, `GET /retention-runs` (25 per halaman), `POST /retention-runs/dry-run`. Ubah/batal masa simpan memakai endpoint parameter T1.1.
- **Test:** `tests/Feature/Retention/RetentionTest.php` (ditulis, belum dijalankan); `PolicyParameterTest` disesuaikan 32 → 36.
- **Asumsi yang diambil (disetujui user):**
  - Masa simpan disimpan sebagai parameter kebijakan, bukan tabel `retention_policies` terpisah. Akibatnya tanggal berlaku tetap diperiksa terhadap periode penggajian tertutup (task menyebut tidak perlu); Admin dapat melihat nilainya lewat daftar parameter (read-only).
  - Hanya berkas yang dihapus (kolom berkas dikosongkan); baris data tidak dihapus. `audit_log` dihapus barisnya.
  - Dry-run dijalankan langsung (sinkron), bukan lewat job antrean.
  - Batas = hari ini dikurangi N bulan (tanpa overflow akhir bulan); data dengan tanggal < batas dibersihkan.
  - Jenis tanpa sumber terdaftar → status `skipped`; masa simpan belum dikonfigurasi → `skipped`.
- **Perlu dikonfirmasi:**
  - Kolom berkas diasumsikan satu path per baris. Bila modul nanti menyimpan beberapa berkas per baris (JSON), purger perlu diperluas.
  - Scheduler butuh `php artisan schedule:run` tiap menit (cron/Task Scheduler) di server.
- **Catatan untuk task berikutnya:** modul presensi, izin, serah terima, dan slip mendaftarkan sumber berkasnya di `edukom.retention_targets`.

### T1.4 — Daftar alasan penolakan izin (2026-11-26)
- **Branch:** feat/t1-1-parameter-kebijakan (belum di-commit; di-commit bersama T1.1–T1.3 setelah diuji).
- **Acuan:** versi API `docs/tasks/T1.4-alasan-penolakan.md` di `HEAD` (aturan sama dengan versi SRS v3 di working tree). Halaman Livewire, `<livewire:shared.rejection-reason-select>`, tangkapan layar, dan uji browser ditunda ke tahap halaman Blade.
- **Ringkasan perubahan:** tabel `leave_rejection_reasons`; model `LeaveRejectionReason implements TracksUsage`; `ReferenceUsage::countsFor()` (registry `edukom.reference_usage`, satu query per tabel terdaftar); `LeaveRejectionReasons::create/update/reorder/activate/deactivate/delete` (transaksi + audit `leave_rejection_reason.*`); `ApiException::conflict()` menerima kode galat opsional (`REFERENCE_IN_USE`); seeder contoh 4 alasan (hanya local); catatan "Data referensi" di CLAUDE.md.
- **File/migration utama:** `2026_11_26_000004_create_leave_rejection_reasons_table`; `app/Domain/Reference/{TracksUsage,ReferenceUsage,LeaveRejectionReasons}.php`; `app/Models/LeaveRejectionReason.php`; `LeaveRejectionReasonController`; requests `{LeaveRejectionReasonIndex,StoreLeaveRejectionReason,UpdateLeaveRejectionReason,ReorderLeaveRejectionReasons}Request` + `LeaveRejectionReasonRules`; `LeaveRejectionReasonResource`; `LeaveRejectionReasonSeeder`; `config/edukom.php`; test `tests/database/migrations/2026_11_26_900000_create_test_reason_usages_table.php`.
- **Endpoint baru:** `GET /api/v1/leave-rejection-reasons` (owner, admin); `POST /leave-rejection-reasons`, `PUT /leave-rejection-reasons/order`, `PATCH|DELETE /leave-rejection-reasons/{id}`, `POST /leave-rejection-reasons/{id}/deactivate|activate` (owner).
- **Test:** `tests/Feature/Reference/LeaveRejectionReasonTest.php` (ditulis, belum dijalankan; dijalankan bersama T1.2–T1.3).
- **Asumsi yang diambil:**
  - `PUT /order` wajib memuat semua id alasan (aktif dan nonaktif) tepat satu kali; selain itu 422.
  - Admin yang mengirim `status=all|inactive` tetap menerima alasan aktif saja (parameter diabaikan, bukan ditolak).
  - Alasan belum pernah dipakai dihapus permanen (pengecualian dari aturan umum "data induk tidak dihapus", sesuai task); audit `deleted` menyimpan nama dan isinya.
  - Nonaktifkan yang sudah nonaktif / aktifkan yang sudah aktif → 409. Status tidak dapat diubah lewat PATCH (422).
  - Daftar tanpa paginasi (jumlah kecil), urut `sort_order` lalu `id`.
- **Perlu dikonfirmasi:**
  - Halaman Blade Alasan Penolakan belum ada.
  - Daftar resmi alasan disusun Owner (Lampiran E no. 14); seeder hanya contoh untuk local.
- **Catatan untuk task berikutnya:** modul izin (T2.5/AD-15) mendaftarkan `[tabel, kolom]` di `edukom.reference_usage`, menyimpan salinan nama alasan, dan hanya menerima alasan `is_active`.

### T1.3 — Tingkatan jarak uang transportasi (2026-11-26)
- **Branch:** feat/t1-1-parameter-kebijakan (belum di-commit; rencananya di-commit bersama T1.1 dan T1.2 setelah diuji, commit terpisah per task).
- **Acuan:** `docs/tasks/T1.3-tingkatan-jarak.md` (OW-01.4, AC-OW-01.4), hanya bagian backend. Bagian Livewire/editor/tangkapan layar/uji browser ditunda ke tahap halaman Blade.
- **Ringkasan perubahan:** tabel `transport_tier_sets` (berversi) + `transport_tiers`; model `TransportTierSet` (`HasEffectiveDating`, audit `transport_tier_set.*`) dan `TransportTier`; `TransportTierSets::add` (transaksi, 422 bila komponen bukan tingkatan jarak, 409 bila komponen nonaktif); `HonorRates::transportAmountFor/transportTiersOn/transportSummary/summarizeTiers/roundKm` (pembulatan half up 1 desimal dengan BCMath); hook `versionContent()` di `HasEffectiveDating` agar audit before/after memuat daftar tingkatan; seeder set awal `[≤10 km Rp10.000, >10 km Rp15.000]` mulai `EDUKOM_POLICY_BASE_DATE`; `HonorComponentResource` menampilkan `current_tier_set` dan `scheduled_tier_set` untuk komponen tingkatan jarak.
- **File/migration utama:** `2026_11_26_000003_create_transport_tier_tables`; `app/Models/{TransportTierSet,TransportTier}.php`; `app/Domain/Honorarium/{TransportTierSets,HonorRates}.php`; `app/Domain/Versioning/{HasEffectiveDating,VersionTimeline}.php`; `app/Http/Requests/Api/V1/StoreTransportTierSetRequest.php`; `app/Http/Resources/V1/{TransportTierSetResource,HonorComponentResource}.php`; `HonorComponentController`; `routes/api.php`; `HonorComponentSeeder`.
- **Endpoint baru:** `GET /api/v1/honor-components/{id}/tier-sets` (owner, admin; 50 versi terbaru); `POST /honor-components/{id}/tier-sets` (owner); `POST /honor-components/{id}/tier-sets/{tierSet}/cancel` (owner).
- **Test:** 28 test baru lulus (`tests/Feature/Honorarium/TransportTierTest.php`).
- **Asumsi yang diambil:**
  - Tingkatan terakhir wajib tanpa batas atas (`max_km` null) agar setiap jarak pasti punya tingkatan; maksimal 20 tingkatan; `max_km` > 0 dan ≤ 99999,9.
  - Tingkatan pertama mencakup 0 km (`min_km_exclusive` 0,0 hanya penanda; pencarian memakai batas atas).
  - Jarak negatif ke `transportAmountFor` melempar `InvalidArgumentException` (galat program, bukan input pengguna).
  - Format ringkasan tingkatan tengah: `> 10–20 km: Rp12.000`; satu tingkatan saja: `Semua jarak: Rp…`.
- **Perlu dikonfirmasi:**
  - Halaman Blade (kartu Uang Transportasi + editor tingkatan) belum ada; dikerjakan bersama halaman Komponen Honor.
  - Entri log T1.1 dan T1.2 di file ini belum ditulis.
- **Catatan untuk task berikutnya:** penggajian (AD-23) memakai `HonorRates::transportAmountFor($jarakKm, $tanggalKunjungan)`; jarak AD-36 cukup dikirim apa adanya karena pembulatan dilakukan di service.

### T0.5 — Periode penggajian dan data berversi (2026-11-25)
- **Branch:** feat/t0-5-periode-versi (dari feat/t0-4-notifikasi)
- **Acuan:** task lama `T0.5-periode-dan-data-berversi.md` (setara T0.6 SRS v3, tanpa Bagian C komponen Livewire).
- **Ringkasan perubahan:** tabel `payroll_periods` + enum `PayrollPeriodStatus` (label Indonesia) + factory `month()/closed()/approved()`; `PeriodGuard` (423 `LOCKED_PERIOD`); macro migration `$table->effectiveDating()`; trait `HasEffectiveDating` (scope `activeOn`, `versionStatus()`, wajib `versionSeries()`); enum `VersionStatus`; `VersionTimeline::add/cancel` (transaksi + kunci baris + audit).
- **File/migration utama:** `2026_11_25_000004_create_payroll_periods_table`; `app/Enums/{PayrollPeriodStatus,VersionStatus}.php`; `app/Models/PayrollPeriod.php`; `database/factories/PayrollPeriodFactory.php`; `app/Domain/Payroll/PeriodGuard.php`; `app/Domain/Versioning/{HasEffectiveDating,VersionTimeline}.php`; `app/Providers/AppServiceProvider.php` (macro); `tests/TestCase.php`, `tests/database/migrations/*`, `tests/Fixtures/TestVersion.php`.
- **Endpoint baru:** tidak ada.
- **Test:** 10 test baru lulus (`tests/Feature/Versioning/VersionTimelineTest.php`).
- **Asumsi yang diambil:**
  - Bulan tanpa baris periode dianggap terbuka. Periode dicari lewat `(year, month)` dari tanggal.
  - Tanggal ≤ versi terakhir → 409 `CONFLICT` (pesan menyebut tanggal versi terakhir, format "1 Desember 2026"); pembatalan tidak sah (sudah berlaku, bukan versi terakhir, sudah batal) → 409; alasan kosong → 422.
  - `created_by` boleh kosong (nilai bawaan dari seeder/command dicatat sebagai sistem).
  - Audit `version_created` menyimpan seluruh atribut versi baru; penutupan H-1 versi lama tidak dicatat terpisah.
- **Perlu dikonfirmasi:**
  - Tabel test `test_versions` ikut terbuat di `db_edukom` saat test dijalankan (DB dev = DB test). Tidak dipakai aplikasi.
  - Service `Periods::current()/next()/forDate()` (T0.6 SRS v3) belum dibuat; ditambah saat ada pemakainya.
- **Catatan untuk task berikutnya:** T1.1–T1.3 cukup membuat tabel dengan `effectiveDating()`, model dengan `HasEffectiveDating` + `versionSeries()`, lalu memanggil `VersionTimeline` dari Action.

### T0.4 — Notifikasi di dalam sistem (2026-11-25)
- **Branch:** feat/t0-4-notifikasi (dari feat/t0-3-audit-trail)
- **Acuan:** task lama `T0.4-notifikasi.md` (skema API) + helper `Recipients` dari T0.5 SRS v3. Lonceng/panel Livewire dan `export.ready` tidak dikerjakan.
- **Ringkasan perubahan:** tabel `notifications` bawaan Laravel; `EdukomNotification` (channel database, payload event/title/message/subject_type/subject_id/action_url; kolom `type` berisi kode event); `Notifier::send` (afterCommit, gagal → log warning); `Recipients::owners()/admins()`; 4 endpoint notifikasi milik sendiri; anotasi Scribe `@group` untuk notifikasi dan riwayat perubahan.
- **File/migration utama:** `2026_11_25_134017_create_notifications_table`; `app/Notifications/EdukomNotification.php`; `app/Domain/Notification/{Notifier,Recipients}.php`; `app/Http/Controllers/Api/V1/NotificationController.php`; `app/Http/Requests/Api/V1/NotificationIndexRequest.php`; `app/Http/Resources/V1/NotificationResource.php`; `routes/api.php`; `CLAUDE.md` (bagian "Notifikasi").
- **Endpoint baru:** `GET /api/v1/notifications`, `GET /api/v1/notifications/unread-count`, `POST /api/v1/notifications/{id}/read`, `POST /api/v1/notifications/read-all`.
- **Test:** 13 test baru lulus (`tests/Feature/Notification/NotificationTest.php`).
- **Asumsi yang diambil:**
  - Notifikasi dikirim sinkron (tanpa antrean) setelah commit; cukup untuk jumlah penerima yang kecil (1 Owner, 1 Admin).
  - Tandai dibaca mengembalikan 204; menandai notifikasi yang sudah dibaca tetap 204.
  - Daftar kode event dibuat di task pemicunya (belum ada konstanta).
- **Perlu dikonfirmasi:** —
- **Catatan untuk task berikutnya:** panggil `Notifier::send(Recipients::owners(), new EdukomNotification(...))` di Action pemicu.

### T0.3 — Riwayat perubahan / audit trail (2026-11-25)
- **Branch:** feat/t0-3-audit-trail (dari feat/t0-2-hak-akses)
- **Acuan:** spesifikasi task lama `T0.3-audit-trail.md` (commit e11be7d), skema API. Atas keputusan user, set task baru SRS v3 (Livewire, `spatie/laravel-activitylog`, ekspor, halaman Riwayat) **tidak** dipakai; tidak ada paket baru.
- **Ringkasan perubahan:** tabel `audit_logs` append-only (model menolak update/delete, trigger MariaDB menolak UPDATE dan DELETE kecuali `@edukom_audit_purge = 1`). `Audit::record()` menyimpan pelaku (user atau `system`), hanya atribut yang berubah, alasan, IP, user agent, request_id; key berisi `password`/`token`/`secret` disamarkan. Integrasi `access.denied` (setiap 403 otorisasi) dan `auth.account_locked`. Command `edukom:purge-audit --before=YYYY-MM-DD` (hapus per 1.000 baris, mencatat `audit.purged`). Endpoint `GET /api/v1/audit-logs` (owner, admin) dengan filter dan paginasi 25.
- **File/migration utama:** `2026_11_25_000003_create_audit_logs_table` (+ 2 trigger); `app/Models/AuditLog.php`; `app/Domain/Audit/Audit.php`; `app/Console/Commands/PurgeAudit.php`; `app/Http/Controllers/Api/V1/AuditLogController.php`; `app/Http/Requests/Api/V1/AuditLogIndexRequest.php`; `app/Http/Resources/V1/AuditLogResource.php`; diubah: `RecordAccessDenial`, `LoginUser`, `routes/api.php`, `CLAUDE.md` (bagian "Riwayat perubahan").
- **Endpoint baru:** `GET /api/v1/audit-logs`.
- **Test:** 16 test baru lulus (`tests/Feature/Audit/*`).
- **Asumsi yang diambil:**
  - Owner dan Admin melihat seluruh riwayat (task lama). Pembatasan Admin hanya ke data operasional (AD-38 di SRS v3) belum diterapkan.
  - Label subjek dari kolom `name` model, kalau tidak ada dari ID. Untuk `access.denied` subjeknya `route` (id = nama route, label = "METHOD /path").
  - Penguncian akun dicatat dengan pelaku `system` (pengguna belum login saat terkunci).
  - `date_from`/`date_to` dalam format YYYY-MM-DD, zona waktu aplikasi (WIB), `date_to` inklusif.
- **Perlu dikonfirmasi (pindahkan ke DECISIONS.md bila sudah dijawab):**
  - Isi `docs/tasks/` di working tree sudah diganti set SRS v3 (Livewire) tetapi belum di-commit; user memutuskan coding tetap memakai skema API lama. `CLAUDE.md`/`DECISIONS.md` belum mencatat keputusan ini secara resmi.
  - Masa simpan riwayat (purge belum dijadwalkan; menunggu parameter di T1.1).
- **Catatan untuk task berikutnya:** setiap Action yang mengubah data penting memanggil `Audit::record` di dalam transaksinya.

### T0.2 — Hak akses berbasis peran (2026-11-25)
- **Branch:** feat/t0-2-hak-akses (dari feat/ui-autentikasi, karena T0.1 dan UI login belum di-merge ke main)
- **Ringkasan perubahan:** middleware alias `role` (`role:owner,admin`): belum login → 401, peran tidak cocok → 403 `FORBIDDEN`, nama peran salah ketik → exception. Semua 403 dari middleware `role` dan Policy/Gate dicatat ke `access_denials` lewat satu callback di penangan exception. Tidak ada `Gate::before` (Owner tidak otomatis boleh semua hal). Helper test `actingAsRole()` dan `rolesExcept()`, dataset Pest `all_roles`, `all_roles_except_owner`, `all_roles_except_owner_admin`.
- **File/migration utama:** `2026_11_25_000002_create_access_denials_table` (id, user_id null, role, method, path, route_name, ip, occurred_at DATETIME(6); indeks occurred_at dan user_id); `app/Models/AccessDenial.php`; `app/Domain/Access/Actions/RecordAccessDenial.php`; `app/Http/Middleware/EnsureUserHasRole.php`; `bootstrap/app.php`; `tests/Pest.php`; `tests/Datasets/Roles.php`; `tests/Feature/Access/RoleAccessTest.php`; `tests/Unit/RolesDatasetTest.php`; `CLAUDE.md` (bagian "Hak akses").
- **Endpoint baru:** tidak ada (route dummy hanya didaftarkan di dalam test).
- **Test:** 21 test baru lulus (132 assertion); Pint lulus.
- **Asumsi yang diambil:**
  - Yang dicatat hanya penolakan otorisasi (`AuthorizationException` dari middleware/Policy/Gate, yang diubah Laravel menjadi `AccessDeniedHttpException`). Galat bisnis 403 (`ApiException::forbidden`, misalnya `ACCOUNT_INACTIVE` saat login) dan `abort(403)` tidak dicatat.
  - Bila penulisan `access_denials` gagal, kegagalan dicatat di log dan respons tetap 403 (tidak berubah jadi 500).
  - 403 pada halaman web (Blade) juga dicatat dengan cara yang sama.
  - Path disimpan dengan awalan `/` tanpa query string.
- **Perlu dikonfirmasi (pindahkan ke DECISIONS.md bila sudah dijawab):**
  - Pengguna yang dinonaktifkan saat masih login belum otomatis diputus sesinya (atas keputusan user, tidak dikerjakan di T0.2).
  - Matriks peran rinci per endpoint (SEC-04: "menunggu K1, Q8") diterapkan per task fitur.
- **Catatan untuk task berikutnya:** T0.3 menambahkan pencatatan audit `access.denied` di `RecordAccessDenial::handle()`. Setiap feature test endpoint memakai `actingAsRole()` dan dataset peran untuk menguji akses semua peran.

### Tambahan (di luar daftar task) — UI autentikasi sementara, Blade (2026-11-25)
- **Branch:** feat/ui-autentikasi (dari feat/t0-1-autentikasi)
- **Alasan:** diminta user agar autentikasi T0.1 bisa dipakai lewat browser sebelum Fase 2. Mendahului sebagian T2.2.
- **Keputusan user:** Blade bawaan Laravel (bukan React seperti D2/T2.1) untuk sementara; ikon mengikuti HTML Stitch (Material Symbols, bukan Phosphor seperti DESIGN.md); desain disaring dengan skill `frontend-design` (anthropics/skills, dipasang di `.claude/skills/`) untuk membuang ciri AI slop dan komentar berlebihan.
- **Ringkasan perubahan:** halaman `/login`, `/beranda` (Owner: belum ada modul aktif; peran lain: modul belum tersedia), `/akun/kata-sandi`, `POST /logout`. Controller web memakai ulang `LoginUser` dan `ChangePassword` (aturan kunci 5x/15 menit dan pemutusan sesi lain sama dengan API). Rate limit login web 10/menit/IP dengan pesan Indonesia. Tombol kirim menampilkan "Memproses…"/"Menyimpan…" dan mencegah kirim ganda.
- **File utama:** `app/Http/Controllers/Web/*`, `routes/web.php`, `resources/views/{auth/login,beranda,akun/kata-sandi}.blade.php`, `resources/views/components/{layouts/base,layouts/app,field,alert,icon,brand}.blade.php`, `resources/css/app.css` (token Stitch), `resources/js/app.js`, `resources/svg/` (ikon + logo dari Stitch), `public/favicon.svg`.
- **Dihapus:** `welcome.blade.php`, `resources/js/bootstrap.js`, `tests/Feature/ExampleTest.php` (bawaan Laravel, tidak dipakai).
- **Paket ditambahkan:** `@fontsource/poppins` (dev, font disimpan lokal).
- **Test:** 11 test web baru; total 34 lulus (135 assertion), Pint lulus, `npm run build` sukses. Diuji manual di Chrome 1280 px: login salah, login owner, ganti kata sandi (halaman), keluar.
- **Asumsi:** belum ada layar Login di Stitch (dijadwalkan di T2.0), jadi login disusun dari design system + motif shell Beranda. Label huruf kapital, bayangan kartu, dan teks contoh Stitch tidak dipakai.
- **Keputusan user (2026-11-25):** frontend berlanjut dengan **Blade**, bukan React. D2 dan T2.1 (React, react-query, Vitest) perlu disesuaikan; mohon dicatat di `docs/DECISIONS.md` oleh Owner/analis.
- **Catatan:** tampilan < 768 px belum dicek visual (viewport browser uji tidak bisa dikecilkan); layout responsif sudah ditulis (top bar + menu di HP, icon rail di tablet). Respons login ±6–9 detik karena DB remote dan sesi tersimpan di DB.

### T0.1 — Autentikasi (2026-11-25)
- **Branch:** feat/t0-1-autentikasi
- **Versi:** Laravel 13.44.1, PHP 8.4.13, database MariaDB 11.8.9 (remote).
- **Paket ditambahkan:** laravel/sanctum ^4.0 (lewat `install:api`); dev: pestphp/pest ^4.7, pestphp/pest-plugin-laravel ^4.1, knuckleswtf/scribe ^5.11. laravel/pint sudah ada. **phpunit/phpunit turun 12.5.45 → 12.5.33** (dikunci Pest 4.7.8; disetujui user).
- **Ringkasan perubahan:** API `/api/v1` dengan Sanctum SPA (`statefulApi`), format galat standar `{message, code, errors}` untuk semua request API (tanpa stack trace), middleware `RequestId` (ULID, masuk log lewat `Context`), pesan validasi bahasa Indonesia, log channel `security`, penguncian akun 5x gagal → 15 menit, rate limit login 10/menit/IP, ganti password memutus sesi lain, command `edukom:create-user`, seeder Owner/Admin (local saja).
- **File/migration utama:** `2026_11_25_000001_add_auth_columns_to_users_table` (role, is_active, failed_login_attempts, locked_until, last_login_at + indeks `role,is_active`); `app/Enums/Role.php`; `app/Domain/Auth/Actions/{LoginUser,ChangePassword}.php`; `app/Http/Controllers/Api/V1/{Health,Auth}Controller.php`; `app/Http/Requests/Api/V1/*`; `app/Http/Resources/V1/UserResource.php`; `app/Http/Middleware/RequestId.php`; `app/Exceptions/ApiException.php`; `app/Console/Commands/CreateUser.php`; `config/edukom.php`; `lang/id/*`.
- **Konfigurasi diubah:** `bootstrap/app.php`, `config/app.php` (timezone/locale dari env), `config/cors.php` (supports_credentials, origin dari env), `config/logging.php` (channel security), `phpunit.xml` (MySQL + session database), `.env.example`, `.env`, `README.md`, `CLAUDE.md` (bagian Perintah).
- **Endpoint baru:** `GET /api/v1/health`, `POST /api/v1/auth/login`, `POST /api/v1/auth/logout`, `GET /api/v1/auth/me`, `PUT /api/v1/auth/password`.
- **Test:** 24 lulus (91 assertion), Pint lulus. Durasi ±3 menit karena DB remote (±4 detik/test; migrate:fresh ±30 detik).
- **Asumsi yang diambil:**
  - Test memakai `db_edukom` (bukan DB test terpisah) atas keputusan user; DB dikosongkan tiap test.
  - Login salah (email tidak terdaftar atau password salah) → 422 `VALIDATION_ERROR` dengan pesan sama "Email atau kata sandi salah." agar email tidak bisa ditebak.
  - Percobaan ke-5 yang gagal langsung mengembalikan 423 `ACCOUNT_LOCKED`. Selama terkunci, percobaan tidak menambah hitungan. Setelah masa kunci lewat, hitungan mulai dari 0.
  - Status nonaktif diperiksa setelah password terbukti benar (password salah pada akun nonaktif tetap dihitung gagal).
  - `GET /health` mengembalikan `{status, time}` persis seperti di task (tanpa pembungkus `data`).
  - Logout dan ganti password mengembalikan 204 tanpa isi. Sesi aktif tetap login setelah ganti password, dengan ID sesi baru.
  - Memutus sesi lain = menghapus baris di tabel `sessions` (butuh `SESSION_DRIVER=database`) + menghapus token Sanctum + mengganti `remember_token`.
  - Galat tambahan di luar daftar task: 419 `CSRF_TOKEN_MISMATCH`, 429 `TOO_MANY_REQUESTS`, 405 `METHOD_NOT_ALLOWED`, 500 `SERVER_ERROR`.
  - `SESSION_DOMAIN=null` (cookie per host), karena domain lokal lebih dari satu (localhost, localhost:5173, edukom-project.test).
  - Email disimpan huruf kecil (command dan login menormalkan).
  - Angka 5 kali / 15 menit / 10 per menit ada di `config/edukom.php`; dipindah ke `PolicyParameters` bila T1.1 memintanya.
- **Perlu dikonfirmasi (pindahkan ke DECISIONS.md bila sudah dijawab):**
  - Server database adalah **MariaDB 11.8**, bukan MySQL 8 seperti D4. Berpengaruh ke task yang memakai trigger dan kolom JSON (di MariaDB, JSON = LONGTEXT dengan CHECK).
  - Pengguna nonaktif yang sedang login tidak otomatis diputus sesinya (belum diminta; cocok untuk T0.2).
- **Catatan untuk task berikutnya:** feature test API memakai `spaHeaders()` dari `tests/Pest.php`. Lempar `App\Exceptions\ApiException` untuk galat bisnis (tidak masuk laravel.log). Semua query harus terparsial (paginasi/kolom terpilih/indeks).

### TT0.1 — Layout Tentor dan beranda (2026-12-13)
- **Branch:** feat/TT0.1-layout-tentor
- **Ringkasan perubahan:** Layout mobile-first `layouts.tentor` (header, navigasi bawah Beranda/Jadwal/Presensi/Izin/Akun), rute `role:tentor` `/tentor`, `CurrentTutor` (pembatas data milik sendiri, 404 bila bukan miliknya, hak mengikuti Penugasan Sah), `TutorHome` (Pertemuan hari ini + pekerjaan tertunda), `GET /api/v1/tentor/beranda`; `/beranda` mengalihkan Tentor ke `/tentor`.
- **Test:** TentorHomeTest 10 lulus; suite 1070

### TT0.2 — Akun, profil, dan notifikasi Tentor (2026-12-13)
- **Branch:** feat/TT0.2-akun-notifikasi
- **Ringkasan perubahan:** Profil Tentor (`GET/PUT /api/v1/tentor/profile`, `/tentor/akun`): hanya telepon dan surel yang dapat diubah (surel perlu kata sandi saat ini; domisili, rekening, nama ditolak 422), tercatat di riwayat. Halaman `/tentor/notifikasi` dan `TentorNotificationLinks` memetakan kejadian ke rute `/tentor/...` bila rutenya ada. Middleware `tutor.scope` membatasi tentor nonaktif ke beranda, akun, notifikasi, laporan, slip. Layout Tentor disesuaikan skill responsive (target sentuh 48px, input 16px).
- **Test:** TentorAccountTest 13 lulus; suite 1084

### TT1.1 — Jadwal mengajar Tentor (2026-12-13)
- **Branch:** feat/TT1.1-jadwal-tentor
- **Ringkasan perubahan:** `TutorSchedule` (Pertemuan Terbit + Penugasan Sah; pengganti melihat, tentor asal tidak), `GET /api/v1/tentor/meetings[/{id}]`, `/api/v1/tentor/schedules/export` (cetak/CSV dengan minggu efektif), halaman `/tentor/jadwal`, detail, dan unduhan. AC-TN-02.1 dan 02.4 ✅; 02.2 dan 02.3 🟡 (materi TN-03 dan notifikasi pengganti ditunda).
- **Test:** TentorScheduleTest 9; suite 1099

### TT1.2 — Ketersediaan Tentor (2026-12-13)
- **Branch:** feat/TT1.2-ketersediaan
- **Ringkasan perubahan:** Tabel `tutor_availabilities` berversi, `TutorAvailabilities` (confirm/statusFor), API `/api/v1/tentor/availabilities`, halaman `/tentor/ketersediaan`, pemeriksaan jadwal 5 dan urutan calon pengganti memakai ketersediaan, penanda Perlu Ditinjau (`FollowUpCause::TutorAvailability`). AC-TN-01.1–01.4 ✅.
- **Test:** TentorAvailabilityTest 13; suite 1114

### TT2.1 — Presensi Tentor (masuk, pulang, offline) (2026-12-13)
- **Branch:** feat/TT2.1-presensi
- **Ringkasan perubahan:** `AttendanceCheckIns` (area sekolah Haversine, rentang waktu, ketelitian, libur/batal/ganda, terlambat → klarifikasi, pulang+masuk, riwayat, pengingat), API `/api/v1/tentor/attendance/*` dan `/meetings/{id}/check-in|check-out`, halaman `/tentor/presensi` dengan antrean offline localStorage; presensi offline memakai jam HP wajar (≤120 mnt) dan diverifikasi Admin. AC-TN-14 ✅ kecuali 14.8 🟡 (menunggu TN-15).
- **Test:** TentorCheckInTest 18; suite 1137

### TT2.2 — Materi rencana Tentor (2026-12-13)
- **Branch:** feat/TT2.2-materi-rencana
- **Ringkasan perubahan:** Tabel `meeting_lesson_plans` berversi + `lesson_plan_reminders`, domain `LessonPlans` (simpan, kunci setelah laporan, materi rekan baca-saja, status Materi Belum Terisi, pengingat per jam), API GET/PUT `/api/v1/tentor/meetings/{id}/lesson-plan`, formulir di detail jadwal. AC-TN-03.1–03.5 ✅; AC-TN-02.2 ✅.
- **Test:** TentorLessonPlanTest 13; suite 1152

### TT2.3 — Laporan Pertemuan Tentor (2026-12-13)
- **Branch:** feat/TT2.3-laporan-pertemuan
- **Ringkasan perubahan:** `TutorReports` (draf server + autosave, aturan waktu isi/kirim, absensi H/I/S/A per anggota aktif, isian wajib 422 berisi daftar, konfirmasi seluruh Alpa, penanda Terlambat dan Tanpa Presensi, laporan rekan baca-saja, versi baru setelah Perlu Perbaikan), API `/api/v1/tentor/meetings/{id}/report-draft|report|reports`, halaman `/tentor/jadwal/{id}/laporan` dengan simpan offline localStorage. `ProgramTargets.completed` kini menghitung laporan Terlaksana. AC-TN-07.1–07.9 ✅.
- **Test:** TentorReportTest 16; suite 1172

### TT2.4 — Nilai dan portofolio Tentor (2026-12-13)
- **Branch:** feat/TT2.4-penilaian
- **Ringkasan perubahan:** `TutorAssessments` (nilai 0–100, kosong≠0, per tentor via `assessment_entries.tutor_id`, alasan wajib setelah kirim + riwayat `assessment_entry_changes`, kunci setelah terverifikasi 409), unggah/unduh portofolio dengan aturan berkas AD-38, API `/api/v1/tentor/meetings/{id}/assessments`, bagian Nilai pada halaman laporan. `missingRequired` dihitung per tentor. AC-TN-06.1–06.5 ✅.
- **Test:** TentorAssessmentTest 14; suite 1191

### TT2.5 — Koreksi presensi dan klarifikasi Tentor (2026-12-13)
- **Branch:** feat/TT2.5-koreksi-presensi
- **Ringkasan perubahan:** `AttendanceCorrections::submitMany/withdraw/reuploadEvidence` (banyak sesi sehari satu kiriman, satu sesi satu pengajuan aktif, tarik pengajuan, unggah ulang bukti dibatasi), `TutorClarifications` (daftar, isi alasan, pengingat harian), API `/api/v1/tentor/attendance-corrections[...]` dan `/attendances/{id}/clarification`, halaman `/tentor/presensi/koreksi`. AC-TN-15.1–15.5 ✅, AC-TN-14.8 ✅.
- **Test:** TentorCorrectionTest 12; suite 1207
- **Catatan:** Admin dapat memfilter status Ditarik di AD-21.

### Templat

```markdown
### T0.0 — <judul> (YYYY-MM-DD)
- **Branch:** feat/t0-0-<slug>
- **Ringkasan perubahan:** ...
- **File/migration utama:** ...
- **Endpoint baru:** ...
- **Test:** <jumlah> lulus
- **Asumsi yang diambil:** ...
- **Perlu dikonfirmasi (pindahkan ke DECISIONS.md bila sudah dijawab):** ...
- **Catatan untuk task berikutnya:** ...
```

### TT3.1 — Pengajuan izin Tentor (2026-12-13)
- **Branch:** feat/TT3.1-izin-pengganti
- **Cakupan:** TN-09 (AC-09.3 menunggu TT3.2), TN-10. Domain `LeaveRequests` (`submit`, `withdraw`, jenis terencana/mendesak dari jam server), API `/api/v1/tentor/leave-requests`, lampiran `/api/v1/leave-requests/{id}/attachment` (Admin/Owner), halaman `/tentor/izin`, migration `2026_12_18_000007`.
- **Test:** 12 test baru; suite 1222 lulus; Pint bersih.

### TT3.2 — Pemilihan calon pengganti (2026-12-13)
- **Branch:** feat/TT3.2-pilih-calon-pengganti
- **Cakupan:** TN-11 (AC-11.3 tanpa test khusus), melengkapi TN-09 AC-09.3. Domain `TutorSubstitutes`; `SubstituteRequests::send` + `$allowPending`; `respond`/`expireOverdue` mendukung banyak calon (penerima pertama dipakai, lainnya dibatalkan). API `GET …/candidates`, `POST …/substitute-requests`, `POST …/no-substitute`; halaman `/tentor/izin/{id}/calon`.
- **Test:** 10 test baru; suite 1235 lulus; Pint bersih.

### TT3.3 — Tanggapan permintaan menjadi pengganti (2026-12-13)
- **Branch:** feat/TT3.3-tanggapan-pengganti
- **Cakupan:** TN-12. Domain `SubstituteInbox`; `SubstituteRequests::withdrawAccepted` dan `declineConflicting`; notifikasi permintaan memuat sekolah, kelompok, jam, perkiraan transport; migration `substitute_request_items.withdrawn_at`; API `/api/v1/tentor/substitute-requests`; halaman `/tentor/permintaan-pengganti`.
- **Test:** 10 test baru; suite 1248 lulus (satu kali jalan penuh sempat 1 gagal tak teridentifikasi, jalan ulang hijau); Pint bersih.

### TT3.4 — Riwayat izin dan penggantian (2026-12-13)
- **Branch:** feat/TT3.4-riwayat-izin
- **Cakupan:** TN-13. Domain `LeaveHistory`; `GET /api/v1/tentor/leave-history`; halaman `/tentor/izin/riwayat` (izin saya, digantikan, menggantikan); notifikasi ke pemohon saat calon bersedia/menolak/kedaluwarsa dan saat kasus diteruskan ke Owner serta hasil keputusannya.
- **Test:** 5 test baru; suite 1254 lulus; Pint bersih.

### TT4.1 — Dokumen administrasi Tentor (2026-12-13)
- **Branch:** feat/TT4.1-dokumen-administrasi
- **Cakupan:** TN-05. Domain `TutorDocuments`; `GET /api/v1/tentor/document-obligations`, `POST …/{id}/submissions`; halaman `/tentor/dokumen`; status baru `SubmissionStatus::Superseded` (versi lama yang belum diperiksa tidak masuk antrean AD-12).
- **Test:** 8 test baru; 1 test AD-12 disesuaikan (v1 kini `superseded`); suite 1264 lulus; Pint bersih.

### TT4.2 — Lampiran kurikulum sekolah (2026-12-13)
- **Branch:** feat/TT4.2-lampiran-kurikulum
- **Cakupan:** TN-04 dan AC-AD-03.6. Tabel `curriculum_attachments`; domain `CurriculumAttachments`; `GET/POST /api/v1/tentor/curriculum-attachments`; halaman `/tentor/kurikulum`; tautan "Kurikulum vN" di pemantauan target Admin.
- **Test:** 7 test baru; suite 1273 lulus; Pint bersih.

### TT4.3 — Rekap administrasi pribadi (2026-12-13)
- **Branch:** feat/TT4.3-rekap-administrasi
- **Cakupan:** TN-08. Domain `TutorRecap`; `GET /api/v1/tentor/recap`; halaman `/tentor/rekap` (dari Akun). Grup 4 (administrasi) tuntas.
- **Test:** 6 test baru; suite 1321 lulus; Pint bersih. Suite 1280 lulus; Pint bersih.

### TT5.1 — Slip dan status pembayaran honorarium (2026-12-13)
- **Branch:** feat/TT5.1-slip-honorarium
- **Cakupan:** TN-17. Kolom `payroll_slips.receipt_confirmed_at`; domain `TutorPayslips`; `GET /api/v1/tentor/payroll-slips`, `…/{id}`, `…/{id}/download`, `POST …/{id}/confirm-receipt`; halaman `/tentor/honorarium`.
- **Test:** 6 test baru; suite 1287 lulus; Pint bersih.

### TT5.2 — Sanggahan honorarium (2026-12-13)
- **Branch:** feat/TT5.2-sanggahan-honorarium
- **Cakupan:** TN-16. Status sanggahan baru Ditarik Tentor + kolom `payroll_objections.withdrawn_at`; `PayrollObjections::withdraw`; `GET /api/v1/tentor/objections`, `POST …/payroll-slips/{id}/objections`, `…/objections/{id}/withdraw|info`; bagian Sanggahan di `/tentor/honorarium/{id}`. Pengajuan sanggahan kini masuk audit.
- **Test:** 7 test baru; satu asersi audit di `PayrollObjectionTest` disesuaikan (2 → 3); suite 1295 lulus; Pint bersih.

### TT5.3 — Kendala perangkat oleh Tentor (2026-12-13)
- **Branch:** feat/TT5.3-kendala-perangkat
- **Cakupan:** TN-18. Kolom `device_reference_items.is_damage` (Admin mengubah di Pengaturan); `DeviceIssues::report` hanya menandai Rusak untuk kategori kerusakan (juga berlaku untuk Kurir); `TutorDevices`; `GET /api/v1/tentor/devices/lookup`, `GET|POST /api/v1/tentor/device-issue-reports`; halaman `/tentor/kendala-perangkat` (ketik kode aset / pindai `BarcodeDetector`, antrean offline localStorage).
- **Test:** 7 test baru; suite 1302 lulus; Pint bersih. **Seluruh 19 task irisan Tentor (TT0.1–TT5.3) selesai.**

### TO3a — Keputusan pengadaan aset Owner (2026-12-14)
- **Branch:** feat/TO3a-pengadaan-aset
- **Cakupan:** OW-09. Migrasi `2026_12_18_000013` (`decided_by`, `reminded_at`, `specification`, `estimated_budget`, `devices.procurement_request_item_id`); domain `ProcurementDecisions` (setujui, tolak final, batalkan keputusan, status penerimaan, pengingat); `GET /api/v1/owner/procurement-requests`, `…/{id}`, `POST …/approve|reject|revoke`, unduh lampiran; halaman `/owner/pengadaan`; Admin memilih pengajuan asal saat mendaftarkan perangkat; pengingat terjadwal per jam.
- **Test:** 13 test baru; suite 1315 lulus; Pint bersih.

### TO3b — Buka kembali laporan Pertemuan (2026-12-14)
- **Branch:** feat/TO3b-buka-kembali-laporan
- **Cakupan:** OW-06. Migrasi `2026_12_18_000014` (`reopened_from_id`, `reopened_by`, `reopened_at`, `reopen_reason`); domain `MeetingReportReopening` (versi baru Perlu Perbaikan, versi lama tetap); `GET /api/v1/owner/meeting-reports`, `…/{id}`, `POST …/reopen`; halaman `/owner/pembelajaran` (menu Pembelajaran aktif); alasan tampil sebagai catatan di formulir laporan Tentor; notifikasi `meeting_report.reopened` ke tentor dan Admin.
- **Test:** 6 test baru; suite 1321 lulus; Pint bersih.

### TO3c — Izin mendesak dan eskalasi tanpa pengganti (2026-12-14)
- **Branch:** feat/TO3c-izin-mendesak
- **Cakupan:** OW-04 dan OW-05. Tanpa migrasi. Domain `OwnerLeaveDecisions` (memakai `Replacements` dan `NoSubstitute`); `GET /api/v1/owner/urgent-leaves`, `POST …/{id}/approve|reject`, `GET /api/v1/owner/escalations`, `POST …/{id}/decide`; halaman `/owner/eskalasi` (tab Izin mendesak dan Tanpa pengganti, menu Eskalasi & Izin Mendesak aktif); notifikasi `replacement.owner_processed` ke Admin.
- **Test:** 10 test baru; suite 1331 lulus; Pint bersih.

### TKR0 — Layout dan akun Kurir (2026-12-16)
- **Branch:** feat/TKR0-layout-akun-kurir
- **Cakupan:** KR-06.1, KR-06.3. Tanpa migrasi. Layout bersama peran lapangan `x-layouts.lapangan` (dipakai ulang Teknisi), controller `Lapangan\\AkunController`/`BerandaController`, halaman `/kurir`, `/kurir/akun`, `/kurir/notifikasi`, tautan notifikasi Kurir di `TentorNotificationLinks`, ikon baru.
- **Test:** 12 test baru; suite 1359 lulus (1 test lama disesuaikan); Pint bersih.

### TKR1 — QR profil perangkat dan pemindai (2026-12-16)
- **Branch:** feat/TKR1-qr-profil-perangkat
- **Cakupan:** Isi QR kini tautan `/p/{kode aset}` (dulu hanya kode). Halaman profil perangkat `/p/{kode}` (data aset, kendala terbuka, riwayat transaksi: serah terima, laporan kerusakan, tiket perbaikan) dengan cakupan per peran; pemindai `/kurir/pindai` (kamera BarcodeDetector + input kode). Tanpa migrasi.
- **Test:** 7 tes baru; suite 1366 lulus; Pint bersih.

### TKR2 — Daftar dan rincian tugas Kurir (2026-12-16)
- **Branch:** feat/TKR2-tugas-kurir
- **Cakupan:** KR-01, KR-06.2. Tanpa migrasi. Domain `CourierTasks` (baca), `DistributionAssignmentPolicy`, halaman `/kurir/tugas` (tab status), `/kurir/tugas/{id}` (banner jadwal berubah, unit, peta, kontak Admin), `/kurir/riwayat`; `GET /api/v1/courier/assignments[/{id}]`; Kurir kini diberi notifikasi saat jadwal Pertemuan berubah; tautan notifikasi `distribution.*` membuka rincian tugas.
- **Test:** 11 tes baru (`tests/Feature/Kurir/KurirTaskTest.php`); suite 1380 lulus; Pint bersih.

### TKR3 — Serah terima pengantaran (2026-12-16)
- **Branch:** feat/TKR3-serah-terima-pengantaran
- **Cakupan:** KR-02. Migrasi `handover_records` (juga mencatat upaya ditolak), `LocationCheck` bersama di `app/Domain/Shared`, `Handovers::checkScan/confirmDelivery` (idempoten per `client_token`, kunci baris perangkat), layar `/kurir/tugas/{id}/serah-terima` + API `/courier/assignments/{id}/scans|deliveries`.
- **Test:** 11 tes baru (KurirHandoverTest).

### TKR4 — Laporan kendala Kurir (2026-12-16)
- **Branch:** feat/TKR4-laporan-kendala
- **Cakupan:** KR-04. Memakai ulang `DeviceIssues::report` (AD-33), ditambah kolom `client_token`, `client_created_at`, `distribution_assignment_unit_id`; API `GET/POST /api/v1/courier/device-issues`; halaman `/kurir/laporan-kendala`; antrean luring IndexedDB.
- **Test:** 9 tes baru (KurirIssueReportTest).

### TKR5 — Serah terima penjemputan Kurir (2026-12-16)
- **Branch:** feat/TKR5-serah-terima-penjemputan
- **Cakupan:** KR-03. `Handovers::checkScan` (cabang penjemputan), `confirmPickup`, `markNotFound`, `finishPickup`; kolom `devices.arrived_at_office_at`; layar `/kurir/tugas/{id}/penjemputan`; API `/courier/assignments/{id}/pickups|items/{item}/not-found|finish`; tombol Laporkan kendala per unit (menutup AC-KR-04.3).
- **Test:** 9 tes baru (KurirPickupTest); satu tes KR-02 disesuaikan (pemindaian dipakai bersama).

### TKR6 — Konsolidasi Kurir (2026-12-16)
- **Branch:** feat/TKR6-konsolidasi-kurir
- **Cakupan:** matriks akses seluruh rute Kurir (web + API, diambil dari daftar rute), `AuthorizesOwnAssignment` pada FormRequest (Kurir lain 403 sebelum validasi), `KurirDemoSeeder` (tugas contoh untuk krr001), daftar uji lapangan manual `docs/tasks/kurir/UJI-LAPANGAN.md`.
- **Test:** 5 tes baru (KurirAccessMatrixTest).

### TTK0 — Layout, akun, notifikasi, dan profil perangkat Teknisi (2026-12-16)
- **Branch:** feat/TTK0-layout-akun-teknisi
- **Cakupan:** TK-04. Rute `/teknisi` (beranda, akun, notifikasi, pindai) memakai ulang controller dan layout Lapangan; `Recipients::technicians()`; notifikasi `repair_ticket.created|device_arrived|unrepairable_decided`; tautan notifikasi Teknisi; perbaikan galat 500 pada profil perangkat (relasi `DeviceIssueReportEvent::user()` tidak ada) yang menimpa semua peran bila perangkat punya riwayat laporan.
- **Test:** 7 tes baru (TeknisiAccountTest).

### TTK1 — Daftar dan rincian tiket perbaikan Teknisi (2026-12-19)
- **Branch:** feat/TTK1-tiket-teknisi
- **Cakupan:** TK-01. `/teknisi/tiket` (filter status/tanggal/perangkat, bawaan tiket aktif) dan `/teknisi/tiket/{id}` (perangkat, laporan, foto, pelapor, lokasi, riwayat status, perbaikan sebelumnya, keterangan menunggu dijemput Kurir); API `GET /api/v1/technician/tickets`, `/{id}`, `/{id}/photo`; tabel `repair_ticket_status_changes` (diisi saat tiket dibuka, diajukan, disetujui; tiket lama di-backfill). Hanya baca.
- **Test:** 11 tes baru (TeknisiTicketTest). Suite penuh 1432 lulus.

### TTK2 — Penanganan perbaikan oleh Teknisi (2026-12-19)
- **Branch:** feat/TTK2-penanganan-perbaikan
- **Cakupan:** TK-02. Mulai dikerjakan (Dibuka → Dikerjakan, ditolak `DEVICE_NOT_AT_OFFICE` bila perangkat di sekolah), tindakan perbaikan bertanggal, suku cadang, tanggal mulai/selesai, biaya (rupiah bulat); `arrived_at_office_at` otomatis (saat tiket dibentuk atau saat Kurir menjemput) dan lama penanganan dihitung; satu tiket aktif per perangkat (`active_device_id` unik); audit `repair_ticket.started|updated`; notifikasi `repair_ticket.in_progress` ke Admin. Halaman `/teknisi/tiket/{id}` + API `/api/v1/technician/tickets/{id}/start|actions|parts` dan `PUT`.
- **Test:** 16 tes baru (TeknisiHandlingTest). Suite penuh 1446 lulus, 1 gagal acak di CalendarTest (tabrakan data factory, lulus bila dijalankan sendiri).

### TTK3 — Penyelesaian perbaikan oleh Teknisi (2026-12-19)
- **Branch:** feat/TTK3-penyelesaian-perbaikan
- **Cakupan:** TK-03. Selesaikan perbaikan (perangkat → Tersedia, laporan → Ditutup, notifikasi Admin dan pelapor, lama penanganan disimpan, ditolak bila perangkat di sekolah atau tindakan/tanggal selesai belum ada); ajukan Tidak Dapat Diperbaiki dengan alasan (menunggu konfirmasi Admin); tiket tutup terkunci. Dialog konfirmasi di `/teknisi/tiket/{id}`; API `POST /api/v1/technician/tickets/{id}/complete|unrepairable`. Migrasi `closed_at`, `handling_days`.
- **Test:** 11 tes baru (TeknisiCompletionTest). Suite penuh 1458 lulus (10989 assertions).

### TTK4 — Konsolidasi irisan Teknisi (2026-12-19)
- **Branch:** feat/TTK4-konsolidasi-teknisi
- **Cakupan:** matriks akses seluruh rute Teknisi diambil dari daftar rute (17 web + 11 API; tamu 401/login, peran lain 403, token Sanctum peran lain 403, tiket tidak berubah); uji mesin status tiket (INT-10, REL-08): 5 status × 7 aksi, jalur Selesai dan Tidak Dapat Diperbaiki, invarian `active_device_id` dan status perangkat, penyelesaian ganda dari salinan basi; `TeknisiDemoSeeder` (lima tiket) dan `docs/tasks/teknisi/UJI-LAPANGAN.md`.
- **Test:** 48 tes baru (TeknisiAccessMatrixTest 7, TeknisiTicketStateMachineTest 40, TeknisiDemoSeederTest 1). Irisan Teknisi TTK0–TTK4 selesai.

### REV-3 — Tambah Keyboard Eksternal ke jenis perangkat bawaan (2026-12-26)
- **Branch:** fix/revisi-hasil-uji
- **Cakupan:** Tambah 'Keyboard Eksternal' ke daftar jenis perangkat bawaan di `DeviceTypeSeeder` (setelah Mouse). Seeder tetap idempoten dan tidak menduplikasi jenis yang sudah ada.
- **Test:** REV-3 di `DeviceInventoryTest`: keempat jenis (Laptop, Charger, Mouse, Keyboard Eksternal) tersedia di dropdown, dan perangkat dari ketiga jenis tambahan bisa didaftarkan.
- **File diubah:** `database/seeders/DeviceTypeSeeder.php` (tambah 'Keyboard Eksternal'), `tests/Feature/Admin/DeviceInventoryTest.php` (update test REV-3).
- **Hasil:** Test 17 lulus, Pint OK. Seeder dijalankan di `db_edukom_demo` (4 jenis aktif: Laptop, Charger, Mouse, Keyboard Eksternal).

### REV-KR02 — Serah terima pengantaran tanpa penerima (2026-12-29)
- **Cakupan:** keputusan pemilik modul Kurir: nama dan jabatan penerima dihapus; bukti cukup foto kamera. Judul langkah menjadi "2. Foto hasil pemasangan". Pindai, kode manual, foto wajib, cek area sekolah, token idempoten, dan tugas selesai otomatis tidak berubah.
- **File diubah:** `resources/views/kurir/serah-terima.blade.php`, `app/Http/Requests/Courier/DeliveryRequest.php`, `app/Http/Controllers/Api/V1/CourierHandoverController.php`, `app/Domain/Distribution/Handovers.php`, `tests/Feature/Kurir/KurirHandoverTest.php`, `docs/tasks/kurir/KR-02-serah-terima-pengantaran.md`, `docs/DECISIONS.md`, `docs/PROGRESS.md`.
- **Data:** kolom `recipient_name` dan `recipient_role` dibiarkan (nullable); tanpa migrasi.
