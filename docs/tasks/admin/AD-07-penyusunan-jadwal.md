# PRD AD-07 — Penyusunan Jadwal

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-07 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/jadwal` |
| Task | TA-R5 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-07 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin berupa kalender mingguan untuk menyusun jadwal satu sekolah pada satu semester. Admin memilih satu kesepakatan berstatus Lengkap, lalu sistem memuat program, kelompok, hari, dan jam mulai dari baris jadwal pada kesepakatan tersebut. Sistem menampilkan kelompok yang belum memiliki Pertemuan, tentor berstatus Aktif, ketersediaan setiap tentor (Tersedia, Tidak Tersedia, atau Belum Mengisi), dan Pertemuan setiap tentor di sekolah lain. Admin menempatkan kelompok pada hari dan jam yang disepakati dan menunjuk satu atau dua tentor yang berbeda. Jam selesai Pertemuan sama dengan jam mulai ditambah durasi satu sesi yang berlaku. Sistem mengulang Pertemuan setiap pekan pada hari dan jam yang sama, mulai tanggal mulai pelaksanaan sampai tanggal akhir pelaksanaan pada kesepakatan, dan melewati tanggal yang bertepatan dengan libur nasional atau tanggal tidak efektif. Sistem menampilkan tanggal yang dilewati kepada Admin.

Sistem memeriksa setiap Pertemuan terhadap sepuluh hal berikut: (1) tentor tidak memiliki Pertemuan lain berstatus Draf, Siap Terbit, atau Terbit pada tanggal yang sama dengan jam yang sebagian atau seluruhnya sama; (2) kelompok tidak memiliki Pertemuan lain dengan ketentuan yang sama; (3) selisih waktu antara Pertemuan ini dan Pertemuan tentor di sekolah lain pada hari yang sama tidak kurang dari jeda antarsekolah yang berlaku; (4) tentor berstatus Aktif pada tanggal Pertemuan; (5) ketersediaan tentor berstatus Tersedia, atau Belum Mengisi disertai catatan koordinasi dari Admin; (6) tanggal Pertemuan berada dalam masa kerja sama sekolah; (7) tanggal Pertemuan bukan libur nasional dan bukan tanggal tidak efektif yang berlaku untuk kelompok tersebut; (8) seluruh rentang jam Pertemuan berada dalam jam sekolah; (9) tanggal dan jam mulai Pertemuan belum lewat; (10) untuk sekolah dengan sumber perangkat Laptop Edukom, jumlah laptop yang dibutuhkan kelompok ini bersama kelompok lain yang jamnya sebagian atau seluruhnya sama tidak melebihi jumlah laptop berstatus Tersedia. Hal (10) yang tidak dapat diperiksa karena data laptop belum dicatat diberi penanda Belum Diperiksa dan tidak menyebabkan Pertemuan Tidak Lolos.

Pertemuan yang tidak memenuhi satu hal atau lebih diberi penanda Tidak Lolos beserta hal yang tidak terpenuhi. Pertemuan berstatus Draf tidak ditampilkan kepada tentor dan Kurir. Admin memilih Selesaikan Penyusunan. Sistem menolaknya selama masih ada Pertemuan Tidak Lolos pada jadwal tersebut. Jika tidak ada, sistem mengubah status seluruh Pertemuan pada jadwal tersebut menjadi Siap Terbit, dan Pertemuan itu tidak dapat diubah kecuali dikembalikan ke Draf pada saat penerbitan jadwal.

## 2. User story

**AD-07.1** Sebagai Admin, saya ingin memilih kesepakatan berstatus Lengkap pada kalender mingguan agar jadwal disusun berdasarkan program, kelompok, hari, dan jam mulai yang disepakati.

**AD-07.2** Sebagai Admin, saya ingin melihat kelompok yang belum memiliki Pertemuan, tentor berstatus Aktif, ketersediaan setiap tentor, dan Pertemuan tentor di sekolah lain agar tentor ditugaskan pada waktu yang sesuai.

**AD-07.3** Sebagai Admin, saya ingin menempatkan kelompok pada hari dan jam yang disepakati serta menunjuk satu atau dua tentor yang berbeda agar setiap Pertemuan memiliki pelaksana.

**AD-07.4** Sebagai Admin, saya ingin Pertemuan diulang setiap pekan sampai tanggal akhir pelaksanaan dengan melewati libur nasional dan tanggal tidak efektif agar saya tidak membuat Pertemuan satu per satu.

**AD-07.5** Sebagai Admin, saya ingin sistem memeriksa setiap Pertemuan terhadap sepuluh hal dan menandai yang Tidak Lolos beserta alasannya agar hanya Pertemuan yang layak yang dapat dilanjutkan.

**AD-07.6** Sebagai Admin, saya ingin menyimpan jadwal sebagai Draf yang belum tampil kepada tentor dan Kurir lalu menyelesaikan penyusunannya agar jadwal yang belum final tidak tersebar.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-07.1 | Jadwal hanya dapat disusun dari kesepakatan berstatus Lengkap. Sistem memuat program, kelompok, hari, dan jam mulai dari baris jadwal pada kesepakatan tersebut. | ⬜ | Draf sekarang per kelompok + penetapan program; revisi: per kesepakatan Lengkap. |
| AC-AD-07.2 | Admin melihat kelompok yang belum memiliki Pertemuan, tentor berstatus Aktif, ketersediaan setiap tentor (Tersedia, Tidak Tersedia, atau Belum Mengisi), dan Pertemuan setiap tentor di sekolah lain. | 🟡 | Ketersediaan selalu Belum Mengisi sampai TN-01 ada; tampilan kelompok tanpa Pertemuan & Pertemuan tentor di sekolah lain belum ada di UI. |
| AC-AD-07.3 | Setiap Pertemuan wajib memiliki satu atau dua tentor yang berbeda. | ✅ | Satu/dua tentor berbeda (`meeting_tutors.position`). |
| AC-AD-07.4 | Jam selesai Pertemuan sama dengan jam mulai ditambah durasi satu sesi yang berlaku. Sistem mengulang Pertemuan setiap pekan pada hari dan jam yang sama, mulai tanggal mulai pelaksanaan sampai tanggal akhir pelaksanaan pada kesepakatan, dan melewati tanggal yang bertepatan dengan libur nasional atau tanggal tidak efektif. Tanggal yang dilewati ditampilkan kepada Admin. | ✅ | Pola mingguan melewati libur & tidak efektif, tanggal dilewati disimpan. |
| AC-AD-07.5 | Sistem memeriksa setiap Pertemuan terhadap sepuluh hal berikut: bentrok tentor, bentrok kelompok, jeda antarsekolah, tentor berstatus Aktif, ketersediaan tentor, masa kerja sama, libur nasional dan tanggal tidak efektif, jam sekolah, tanggal dan jam belum lewat, dan jumlah laptop untuk sekolah dengan sumber perangkat Laptop Edukom. Pertemuan yang tidak memenuhi satu hal atau lebih diberi penanda Tidak Lolos beserta hal yang tidak terpenuhi. | 🟡 | 11 pemeriksaan a–k → disesuaikan ke 10 hal; istilah Ditolak → **Tidak Lolos**. |
| AC-AD-07.6 | Tentor dengan ketersediaan Belum Mengisi hanya dapat dijadwalkan bila Admin mencatat dasar koordinasi dengan tentor tersebut. | ✅ | Dasar koordinasi wajib untuk Belum Mengisi. |
| AC-AD-07.7 | Pemeriksaan jumlah laptop yang tidak dapat dilakukan karena data laptop belum dicatat diberi penanda Belum Diperiksa, tidak menyebabkan Pertemuan Tidak Lolos, dan muncul pada Daftar Tindak Lanjut (AD-15). | 🟡 | Belum Diperiksa ✅; muncul di Daftar Tindak Lanjut ⏸ TA-R7. |
| AC-AD-07.8 | Jadwal dapat disimpan sebagai Draf walaupun masih ada Pertemuan Tidak Lolos. Pertemuan berstatus Draf tidak ditampilkan kepada tentor dan Kurir. | ✅ | Draf boleh disimpan walau Tidak Lolos; tidak tampil ke tentor/Kurir. |
| AC-AD-07.9 | Admin memilih Selesaikan Penyusunan. Sistem menolaknya selama masih ada Pertemuan Tidak Lolos pada jadwal tersebut. Jika tidak ada, sistem mengubah status seluruh Pertemuan pada jadwal tersebut menjadi Siap Terbit. | ⬜ | Selesaikan Penyusunan → Siap Terbit. |
| AC-AD-07.10 | Pertemuan berstatus Siap Terbit tidak dapat diubah kecuali dikembalikan ke Draf pada saat penerbitan jadwal (AD-08). | ⬜ | Siap Terbit terkunci. |

## 4. Kondisi kode saat ini (branch `feat/ui-admin`)

- Tabel `schedule_drafts`, `meetings`, `meeting_tutors` (TA2.3a).
- Domain `ScheduleDrafts`, `ScheduleChecks`; API 5 rute `/schedule-drafts`; **halaman `/admin/jadwal` masih kerangka**.

## 5. Pekerjaan (celah terhadap revisi)

- [ ] `schedules` (satu per kesepakatan) menggantikan `schedule_drafts`; Pertemuan dibentuk per baris kesepakatan, tentor ditunjuk per baris.
- [ ] `MeetingStatus`: draft, ready (Siap Terbit), published (Terbit), cancelled.
- [ ] `ScheduleChecks` → 10 hal SRS (bentrok tentor, bentrok kelompok, jeda antarsekolah, tentor aktif, ketersediaan, masa kerja sama, libur/tidak efektif, jam sekolah, belum lewat, laptop).
- [ ] Aksi Selesaikan Penyusunan (tolak bila ada Tidak Lolos).
- [ ] Halaman `/admin/jadwal`: pilih kesepakatan → kalender mingguan, daftar kelompok tanpa Pertemuan, tentor aktif + ketersediaan + Pertemuan di sekolah lain, panel hasil pemeriksaan.

## 6. Rancangan data

| Tabel | Kolom |
|---|---|
| `schedules` | school_id, schedule_agreement_id, academic_year, semester, status (draft/ready/published), return_note?, created_by |
| `schedule_rows` | schedule_id, schedule_agreement_row_id, tutor_id, second_tutor_id?, coordination_note? |
| `meetings` | schedule_id, schedule_row_id, school_id, program_id, learning_group_id, date, starts_at, ends_at, status, rescheduled_from?, replaces_meeting_id? |
| `meeting_tutors` | meeting_id, tutor_id, position, coordination_note, availability_unconfirmed, is_valid_assignment |

## 7. API dan halaman

`GET/POST /schedules`, `GET /schedules/{id}` (+ hasil pemeriksaan), `PUT /schedules/{id}/rows/{row}` (tentor), `POST /schedules/{id}/complete` (Selesaikan Penyusunan). Halaman `/admin/jadwal`.

## 8. Ditunda / ketergantungan

- ⏸ Ketersediaan Tersedia/Tidak Tersedia menunggu TN-01.
- ⏸ Pemeriksaan laptop menunggu inventaris (AD-30).

## 9. Test wajib

Selain test per AC di bawah, setiap endpoint diuji dengan dataset peran (`all_roles_except_owner_admin` dsb.).

- [ ] Hanya kesepakatan Lengkap.
- [ ] Setiap 10 pemeriksaan punya contoh Lolos dan Tidak Lolos.
- [ ] Selesaikan ditolak bila ada Tidak Lolos; sukses → Siap Terbit terkunci.
- [ ] Draf tidak tampil untuk tentor/Kurir.
- [ ] Matriks akses.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
