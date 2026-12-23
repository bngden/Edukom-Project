# Laporan Simulasi End-to-End Edukom (db_edukom_demo)

Dibuat oleh `php artisan --env=demo demo:full-flow --reset` (`app/Console/Commands/DemoFullFlow.php`).
Periode payroll yang disimulasikan: **November 2026** (1–30 Nov). Tidak ada password di dokumen ini; akun ada di `storage/app/demo-accounts.txt` (chmod 600, tidak di-commit).

## 0. Lingkungan
- Server demo: `http://43.173.19.98:8003` (`php artisan serve --env=demo`, DB `db_edukom_demo`, cookie `edukom_demo_session`). Server 8000/8001/8002 tetap memakai `db_edukom`.
- **Temuan penting**: `php artisan serve --env=demo` TIDAK meneruskan `DB_DATABASE`/`--env` ke proses `php -S`. Server pertama (APP_ENV=local) diam-diam membaca `db_edukom`. Terbukti: login `tnt001` gagal di 8003. Server dijalankan ulang dengan `APP_ENV=demo` sehingga `.env.demo` yang dimuat. Setelah itu login `tnt001` di 8003 -> 302 `/beranda`, `/tentor` 200; di 8002 akun yang sama -> kembali ke `/login`. Isolasi terbukti.
- **Efek samping yang harus diketahui**: saat uji awal, percobaan login `admin@edukom.test` ke 8002 (gagal berkali-kali, sebelum isolasi diperbaiki) membuat akun admin di `db_edukom` terkunci 15 menit (HTTP 423). Hanya penghitung gagal-login; tidak ada data diubah. Terkunci otomatis lepas dalam 15 menit.
- Reset data demo: `--reset` hanya menghapus baris (DELETE) di `db_edukom_demo` (tabel `audit_logs` dilewati karena trigger append-only). Untuk reset skema, jalankan manual padanan `migrate:fresh --seed` dengan `--env=demo`. Perintah ini tidak pernah mereset skema.
- Perintah menolak jalan bila `config('app.env')!='local'` atau DB bukan `db_edukom_demo`.

## 1. Ringkasan hasil per fase
| Fase | PASS | FAIL | GAP |
|---|---|---|---|
| 0 Persiapan | 2 | 0 | 0 |
| 1 Akun | 1 | 0 | 0 |
| 2 Master | 9 | 0 | 1 |
| 3 Jadwal | 13 | 5 | 1 |
| 4 Presensi | 19 | 0 | 0 |
| 5 Laporan | 80 | 0 | 1 |
| 6 Dokumen | 158 | 0 | 0 |
| 7 Inventaris | 11 | 0 | 1 |
| 8 Payroll | 32 | 0 | 0 |
| 9 HTTP smoke | 1 | 0 | 0 |

Jumlah data: users 10, schools 6, programs 3, tutors 6, students 150, schedules 6 (3 terbit), meetings 308 (published 149, cancelled 2, draft 157), attendances 129, corrections 5, meeting_reports 62, document_obligations 90, document_submissions 78, devices 18, distribution_assignments 2, repair_tickets 5, payroll_lines 157, payroll_slips 5, payroll_payments 5, payroll_objections 2.

## 2. Temuan per fase
### Fase 1–2 (Akun, Master)
- PASS: akun Owner/Admin/Kurir/Teknisi, 6 tentor via `Tutors::create`, ketersediaan, 35 jarak tentor-sekolah (1 sengaja kosong), 6 sekolah + libur/tanggal non-efektif, 150 siswa via `StudentEnrollments::enroll`.
- GAP (minor): impor CSV siswa (`StudentImport::run`) tidak diuji; butuh `UploadedFile`. Saran: tambah test/CLI untuk impor.
- GAP (minor): `document_types` hanya diisi di dalam migrasi `2026_12_14_000001`, bukan di seeder; `--reset` menghapusnya, sehingga command memulihkan salinannya. Saran: pindahkan ke `DocumentTypeSeeder` yang dipanggil `DatabaseSeeder`.
- GAP (minor): `KurirDemoSeeder`/`TeknisiDemoSeeder` mengecek `APP_ENV=local` (bukan `app()->environment`), gagal diam-diam dengan `--env=demo`. Dipaksa lewat `app()['env']='local'` di command.

### Fase 3 Jadwal
- PASS: 6 jadwal, kelompok, kesepakatan, rencana sesi; 3 sekolah (Depok 52, Kalasan 51, Banguntapan 48 pertemuan) terbit; 121 pertemuan terbit pada November.
- GAP (major untuk migrasi/demo): `Schedules::datesFor` membuang tanggal lampau; tidak ada jalur resmi memasukkan pertemuan lampau. Dimundurkan lewat `Carbon::setTestNow` (hanya di dalam command).
- FAIL (minor, kualitas data demo): SD Negeri Ngaglik 1 (11), SD Muhammadiyah Wirobrajan (11), SD Tarakanita Gamping (42) tetap "Tidak Lolos" saat `Schedules::complete` (`SCHEDULE_HAS_FAILED_MEETINGS`). Penyebab dari diagnosis: bentrok tentor lintas sekolah (`tutor_conflict`) dan jeda < 30 menit (`gap`); penunjukan tentor dilakukan per baris tanpa pencarian global. Jadwal tetap draft (157 pertemuan draft). Saran: penyusun jadwal otomatis lintas sekolah atau pesan yang menunjuk pertemuan penyebab; di demo, atur jam sekolah/tentor lebih longgar.
- FAIL (info, bukan bug): jadwal ulang pertemuan ditolak karena bentrok tentor/jeda 30 menit; pembatalan pertemuan lampau diterima (2 dibatalkan, alasan sekolah dan Edukom). Perilaku sesuai aturan.

### Fase 4 Presensi — PASS
Check-in (tepat waktu 45, terlambat 3, di luar radius 2, tidak hadir 3, tanpa check-out 3, ditolak 2), 5 koreksi (3 diterima dengan jam pulang, 1 lokasi diterima membuat presensi valid, 1 ditolak), klarifikasi keterlambatan 3 (2 valid, 1 invalid), pengesahan otomatis memvalidasi 45.

### Fase 5 Laporan — PASS
51 laporan terlaksana + 3 tidak terlaksana; disetujui 46, ditolak 8 lalu direvisi tentor. 3 kegiatan penilaian, nilai pada 4 pertemuan. GAP (minor): pembukaan kembali laporan terverifikasi (khusus Owner) belum diuji.

### Fase 6 Dokumen — PASS
90 kewajiban, 78 unggahan, diterima 69, ditolak 9 (alasan wajib terisi).

### Fase 7 Inventaris
- PASS: KurirDemoSeeder (2 tugas: antar+jemput), Kurir mulai/scan 4 perangkat/selesai, TeknisiDemoSeeder (5 tiket), tiket #8 diselesaikan (lewat `addAction` + `update(finished_at)` + `complete`), 6 unit Charger/Mouse.
- GAP (minor): tidak ada seeder untuk unit Charger/Mouse; dibuat langsung via `Devices::create`.
- Catatan UX (minor): `RepairTickets::complete` menolak dengan "Isi tanggal selesai" bila `finished_at` kosong, padahal menyelesaikan tiket bisa mengisinya otomatis.

### Fase 8 Payroll — semua langkah PASS
Periode November ditutup (tanpa penghalang), perubahan presensi pada periode tertutup ditolak, honorarium dihitung (157 baris, 6 tentor, tanpa jarak kosong), penyesuaian +50.000 (tnt001) dan -20.000 (tnt002), penyesuaian yang membuat total negatif ditolak, diajukan ke Owner, Owner menolak (alasan) lalu Admin hitung ulang dan ajukan lagi, Owner menyetujui 5 dari 6 tentor, persetujuan tnt005 dibatalkan, 5 slip terbit, tanggal pembayaran direncanakan, bayar tunai tnt001, transfer massal tnt002 & tnt003, bayar sebagian tnt004 lalu void lalu bayar penuh, bayar tentor belum disetujui ditolak, pembatalan persetujuan tentor yang sudah dibayar ditolak, tnt001 konfirmasi terima, tnt002 sanggahan (jumlah sesi) -> info tambahan -> Admin terima (+20.000) -> Owner setuju, tnt003 sanggahan (tarif) ditolak Admin, buka kembali periode setelah persetujuan Owner ditolak ("Periode tidak dapat dibuka kembali karena Owner sudah menyetujui honorarium").
- Catatan (minor): status periode berakhir `partially_approved`, periode tidak bisa dibuka kembali setelah Owner setuju (sesuai aturan; perlu dikonfirmasi apakah sengaja tidak ada jalur koreksi pasca-persetujuan selain sanggahan).

#### Rekonsiliasi manual (2 tentor, run terakhir)
Rumus dari tarif aplikasi: honor kehadiran + honor mengajar per sesi sah = 10.000 + 10.000 = Rp20.000/sesi; transport per kunjungan berdasarkan tingkat jarak; bonus dokumen; penyesuaian.
| Tentor | Sesi sah | Kehadiran | Mengajar | Transport | Bonus | Penyesuaian | Manual | Aplikasi | Selisih |
|---|---|---|---|---|---|---|---|---|---|
| TNT-001 | 11 | 110.000 | 110.000 | 130.000 | 40.000 | 50.000 | 440.000 | 440.000 | 0 |
| TNT-004 | 10 | 100.000 | 100.000 | 135.000 | 0 | 0 | 335.000 | 335.000 | 0 |
Tidak ada selisih. (Bonus bervariasi antar run karena kelengkapan dokumen yang diterima acak.) Catatan: hitung manual memakai kelas tarif yang sama (`HonorRates`), jadi uji ini memverifikasi penjumlahan dan pemilihan tingkat jarak, bukan kebenaran nominal tarif terhadap SRS.

## 3. Yang diklik di port 8003 (login dengan akun di demo-accounts.txt)
- Admin: `/admin/jadwal` (jadwal & status draft), `/admin/presensi`, `/admin/koreksi-presensi`, `/admin/verifikasi-laporan`, `/admin/honorarium?month=2026-11` (hasil hitung, penyesuaian), `/admin/honorarium/slip?month=2026-11`, `/admin/pembayaran?month=2026-11`, `/admin/periode-rekap?month=2026-11`.
- Owner: `/owner/honorarium` lalu `/owner/honorarium/2026-11` (status, persetujuan per tentor, sanggahan).
- Tentor (tnt001..006): `/tentor`, `/tentor/presensi`, `/tentor/honorarium` (slip, konfirmasi terima, sanggahan), `/tentor/dokumen`, `/tentor/rekap`.
- Kurir (krr001): tugas pengantaran/jemput. Teknisi (tkn001): daftar tiket perbaikan (5 tiket).

## 4. Masalah teratas
1. (major, operasional) `artisan serve --env=demo` tidak mengisolasi DB; wajib `APP_ENV=demo` di lingkungan proses.
2. (major) Tidak ada jalur resmi untuk data pertemuan lampau (migrasi/penyusunan mundur).
3. (minor) 3 dari 6 jadwal demo tidak terbit karena bentrok tentor/jeda 30 menit; pesan "N Pertemuan masih Tidak Lolos" tidak menyebut penyebab.
4. (minor) Seeder lama bergantung `APP_ENV=local`; `document_types` hanya di migrasi.
5. (minor) Impor CSV siswa dan pembukaan kembali laporan terverifikasi belum teruji.

## 5. Asumsi
- Bulan payroll = bulan kalender sebelumnya (November 2026). Jam sistem hanya dimundurkan di dalam proses command.
- Tarif/komponen memakai seeder bawaan (HonorComponentSeeder, PolicyParameterSeeder).
- Tidak ada commit/push, tidak ada perubahan `.env` utama, docs/srs, DECISIONS.md, CLAUDE.md, atau migrasi lama.
