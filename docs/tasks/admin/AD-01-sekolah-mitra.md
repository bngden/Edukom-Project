# PRD AD-01 — Pengelolaan Data Sekolah Mitra dan Kerja Sama

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-01 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/sekolah-mitra` |
| Task | TA-R1 |
| Status | 🟡 kode selesai 2026-12-07, menunggu uji manual |
| 2026-12-07 | Uji otomatis: perbaikan endpoint nonaktifkan sekolah (komentar tak tertutup); test sekolah, kerja sama, jadwal lulus |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-01 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin berupa halaman pencarian dan halaman profil sekolah mitra. Sebelum mencatat sekolah baru, Admin wajib mencari sekolah berdasarkan nama atau NPSN. Sistem menampilkan sekolah yang NPSN-nya sama dengan yang diketik Admin atau namanya mengandung kata yang diketik Admin, dan menolak NPSN yang sudah terdaftar. Profil sekolah memuat nama sekolah, NPSN, alamat, kabupaten atau kota, nomor kontak sekolah, nama penanggung jawab, dan penanda wajib atau tidaknya tentor menyerahkan bukti lembar presensi fisik. Admin menetapkan titik lokasi sekolah dan radius area sekolah (dalam meter) pada peta.

Pada halaman profil, sistem menampilkan catatan kerja sama menurut tahun ajaran. Setiap catatan wajib memuat tahun ajaran, tanggal mulai, tanggal akhir, dan sumber perangkat (Laptop Edukom atau Komputer Sekolah). Tanggal mulai dan tanggal akhir terisi otomatis dengan tanggal awal dan tanggal akhir tahun ajaran yang dipilih, dan Admin mengubahnya apabila MoU mencantumkan tanggal berbeda. Sistem menolak catatan kerja sama yang sebagian atau seluruh tanggalnya sama dengan catatan lain pada sekolah yang sama. Status kerja sama ditetapkan otomatis: Direncanakan sebelum tanggal mulai, Aktif dari tanggal mulai sampai tanggal akhir, dan Berakhir setelah tanggal akhir. Sistem tidak menyimpan isi MoU sebagai data. Berkas MoU, nomor dokumen, dan catatan bersifat opsional, dan nomor dokumen diisi sebagai teks bebas. Catatan tanpa berkas MoU diberi penanda MoU Belum Diunggah. Berkas MoU yang diunggah ulang pada catatan yang sama disimpan sebagai versi baru, dan versi sebelumnya tetap tersimpan. Sekolah yang sudah memiliki siswa, Pertemuan, atau catatan kerja sama tidak dapat dihapus dan hanya dinonaktifkan. Sebelum menonaktifkan, sistem menampilkan Pertemuan sekolah tersebut yang tanggalnya belum lewat, dan tidak mengubah Pertemuan itu secara otomatis.

## 2. User story

**AD-01.1** Sebagai Admin, saya ingin mencari sekolah berdasarkan nama atau NPSN dan melihat sekolah yang berpotensi sama sebelum mencatat sekolah baru agar tidak terjadi data sekolah ganda.

**AD-01.2** Sebagai Admin, saya ingin mencatat profil sekolah beserta NPSN, alamat, kontak, penanggung jawab, dan penanda lembar presensi fisik agar seluruh peran memakai data sekolah yang sama.

**AD-01.3** Sebagai Admin, saya ingin menetapkan titik lokasi dan radius area setiap sekolah pada peta agar presensi tentor dan serah terima perangkat diperiksa terhadap area sekolah yang benar.

**AD-01.4** Sebagai Admin, saya ingin mencatat kerja sama setiap sekolah menurut tahun ajaran beserta tanggal dan sumber perangkatnya agar masa kerja sama dan sumber perangkat setiap sekolah jelas.

**AD-01.5** Sebagai Admin, saya ingin mengunggah berkas MoU beserta nomor dokumen dan catatan secara opsional tanpa memasukkan isi MoU sebagai data agar pencatatan tidak bergantung pada bentuk MoU yang berbeda-beda.

**AD-01.6** Sebagai Admin, saya ingin menonaktifkan sekolah yang tidak bekerja sama lagi setelah melihat Pertemuan yang belum berlangsung agar data sekolah tidak hilang dan jadwal yang terdampak dapat ditinjau.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-01.1 | Admin wajib mencari sekolah terlebih dahulu sebelum mencatat sekolah baru. Sistem menampilkan sekolah yang NPSN-nya sama dengan yang diketik Admin atau namanya mengandung kata yang diketik Admin. | ✅ | `School::scopeSearch`: NPSN sama persis atau nama mengandung kata; kandidat mirip tetap tampil (`SchoolDuplicates`). |
| AC-AD-01.2 | Sistem menolak NPSN yang sudah terdaftar. Bila ditemukan sekolah dengan nama yang mirip, Admin memilih memakai profil lama atau tetap membuat profil baru disertai alasan. | ✅ | `SchoolDuplicates::assertResolved` + alasan, NPSN unik. |
| AC-AD-01.3 | Profil sekolah wajib memuat nama sekolah, NPSN, alamat, kabupaten atau kota, nomor kontak sekolah, nama penanggung jawab, dan penanda wajib atau tidaknya bukti lembar presensi fisik. | ✅ | `npsn`, `contact_phone`, `pic_name` wajib di `schools`; PIC dihapus dari kerja sama. |
| AC-AD-01.4 | Admin menetapkan titik lokasi dan radius area sekolah dalam meter. Perubahan keduanya tercatat dan langsung menjadi acuan presensi tentor dan serah terima perangkat. | ✅ | Peta Leaflet (npm) di form tambah/ubah: klik/geser penanda + lingkaran radius; audit `school.location_changed`. |
| AC-AD-01.5 | Catatan kerja sama wajib memuat tahun ajaran, tanggal mulai, tanggal akhir, dan sumber perangkat (Laptop Edukom atau Komputer Sekolah). Tanggal mulai dan tanggal akhir terisi otomatis dengan tanggal awal dan tanggal akhir tahun ajaran yang dipilih, dan Admin dapat mengubahnya. | ✅ | `device_source` wajib di `school_cooperations`; pilih tahun ajaran → tanggal 1 Jul–30 Jun terisi, dapat diubah (batas tahun ajaran di server dihapus). |
| AC-AD-01.6 | Sistem menolak catatan kerja sama yang sebagian atau seluruh tanggalnya sama dengan catatan lain pada sekolah yang sama. Penambahan catatan untuk tahun ajaran berikutnya tidak mengubah catatan lama. | ✅ | `assertNoOverlap`. |
| AC-AD-01.7 | Status kerja sama ditetapkan otomatis oleh sistem: Direncanakan sebelum tanggal mulai, Aktif dari tanggal mulai sampai tanggal akhir, dan Berakhir setelah tanggal akhir. | ✅ | `CooperationStatus` dari tanggal; pembatalan kerja sama dihapus (kolom, rute, UI). |
| AC-AD-01.8 | Berkas MoU, nomor dokumen, dan catatan bersifat opsional. Nomor dokumen diisi sebagai teks bebas, dan sistem tidak menyimpan isi MoU sebagai data. Catatan kerja sama tanpa berkas MoU diberi penanda MoU Belum Diunggah. | ✅ | `document_number` + `note` opsional; `SchoolCooperation::mouMissing()` → chip **MoU Belum Diunggah** dan `mou_missing` di API. |
| AC-AD-01.9 | Berkas MoU yang diunggah ulang pada catatan yang sama disimpan sebagai versi baru, dan versi sebelumnya tetap dapat dibuka. | ✅ | `school_cooperation_mous.version`. |
| AC-AD-01.10 | Sekolah dengan sumber perangkat Komputer Sekolah tidak dihitung dalam kebutuhan laptop dan tidak menghasilkan kebutuhan distribusi perangkat. | ✅ | `School::deviceSourceFor($tahunAjaran)` dipakai `SessionPlans`, `ScheduleChecks` (k), halaman Kelompok. Kebutuhan distribusi menyusul modul Aset/Kurir. |
| AC-AD-01.11 | Bila tanggal mulai atau tanggal akhir kerja sama diubah, Pertemuan berstatus Terbit yang tanggalnya berada di luar masa kerja sama diberi penanda Perlu Ditinjau pada Daftar Tindak Lanjut (AD-15). | ✅ | `SchoolCooperations::update` → `FollowUps::reviewMeetings` (cause `cooperation`): Pertemuan Terbit di luar masa baru ditandai, selesai otomatis bila masa dipulihkan. |
| AC-AD-01.12 | Sekolah yang sudah memiliki siswa, Pertemuan, atau catatan kerja sama tidak dapat dihapus dan hanya dapat dinonaktifkan. Sebelum menonaktifkan, Admin melihat daftar Pertemuan sekolah tersebut yang tanggalnya belum lewat, dan sistem tidak mengubah Pertemuan itu secara otomatis. | ✅ | Larangan hapus (`TracksUsage`); `Schools::upcomingMeetings` + `GET /schools/{id}/upcoming-meetings`, tampil di dialog Nonaktifkan; Pertemuan tidak diubah. |
| AC-AD-01.13 | Pemeriksaan lokasi hanya membaca lokasi pengguna saat tindakan dilakukan dan hanya menerima lokasi yang ketelitiannya memenuhi batas yang ditetapkan Owner. Sistem tidak melacak lokasi pengguna secara terus-menerus. | ⏸ | Dipakai presensi tentor (TN-14) dan serah terima (KR-02); parameter ketelitian lokasi dari Owner. |

## 4. Kondisi kode saat ini (branch `feat/ui-admin`, setelah TA-R1)

- Tabel `schools`, `school_cooperations`, `school_cooperation_mous` (migration `2026_11_28_000001`, diubah langsung — D7, perlu `migrate:fresh`).
- Domain `app/Domain/School/{Schools,SchoolCooperations,SchoolDuplicates}.php`; `School::deviceSourceFor()`, `SchoolCooperation::mouMissing()`.
- API `/api/v1/schools…` (SchoolController, SchoolCooperationController); halaman `/admin/sekolah-mitra` (daftar + detail),
  partial `_location.blade.php` (peta Leaflet, `resources/js/location-picker.js`) dan `_cooperation-fields.blade.php`.
- Test `tests/Feature/School/*` + `ScheduleTest` (Pertemuan mendatang). **Belum dijalankan** — uji manual user.

## 5. Pekerjaan (celah terhadap revisi)

- [x] Pindah `device_source` dari `schools` ke `school_cooperations` (wajib per catatan kerja sama); sesuaikan `AdminOverview`, kebutuhan laptop, seeder, factory.
- [x] Pindah penanggung jawab ke profil: `schools.pic_name` wajib, `contact_phone` wajib; hapus `pic_name`/`pic_phone` dari kerja sama.
- [x] Hapus `semester_scope` dan fitur batalkan kerja sama (kolom `cancelled_*`, rute `…/cancel`, tombol UI).
- [x] Tambah `school_cooperations.document_number` (teks bebas, opsional) dan `note`; penanda **MoU Belum Diunggah** bila belum ada versi MoU.
- [x] Isi otomatis tanggal mulai/akhir dari tahun ajaran (1 Juli–30 Juni, asumsi arsip) di form, tetap dapat diubah.
- [x] Pencarian: NPSN sama persis atau nama mengandung kata; kandidat mirip tetap ditampilkan untuk AC-AD-01.2.
- [x] Pemilih titik lokasi + radius (meter) di peta pada form sekolah (Leaflet lewat **npm**, keputusan user 2026-12-07).
- [x] Sebelum nonaktif: tampilkan daftar Pertemuan sekolah yang tanggalnya belum lewat (tabel `meetings`).

## 6. Rancangan data

| Tabel | Kolom (setelah revisi) |
|---|---|
| `schools` | name, npsn (wajib, unik, 8), address, regency, contact_phone (wajib), pic_name (wajib), latitude, longitude, geofence_radius_m, requires_physical_sheet, is_active, deactivated_at, duplicate_override_reason |
| `school_cooperations` | school_id, academic_year, start_date, end_date, device_source (`edukom_laptop`/`school_computer`), document_number?, note? |
| `school_cooperation_mous` | school_cooperation_id, version, file_path, original_name, note, uploaded_by |

## 7. API dan halaman

- `GET /api/v1/schools?search=` · `GET /schools/duplicates?name=&npsn=` · `POST/PATCH /schools` · `POST /schools/{id}/deactivate|activate` · `DELETE /schools/{id}` (409 bila dipakai)
- `POST/PATCH /schools/{id}/cooperations` · `POST /schools/{id}/cooperations/{c}/mous`
- `GET /schools/{id}/upcoming-meetings` (baru, untuk konfirmasi nonaktif)
- Halaman: `/admin/sekolah-mitra` (cari → tambah), `/admin/sekolah-mitra/{id}` (profil, peta, kerja sama per tahun ajaran, MoU berversi)

## 8. Ditunda / ketergantungan

- ⏸ Penanda Perlu Ditinjau saat tanggal kerja sama diubah → TA-R7 (AD-15).
- ⏸ Pemeriksaan lokasi (AC-AD-01.13) → TN-14, KR-02.

## 9. Test wajib

Selain test per AC di bawah, setiap endpoint diuji dengan dataset peran (`all_roles_except_owner_admin` dsb.).

Ditulis di TA-R1, **belum dijalankan** (uji manual user):

- [x] NPSN ganda 409/422; nama mirip tanpa alasan ditolak, dengan alasan diterima.
- [x] Kerja sama beririsan ditolak; status Direncanakan/Aktif/Berakhir sesuai tanggal.
- [x] Catatan tanpa MoU berpenanda MoU Belum Diunggah; unggah ulang = versi baru.
- [x] Sumber perangkat wajib per kerja sama; sekolah Komputer Sekolah tidak dihitung kebutuhan laptop.
- [x] Hapus ditolak bila dipakai; nonaktif menampilkan Pertemuan mendatang.
- [x] Matriks akses semua peran.

## 10. Pertanyaan terbuka

- ~~Daftar kabupaten/kota~~ → **teks bebas** (keputusan user 2026-12-07).
- ~~Peta~~ → **Leaflet lewat npm** + ubin OpenStreetMap (keputusan user 2026-12-07).

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-07 | TA-R1: kode disesuaikan revisi (lihat bagian 4–5); status AC diperbarui; menunggu uji manual |
| 2026-12-07 | Uji otomatis: perbaikan endpoint nonaktifkan sekolah (komentar tak tertutup); test sekolah, kerja sama, jadwal lulus |
| 2026-12-08 | TA-R7: penanda Perlu Ditinjau ke Daftar Tindak Lanjut |
