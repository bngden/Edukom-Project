# PRD AD-06 — Pencatatan Kesepakatan Jadwal dan Kalender Sekolah

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-06 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/kesepakatan-kalender` |
| Task | TA-R4 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-06 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin berupa kalender untuk setiap sekolah, dalam tampilan bulanan dan tampilan mingguan. Tampilan bulanan memuat libur nasional dan tanggal tidak efektif. Libur nasional dicatat satu kali setiap tahun dan berlaku untuk seluruh sekolah. Tanggal tidak efektif berlaku untuk satu sekolah dan memuat tanggal, keterangan, sumber informasi, cakupan, dan waktu. Cakupan dipilih dari tiga pilihan: seluruh kelas di sekolah tersebut, satu tingkat kelas, atau satu kelas. Waktu dipilih dari dua pilihan: sepanjang hari, atau rentang jam yang diisi dengan jam mulai dan jam selesai. Tampilan mingguan memuat jam sekolah untuk setiap hari Senin sampai Sabtu, dicatat sebagai jam mulai dan jam selesai.

Admin mencatat kesepakatan jadwal berdasarkan blangko yang diisi sekolah serta disahkan sekolah dan Edukom. Kesepakatan memuat tahun ajaran, semester, tanggal mulai pelaksanaan, tanggal akhir pelaksanaan, tanggal kesepakatan, nama perwakilan sekolah, nama perwakilan Edukom, berkas blangko, dan satu atau lebih baris jadwal. Tanggal akhir pelaksanaan terisi otomatis dengan tanggal akhir kerja sama pada catatan kerja sama tahun ajaran yang sama, dan Admin mengubahnya apabila blangko mencantumkan tanggal berbeda. Sistem menolak kesepakatan pada tahun ajaran yang belum memiliki catatan kerja sama untuk sekolah tersebut. Setiap baris jadwal memuat satu program, satu kelompok berstatus Final, satu hari, dan satu jam mulai. Jam selesai tidak dicatat karena mengikuti durasi satu sesi. Sistem menolak baris jadwal yang memuat siswa dengan tingkat kelas di luar tingkat kelas sasaran program, dan menolak baris jadwal yang sebagian atau seluruh rentang jamnya berada di luar jam sekolah. Kesepakatan berstatus Lengkap jika seluruh data tersebut terisi, termasuk berkas blangko, dan berstatus Belum Lengkap jika ada data yang kosong. Perubahan atas kesepakatan berstatus Lengkap disimpan sebagai versi baru yang merujuk versi sebelumnya, dan versi sebelumnya tetap tersimpan.

Perubahan pada libur nasional, tanggal tidak efektif, atau jam sekolah tidak mengubah Pertemuan. Sistem memberi penanda Perlu Ditinjau pada setiap Pertemuan berstatus Terbit yang tanggal dan jamnya sebagian atau seluruhnya sama dengan perubahan tersebut dan yang laporannya belum dikirim.

## 2. User story

**AD-06.1** Sebagai Admin, saya ingin mencatat libur nasional satu kali setiap tahun agar berlaku untuk seluruh sekolah dan Pertemuan tidak disusun pada hari libur.

**AD-06.2** Sebagai Admin, saya ingin mencatat tanggal tidak efektif setiap sekolah beserta cakupan dan waktunya pada kalender bulanan agar Pertemuan pada tanggal tersebut dapat dihindari atau ditinjau ulang.

**AD-06.3** Sebagai Admin, saya ingin mencatat jam sekolah setiap hari Senin sampai Sabtu pada kalender mingguan agar jadwal tidak disusun di luar jam sekolah.

**AD-06.4** Sebagai Admin, saya ingin mencatat kesepakatan jadwal berdasarkan blangko yang disahkan sekolah dan Edukom agar penyusunan jadwal memakai dasar yang disepakati.

**AD-06.5** Sebagai Admin, saya ingin mencatat baris jadwal berupa program, kelompok, hari, dan jam mulai pada kesepakatan agar hari dan jam setiap kelompok jelas.

**AD-06.6** Sebagai Admin, saya ingin mencatat perubahan kesepakatan sebagai versi baru yang merujuk versi sebelumnya agar riwayat kesepakatan tetap terlihat.

**AD-06.7** Sebagai Admin, saya ingin Pertemuan yang terdampak perubahan kalender diberi penanda Perlu Ditinjau tanpa diubah otomatis agar saya yang memutuskan penyesuaiannya.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-06.1 | Libur nasional dicatat satu kali setiap tahun dan berlaku untuk seluruh sekolah. | ✅ | `NationalHolidays`, tanggal unik. |
| AC-AD-06.2 | Tanggal tidak efektif berlaku untuk satu sekolah dan wajib memuat tanggal, keterangan, sumber informasi, cakupan, dan waktu. Cakupan dipilih dari seluruh kelas di sekolah tersebut, satu tingkat kelas, atau satu kelas. Waktu dipilih dari sepanjang hari atau rentang jam dengan jam mulai dan jam selesai. | ✅ | `NonEffectiveDates` cakupan seluruh sekolah/tingkat/kelas, sepanjang hari/jam. |
| AC-AD-06.3 | Jam sekolah dicatat untuk setiap hari Senin sampai Sabtu sebagai jam mulai dan jam selesai. | ✅ | Satu jam mulai–selesai per hari Senin–Sabtu (unik per hari, hari 7 ditolak); tab Jam Sekolah berbentuk tabel Senin–Sabtu. |
| AC-AD-06.4 | Kesepakatan wajib memuat tahun ajaran, semester, tanggal mulai pelaksanaan, tanggal akhir pelaksanaan, tanggal kesepakatan, nama perwakilan sekolah, nama perwakilan Edukom, berkas blangko, dan satu atau lebih baris jadwal. Tanggal akhir pelaksanaan terisi otomatis dengan tanggal akhir kerja sama pada catatan kerja sama tahun ajaran yang sama, dan Admin dapat mengubahnya. | ✅ | `starts_on`, `ends_on`, `blanko_path/name`; `ends_on` kosong diisi akhir semester, atau akhir kerja sama bila lebih dulu (D12, 2026-12-08); tanggal mulai/akhir di luar semester ditolak 422. Admin dapat mengubahnya. |
| AC-AD-06.5 | Sistem menolak kesepakatan pada tahun ajaran yang belum memiliki catatan kerja sama untuk sekolah tersebut. | ✅ | 422 `errors.academic_year`. |
| AC-AD-06.6 | Setiap baris jadwal wajib memuat satu program dari katalog, satu kelompok berstatus Final dari sekolah dan tahun ajaran yang sama, satu hari, dan satu jam mulai. Jam selesai tidak dicatat karena mengikuti durasi satu sesi. | ✅ | Tabel `schedule_agreement_rows` (program aktif, kelompok Final sekolah + tahun ajaran sama, hari 1–6, jam mulai). |
| AC-AD-06.7 | Sistem menolak baris jadwal yang memuat siswa dengan tingkat kelas di luar tingkat kelas sasaran program, dan menolak baris jadwal yang sebagian atau seluruh rentang jamnya berada di luar jam sekolah. | ✅ | Ditolak per baris (D9): tingkat kelas pembagian di luar sasaran program, sesi sebagian/seluruhnya di luar jam sekolah, atau jam sekolah hari itu belum dicatat. |
| AC-AD-06.8 | Kesepakatan berstatus Lengkap jika seluruh data pada AC-AD-06.4 terisi, termasuk berkas blangko, dan berstatus Belum Lengkap jika ada data yang kosong. Kesepakatan berstatus Belum Lengkap tidak dapat dipakai untuk menyusun jadwal. | ✅ | Status dihitung (`AgreementStatus`), daftar data kosong ditampilkan. Pemeriksaan jadwal (c) hanya menerima kesepakatan Lengkap versi terbaru. |
| AC-AD-06.9 | Perubahan atas kesepakatan berstatus Lengkap disimpan sebagai versi baru yang merujuk versi sebelumnya, dan versi sebelumnya tetap tersimpan. | ✅ | Belum Lengkap: `PATCH` langsung. Lengkap: hanya versi baru (`revisions`, 409 `AGREEMENT_COMPLETE` bila di-PATCH). Versi yang sudah diganti 409 `AGREEMENT_SUPERSEDED`. Jadwal Siap Terbit/Terbit → versi baru ditolak 409 `AGREEMENT_SCHEDULED`; jadwal Draf ikut pindah ke versi baru (D13). |
| AC-AD-06.10 | Perubahan pada libur nasional, tanggal tidak efektif, atau jam sekolah tidak mengubah Pertemuan. Sistem memberi penanda Perlu Ditinjau pada setiap Pertemuan berstatus Terbit yang tanggal dan jamnya sebagian atau seluruhnya sama dengan perubahan tersebut dan yang laporannya belum dikirim, pada Daftar Tindak Lanjut (AD-15). | ✅ | `SchoolHours::replace`, `NationalHolidays`, `NonEffectiveDates` (tambah/ubah/hapus) memeriksa ulang Pertemuan Terbit terdampak: Tidak Lolos → Perlu Ditinjau, lolos lagi → selesai otomatis. Pertemuan tidak diubah. |

## 4. Kondisi kode saat ini (branch `feat/ui-admin`)

- Tabel `school_hours` (unik per hari), `national_holidays`, `schedule_agreements` (+ kolom blangko dan tanggal pelaksanaan), `schedule_agreement_rows`, `non_effective_dates(+_targets)`. Tabel `schedule_agreement_slots` dan `_classes` dihapus (TA-R4).
- Domain `ScheduleAgreements` (create, update, revise), `SchoolHours`; halaman `/admin/kesepakatan-kalender` (dialog Tambah, Lengkapi, Ubah versi baru; unduh blangko).

## 5. Pekerjaan (celah terhadap revisi)

- [x] Ganti `schedule_agreement_slots` + `_classes` dengan `schedule_agreement_rows` (program_id, learning_group_id Final, weekday, starts_at).
- [x] Kesepakatan: + `starts_on`, `ends_on` (isi otomatis = akhir kerja sama tahun ajaran), `blanko_path`, status Lengkap/Belum Lengkap dihitung.
- [x] Tolak bila tahun ajaran belum punya kerja sama; tolak baris di luar jam sekolah dan tingkat di luar sasaran program.
- [x] Versi baru hanya untuk kesepakatan Lengkap; Belum Lengkap boleh dilengkapi langsung.
- [x] Jam sekolah: satu rentang per hari Senin–Sabtu (tampilan mingguan); tampilan bulanan untuk libur + tidak efektif.

## 6. Rancangan data

| Tabel | Kolom |
|---|---|
| `schedule_agreements` | school_id, academic_year, semester, starts_on, ends_on, agreed_on, school_representative, edukom_representative, blanko_path?, blanko_name?, supersedes_id, created_by |
| `schedule_agreement_rows` | schedule_agreement_id, program_id, learning_group_id, weekday (1–6), starts_at |
| `school_hours` | school_id, academic_year, semester, weekday (1–6, unik), starts_at, ends_at |

## 7. API dan halaman

- `GET/POST /schools/{s}/schedule-agreements`, `PATCH …/{a}` (hanya Belum Lengkap), `POST …/{a}/revisions` (hanya Lengkap), `GET …/{a}/blanko` (unduh). Berkas blangko dikirim sebagai `blanko` (multipart) pada POST/PATCH/revisions; pdf/jpg/png maks. 5 MB.
- Jam sekolah, libur, tanggal tidak efektif: rute lama tetap. Halaman `/admin/kesepakatan-kalender` (tab Kesepakatan, Kalender Bulanan, Jam Sekolah Mingguan, Libur)

## 8. Ditunda / ketergantungan

- ⏸ Penanda Perlu Ditinjau saat kalender berubah → TA-R7.

## 9. Test wajib

Selain test per AC di bawah, setiap endpoint diuji dengan dataset peran (`all_roles_except_owner_admin` dsb.).

- [x] Tanpa kerja sama tahun ajaran → 422.
- [x] Baris dengan kelompok Draf, tingkat di luar sasaran, atau di luar jam sekolah → ditolak.
- [x] Lengkap vs Belum Lengkap (tanpa blangko).
- [x] Revisi Lengkap membuat versi baru, lama tetap.
- [x] Matriks akses.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-07 | TA-R4: baris kesepakatan program × kelompok Final × hari × jam, blangko, Lengkap/Belum Lengkap, versi baru, jam sekolah Senin–Sabtu |
| 2026-12-08 | Keputusan user D12 (kesepakatan per semester) dan D13 (terkunci bila jadwal bukan Draf) |
| 2026-12-08 | TA-R7: penanda Perlu Ditinjau ke Daftar Tindak Lanjut |
