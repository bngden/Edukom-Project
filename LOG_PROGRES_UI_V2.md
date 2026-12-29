
## Batch 3, Kelompok + Kesepakatan & Kalender
- Branch: feat/ui-admin-v2-batch3, commit 0991ced
- File: resources/views/admin/kelompok.blade.php, admin/kesepakatan-kalender.blade.php, admin/partials/agreement-dialog.blade.php, tests/Feature/Admin/GroupTest.php, CalendarTest.php
- Tes: npm run build OK; pest penuh 1544 lulus. pint --test gagal pada 9 file lama (app/ & tests lain, bukan file batch ini).
- Perubahan tes: GroupTest "Kapasitas C = min(8 × 2, 15)" -> "Kapasitas" + "15 siswa" (rumus dihapus, ringkasan baru ikut desain). CalendarTest "Ubah (catat versi baru)" -> "Ubah kesepakatan" (tombol jadi "Ubah" sesuai desain; judul dialog dipakai).
- Gap: belum diverifikasi browser; seret-dan-lepas tidak ada backend.

## Batch 4 Jadwal
- branch feat/ui-admin-v2-batch4, commit e15b448; file: admin/jadwal, partials/publish-preview, partials/published-meetings. Tes penuh 1544 lulus (1 tes disesuaikan: kelas warna Sudah Mengisi dikembalikan ke success/danger). Belum diverifikasi visual.

## Batch 5 Kesiapan
- branch feat/ui-admin-v2-batch5, commit c986d6e; file: admin/kesiapan-operasional. Tes penuh 1544 lulus, tanpa ubah tes. Kalimat pengantar atas dihapus; kolom Laptop memakai alokasi/kebutuhan dari data lama. Kendala nonperangkat kini tabel (desain: halaman_kendala_nonperangkat), belum diverifikasi visual.

## Batch 6 Verifikasi (d874813)
- verifikasi-dokumen, verifikasi-laporan: tabel + dialog Periksa/Catat tidak terlaksana; 141 tes terkait lulus.

## Batch 7 Dokumen (824d119)
- kewajiban-dokumen (tab Kewajiban/Jenis, dialog Ubah/Batalkan), kelengkapan-administrasi (dialog Koreksi), kegiatan-penilaian (dialog Tambah/Ubah).
- Tes disesuaikan: AssessmentActivityTest bg-success-bg -> text-success (alert admin v2), data-edit-toggle -> ubah-kegiatan- (Ubah kini dialog). Pest penuh 1543 lulus + 1 flaky Enrollment (UniqueConstraint; lulus bila dijalankan ulang). Belum diverifikasi visual.

## Batch 8 Izin (a58ba2d)
- rekap-izin, pengesahan-pengganti (tabel + dialog Tetapkan/Tolak/Batalkan, form massal dipertahankan), tanpa-pengganti (tab + dialog Teruskan/Catat). Tes tidak diubah; 206 tes terkait lulus. Belum diverifikasi visual.

## Batch 9 Presensi (a2f4435)
- presensi, presensi-detail, koreksi-presensi, koreksi-presensi-detail. Penetapan massal kini dialog "Putuskan"; kolom Penanda berupa teks.
- Tes diubah: AttendanceDailyTest:92 assertSee Percobaan -> Lihat (tombol aksi baris berlabel Lihat sesuai desain). 90 tes terkait lulus.

## Batch 10 Honorarium (8d5d6b8)
- honorarium, honorarium-detail (dialog Isi jarak/Tambah penyesuaian), honorarium-slip, periode-rekap (dialog Tutup/Buka), sanggahan(+detail), pembayaran (dialog transfer massal, pembayaran, batalkan). Tes tidak diubah; pest penuh 1544 lulus.

## Batch 11 Inventaris & Kendala Perangkat
- Branch feat/ui-admin-v2-batch11. Ditulis ulang: inventaris, laporan-kendala, laporan-kendala-detail, distribusi, distribusi-buat, distribusi-detail, pengadaan. tindak-lanjut sudah v2; inventaris-label halaman cetak (tidak diubah).
- Pest penuh 1544 lulus; tes tidak diubah. Belum diverifikasi browser.
- Gap: bar "N dipilih" tidak ada (tombol Cetak label terpilih tetap); detail pengadaan/kendala nonperangkat belum ada halaman sendiri.

## Batch 12 (feat/ui-admin-v2-batch12)
- honorarium-slip (susulan B10; klaim B10 sebelumnya keliru), laporan-ekspor, pengaturan, akun-pengguna, partials/settings-nav. Pest filter 284 lulus.
- Belum: beranda, laporan-cetak, riwayat, kebijakan (parameter/komponen).
- B12b: riwayat, kebijakan/{parameter,komponen,*-detail}. Tes diubah: PolicyReviewTest:55 hapus assertSee("hanya dapat diubah oleh Owner") (kalimat tidak ada di desain). Pest penuh 1543 lulus + 1 itu; setelah penyesuaian filter 99 lulus. beranda sudah v2; laporan-cetak masuk batch template cetak.
- Sidebar/drawer Admin v2: layouts/admin.blade.php, components/brand-reverse.blade.php (baru), icons grid_view+folder_open (baru), app.css (.nav-item khusus #admin-sidebar). AdminMenu/routes tidak diubah. Pest filter 105 lulus. Belum dicek browser.
- Sidebar desktop dirapikan: margin 16px sama untuk logo/tombol/grup/footer, submenu padding-kiri 36px (menjorok dari grup), rail tablet tidak berubah.
- Menu Presensi digabung (opsi A): AdminMenu hapus presensi-harian & validasi-presensi, slug "presensi" (AD-20, AD-22). Tes diubah: AdminPagesTest (dataset halaman kerangka kosong -> loop).
- Honorarium: rincian komponen jadi daftar 3 kolom (nama, jumlah sesi, nominal rata kanan); kolom angka rata kanan via x-admin.table :right; HP: blok komponen ber-garis bawah, Peringatan kosong disembunyikan.

## Maps Geoapify (branch feat/maps-geoapify)
- B1 fondasi: config services.geoapify (key dari env GEOAPIFY_API_KEY, .env.example kosong), tile Geoapify dengan fallback OSM bila key kosong, atribusi Geoapify + OSM.
- B2 proxy backend: GET /geo/cari, /geo/alamat, /geo/rute (auth, throttle 30/mnt, cache; koordinat dinormalkan ke lat/lng dari [lon, lat]). Diverifikasi ke API nyata.
- B3 Admin: pencarian alamat (debounce 450 ms, min 3 huruf) dan "Lokasi saya" di pemilih lokasi sekolah.
- B4 peta tampilan titik sekolah + radius di presensi Tentor dan serah terima/penjemputan Kurir (tanpa biaya API selain tile).
- Catatan: 3 tes ReportExportTest gagal juga pada b9927f4 karena .env memakai QUEUE_CONNECTION=database (bukan dari maps). Pest lain 1536 lulus.
- Belum: HTTPS untuk geolocation di HP, B5 jarak jalan KU-01 dan rute Kurir, batasi key di dashboard Geoapify.
- B3b peta domisili Tentor: partial admin/tentor/_location dipakai form tambah (index) dan ubah (show). Pemilih peta yang sama dengan Sekolah (radius opsional); cari alamat atau klik peta mengisi lintang, bujur, dan alamat (reverse geocode hanya bila alamat masih kosong).
- Laporan cetak (dasar, semua jenis): admin/laporan-cetak.blade.php ditulis ulang: kop CV. Edukom Jaya Abadi (logo kiri, alamat kanan, garis #1E2A78), tabel bernomor, thead berulang, break-inside: avoid, print-color-adjust: exact, @page A4 (lanskap bila kolom > 6), halaman X dari Y, blok tanda tangan. PDF template 11 halaman TIDAK ditemukan di server; desain mengikuti token v2 dan Stitch cetak absen. Perlu dicocokkan dengan PDF.
- Laporan cetak v2 (disesuaikan PDF template): kop logo kiri + alamat/WhatsApp kanan, garis indigo; judul kiri; keterangan label-nilai (Sekolah/Tahun ajaran dinaikkan dari kolom bila seragam); tabel tanpa garis vertikal, thead berulang; baris Jumlah di akhir; footer @page 'Dicetak oleh …' kiri + 'Halaman X dari Y' kanan; tanda tangan untuk Jadwal Mengajar Resmi dan Kelengkapan Dokumen. Belum ada template khusus (kolom bulan Absen, Nilai, Portofolio gambar, Slip, Rekap Presensi/Pembayaran): datanya belum dihasilkan ReportCatalog (kebutuhan backend, lihat CATATAN_DESAIN_V2).
- Cetak Rekap Pembayaran Honorarium (admin/pembayaran, tombol "Cetak rekap") dan Slip Honorarium (tentor/honorarium-slip, tombol Cetak lama) mengikuti template PDF lewat komponen x-cetak.kop (hanya tampil saat print, layar tidak berubah). Tanpa perubahan backend. Slip: kolom Tanggal/Komponen/Sekolah/Jumlah dari data slip; kolom jumlah kunjungan per baris dari template tidak ada di data slip (kebutuhan backend).
- Jenis laporan baru di ReportCatalog (izin user, tanpa migrasi): student_attendance (Rekap Absen Siswa, dari snapshot laporan pertemuan terkirim, per tanggal, S/I/A), scores (Rekap Nilai Siswa, dari assessment_entries berskor, rata-rata), tutor_presence (Rekap Presensi Tentor dari attendances). Cetak padat otomatis bila kolom > 12. Belum ada: kolom nilai terpisah (UH/Praktek/UTS/PAS, hanya nama kegiatan penilaian), nilai huruf, Portofolio Siswa (portfolio_path kosong di demo), data Kepala Sekolah/Pimpinan untuk tanda tangan.

## Portal Owner v2 — Fase 1 (audit & planning), branch feat/ui-owner-v2
Peta (Graphify tidak memuat node Blade, jadi dipetakan dari routes/web.php:118+ dan `view('owner.…')` di app/Http/Controllers/Web/Owner): 23 view memakai `x-layouts.owner`; 3 partial (`_scheduled-change`, `_retention-summary`, `_version-history`) + `parameter/_value-input`. Komponen bersama yang dipakai Owner hanya `x-chip` (45), `x-icon`, `x-alert` (23), kelas `.btn/.field/.link`; belum satu pun `x-admin.*`. JS/hook kritis: `data-dialog-open/-close`, `commandfor/command` (alasan-penolakan, honorarium/show, komponen-honor/index, pengadaan/show, pembelajaran/show), skrip inline `aset/index` (getElementById), `data-popover`, `data-drawer-toggle/-close`, `#owner-sidebar` (scrollIntoView di app.js).
Selisih utama vs Admin v2: sidebar Owner memakai tab cekung `.nav-item` (bukan kotak krem datar), logo `x-brand` bukan `x-brand-reverse`, tanpa tombol X di drawer, footer profil kartu `bg-white/10` dua baris, tombol Keluar penuh lebar; HP tanpa navigasi bawah (Admin punya); isi halaman memakai `ul.divide-y` dan tabel mentah, bukan `x-admin.table/card/dialog/button/field/pager`.

| # | Modul | File Blade | Selisih vs Admin/Tentor v2 | Komponen dipakai | Hook kritis |
|---|---|---|---|---|---|
| 1 | Shell & navigasi | components/layouts/owner, app.css (blok #owner-sidebar) | sidebar, drawer, footer profil, logo reverse, bottom nav | x-brand-reverse, x-icon | data-drawer-*, data-popover, #owner-sidebar |
| 2 | Beranda | owner/beranda | grup 4 kartu akses, kartu bertajuk, kartu gelap pembersihan | x-admin.card, x-chip | — |
| 3 | Persetujuan | honorarium/{index,show,tutor}, penyesuaian/{index,show}, pengadaan/{index,show}, eskalasi/index | daftar & tabel mentah, tombol btn | x-admin.table/td/button/dialog/field/status | commandfor, data-dialog-* |
| 4 | Pemantauan | pembelajaran/*, aset/*, izin/index, pembayaran/index | tabel mentah, filter | x-admin.table/field/pager/button | skrip aset/index |
| 5 | Kebijakan | komponen-honor/*, parameter/*, alasan-penolakan, masa-simpan, _partial | form & dialog lama | x-admin.card/field/dialog/button | data-dialog-*, _value-input |
| 6 | Pengaturan & state | riwayat, _version-history, _scheduled-change, _retention-summary, x-alert → x-admin.alert | state kosong/pesan | x-admin.alert/table | — |
Tes yang mengunci teks Owner: tests/Feature/Web/OwnerPagesTest, OwnerPolicyPagesTest, tests/Feature/Owner/* (teks seperti "Perlu dikonfigurasi", "Perubahan terjadwal", "Setujui semua", "aria-current=\"page\"" dipertahankan).

### Portal Owner v2 — eksekusi (feat/ui-owner-v2)
| Batch | Isi | Commit |
|---|---|---|
| 1 Shell | sidebar, drawer (logo reverse, tombol X), footer profil 1 baris, navigasi bawah HP, bar merek HP | 4df7efb |
| 2 Beranda | x-admin.card, grid akses persetujuan, kartu pembersihan, header kartu wrap di HP | 66cd275 |
| 3 Semua modul | btn → tombol admin v2, x-alert → x-admin.alert, dialog (kartu 16px, lembar bawah di HP), tabel → x-admin.table/td (kartu per baris di HP) di honorarium/show+tutor, pembayaran, izin | 2e57e24 |
| 4 Poles | angka rata kanan, tab filter bisa digulir, kartu putih, shadow dihapus | f62d77e |
Uji: 21 halaman Owner di 390px, overflow horizontal 0 px; npm run build lolos; Pest 1540/1541 (1 gagal = flaky unique constraint di Enrollment, lulus 3× bila dijalankan sendiri); tak ada berkas app/routes/database/config di diff 7df87f4..HEAD.
Belum: tabel di aset/index, pembelajaran/*, pengadaan, penyesuaian, eskalasi, komponen-honor, riwayat masih berupa daftar `ul` (sudah putih/berbingkai, bukan x-admin.table). Belum diverifikasi di browser sungguhan: hover/focus/transisi dan dialog (hanya lewat Chromium headless statis + vision).

## Revisi alur v2 — Fase 0 & 1, branch feat/revisi-alur-v2 (dari feat/ui-owner-v2 @737ee7b)
Fase 0: REV-3 (kode aset per jenis) BELUM ada di branch v2 (hanya e23a97f dari cabang itu); digabung lokal a6e2fc3. Satu konflik (admin/pengaturan.blade.php) diselesaikan ke tampilan v2 + kolom/isian Awalan kode. Migration code_prefix dijalankan di db_edukom_demo setelah backup /root/backup-db/db_edukom_demo_20261229_222931_sebelum-REV3.sql.gz. edukom:ubah-kode-aset --dry-run: 0 dimigrasikan, 15 dilewati (semua jenis belum punya awalan, kode EDK-* lama tidak disentuh). Test REV-3 + Kurir 113 lulus. Perubahan belum-commit lama (owner/aset/index.blade.php, kelanjutan Owner v2) disimpan di `git stash` "wip-owner-aset-index", tidak dibuang. Commit lokal belum di-push: 42 (termasuk riwayat v2).
ZIP Stitch diekstrak ke /root/stitch-v2-terbaru (307 layar), skrip baca: /root/stitch-tools/ext.py.

| Batch | File utama | Jenis | Data ada | Data belum ada | Risiko |
|---|---|---|---|---|---|
| 1 Perbaikan kecil | components/layouts/admin, admin/{kesiapan-operasional,verifikasi-laporan,kewajiban-dokumen,kegiatan-penilaian,jadwal,kesepakatan-kalender}, x-admin.dialog/table/td | Tampilan | semua | - | rendah; tab Jam Sekolah paling depan menyentuh pilihan tab bawaan di view |
| 2 Jadwal terbit | admin/jadwal, JadwalController (data pertemuan sudah dikirim) | Tampilan | meetings, reschedule/cancel route | laptop/kurir (Batch 10) | sedang: kalender bulanan baru |
| 3 Bug unggah | Domain/Enrollment/StudentImport.php + test | Backend | - | - | rendah |
| 4 Ingat pilihan | middleware/helper baru + 5 controller | Backend | - | tabel/kolom preferensi: pakai session+users? lihat eksekusi | sedang |
| 5 Nama kelompok & laporan | model LearningGroup (aksesor label), ReportCatalog, laporan-ekspor, kesiapan, verifikasi | Backend kecil | kelas via GroupMembership | - | sedang: banyak tempat, tes memuat nama |
| 6 Tambah kesepakatan | admin/partials/agreement-dialog | Tampilan | kelompok Final | - | sedang |
| 7 Penilaian | assessment_* (activities, entries, changes) + migration baru | Backend+DB | entries per tentor, note, portofolio | nilai teori/praktik per minggu per modul, UTS/PAS, jenis kegiatan otomatis | TINGGI |
| 8 Menu Siswa Tentor | route/controller Tentor baru, layouts/tentor, 3+ view | Backend+Tampilan | enrollments, laporan pertemuan | rekap, portofolio per bulan | TINGGI |
| 9 Hitung usulan | Domain/Grouping/SessionPlans, GroupMath | Backend | school_computers boolean dari kerja sama | JUMLAH komputer sekolah TIDAK tersimpan (tidak ada kolom) | laporkan, jangan menebak |
| 10 Kurir di jadwal | distribution_*, Domain/Distribution, Scheduling | Backend+DB | DistributionAssignment, CourierTasks | penugasan per hari di jadwal | TINGGI |

### Batch 1 (6982c9f) dan Batch 2 — selesai, tes Admin 603 lulus
Batch 2: kalender bulanan (bulan ini; jika tidak ada pertemuan memakai bulan terdekat), tab Kalender/Daftar, dialog detail (jam, modul, tentor, status, jadwalkan ulang, batalkan), pola mingguan Senin–Sabtu tanpa tombol ubah tentor saat terbit. Laptop dan kurir menunggu Batch 10. Pertemuan yang sudah mulai tidak bisa diubah. Tes disesuaikan: bulan dibuka eksplisit (&bulan=2026-12).
Belum dicek di browser: kalender HP per minggu, sticky tombol dialog, scrollbar tab.

### Batch 3 (ed50378) dan Batch 4 — selesai
Batch 3: akar masalah terbukti (key "1" jadi int, in_array strict). Tes "1" dan "1A" gagal tanpa perbaikan, lulus dengan perbaikan.
Batch 4: middleware RememberAdminTerm (alias remember.term) di Kelompok, Kesepakatan & Kalender, Jadwal, Peserta & Kelas, Modul Siswa. Disimpan di cache (CACHE_STORE=database, Cache::forever) per pengguna, tanpa migration karena migration hanya boleh dari REV-3/Batch 7/Batch 10. Catatan: bila cache dibersihkan (cache:clear) pilihan hilang. Kesiapan Operasional tidak dipasangi.

### Batch 5 — selesai, test penuh 1563 lulus
LearningGroup::label() ("Kelompok A (5A)", gabungan "(4A, 4B)"; kelas dari anggota aktif pada tahun ajaran pembagian; memo per request). Dipakai di view Admin, ScheduleBoard (ikut ke API jadwal), ReportCatalog. Nama di database tidak berubah. Tampilan Tentor/Owner/Kurir: Owner dan Tentor TIDAK diubah (masih ->name) kecuali yang lewat ScheduleBoard/ReportCatalog; di Batch 5 prompt: "di semua tempat" — Tentor/Owner/Kurir belum dipasangi label.
Laporan Peserta: kolom NIS/NISN dihapus dari tampilan, CSV, cetak. Tes disesuaikan: ReportExportTest, ScheduleTest.
Kesiapan Operasional (tab kesiapan) dipaginasi 15 per halaman dengan x-admin.pager; Verifikasi Laporan memakai pager v2.

### Batch 6 — selesai (tampilan, tanpa menyentuh logika)
Dialog Tambah/Ubah Kesepakatan: satu baris per kelompok Final (kelompok terkunci via hidden input, admin memilih modul, hari, jam). Tanpa kelompok Final: baris jadwal diganti pesan dan tombol "Buka Kelompok"; tanggal, perwakilan, blangko tetap tersimpan Belum Lengkap. Baris kosong dibuang FormRequest seperti sebelumnya. Aturan Final dan jam sekolah tidak berubah. Memo LearningGroup::label() dipindah ke WeakMap per request (menghilangkan flakiness tes).

## Batch 7 dan 8 (2026-12-29)
- Migration `2026_12_30_000001_create_student_scores_and_portfolios` (tabel baru `student_scores`, `student_portfolios`; tabel `assessment_*` lama tidak diubah; `down()` hanya membuang tabel baru). Backup demo: `/root/backup-db/db_edukom_demo_20261229_233410_sebelum-batch7.sql.gz`. Sudah migrate, rollback, migrate ulang di demo.
- Satu sumber data nilai/portofolio: `App\Domain\Students\StudentGrades`; dipakai menu Siswa Tentor dan pemantauan Admin.
- Admin: Kegiatan Penilaian punya tab Pemantauan (bawaan) dan Kegiatan tambahan (kegiatan lama, data aman); detail per kelompok + Cetak; berkas portofolio lewat route terautentikasi.
- Tentor: menu Siswa (Absen baca saja, Nilai, Rekap Nilai, Portofolio, dialog Unggah); navigasi bawah 6 item.
- Belum: isian nilai di Laporan pertemuan (`tentor/laporan.blade.php`) belum diarahkan ke `StudentGrades`; Unduh Excel di detail Admin; Rekap Nilai/Portofolio di laporan cetak Admin; cek browser 1440/390.

## Integrasi API Indonesia (branch feat/api-indonesia)
- Batch 1-3: klien server `ApiIndonesia` (key hanya di .env, proxy backend), autocomplete sekolah di form Admin, sinkron libur nasional + cuti bersama (`holidays:sync`, jadwal bulanan, tombol Admin). Libur manual tidak pernah ditimpa; tahun kosong (2025/2028) tidak menghapus apa pun.
- Batch 4: komponen `x-calendar.month` dipakai di Admin Jadwal, Admin Tanggal Tidak Efektif (klik tanggal membuka dialog Tambah), dan Tentor (hanya baca). Warna: libur merah, cuti bersama jingga, tidak efektif kuning, Pertemuan biru. Pratinjau dampak di tab Kesepakatan (`AgreementImpact`, tidak memblokir simpan).
- Pest penuh: 1606 lulus, 1 gagal flaky (nama kelas acak bentrok di `CalendarTest`), lulus 3x bila dijalankan sendiri. Pest penuh perlu `php -d memory_limit=1G`.

## Keputusan sisa lima butir (30 Des 2026)
- Laporan Pertemuan Tentor memakai nilai mingguan `StudentGrades` (rute simpan sama dengan menu Siswa → Nilai); kegiatan penilaian lama tetap tampil bila ada.
- Admin: tombol **Unduh Excel** di detail penilaian (`admin.kegiatan-penilaian.kelompok.unduh`), penulis xlsx tanpa dependensi baru (`Domain/Reporting/XlsxWriter`).
- Laporan cetak: Rekap Nilai Siswa (dari `StudentGrades`, header berkelompok, Rata-rata/tertinggi/terendah, tanda tangan), Rekap Portofolio Siswa, dan Portofolio Siswa.
- **Batch 9 (`school_computer_count`) tidak ditambahkan.** Hitung usulan hanya memakai boolean `school_computers`, dan `GroupMath` untuk komputer sekolah dibatasi tentor, bukan jumlah komputer. Kolom baru tanpa sumber data dan tanpa pemakai hanya menambah isian yang harus diisi Admin. Bila nanti perlu: migrasi nullable di `school_cooperations`, isian di tab Kesepakatan, lalu dipakai `GroupMath`.
- Stash login: isinya sudah ada di `feat/login-redesign` (yang lebih baru); stash dibuang, cadangan patch di scratch.
