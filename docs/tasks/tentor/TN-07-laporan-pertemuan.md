# PRD TN-07 — Pengisian dan Pengiriman Laporan Pertemuan

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-07 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/jadwal` |
| Task | TT2.3 |
| Status | 🟡 |
| Pasangan sisi Admin/Owner | AD-14 (verifikasi), AD-03.4 (Terlaksana), AD-15 (laporan belum dikirim), AD-20 (presensi) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-07 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk mengisi dan mengirim laporan pada setiap Pertemuan yang ditugaskan kepadanya. Data laporan memuat hasil pelaksanaan (Terlaksana atau Tidak Terlaksana), absensi setiap siswa (Hadir, Izin, Sakit, atau Alpa), materi yang disampaikan, jurnal kegiatan, serta nilai atau portofolio bila diwajibkan; untuk Pertemuan yang tidak terlaksana, Tentor mengisi kategori dan uraian penyebab. Sistem menampilkan isian wajib yang masih kosong, memberi penanda Terlambat atau Tanpa Presensi bila berlaku, dan menyimpan isian sementara saat sambungan terputus. Laporan yang dikembalikan Admin dapat diperbaiki dan dikirim ulang sebagai versi baru.

## 2. User story

**TN-07.1** Sebagai Tentor, saya ingin mengisi hasil pelaksanaan, absensi setiap siswa, materi yang disampaikan, dan jurnal kegiatan pada laporan saya agar pekerjaan saya tercatat lengkap.

**TN-07.2** Sebagai Tentor, saya ingin mengisi kategori dan uraian penyebab bila Pertemuan tidak terlaksana agar Admin mengetahui alasannya.

**TN-07.3** Sebagai Tentor, saya ingin sistem menunjukkan isian wajib yang masih kosong sebelum laporan dikirim agar laporan saya tidak dikembalikan karena kurang lengkap.

**TN-07.4** Sebagai Tentor, saya ingin isian laporan tersimpan sementara saat sambungan internet terputus agar saya tidak perlu mengisi ulang.

**TN-07.5** Sebagai Tentor, saya ingin melihat catatan Admin pada laporan yang perlu diperbaiki lalu mengirim ulang versi perbaikannya agar laporan saya dapat diverifikasi.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-07.1 | Tentor hanya dapat mengisi dan mengirim laporannya sendiri. Laporan tentor lain pada Pertemuan yang sama dapat dilihat, tetapi tidak dapat diubah. | 🟡 | `MeetingReportReviews::submit(meeting, tutor, content)` menyimpan snapshot berversi; cek kepemilikan + tampilan laporan rekan belum. |
| AC-TN-07.2 | Laporan Terlaksana dapat diisi sejak Pertemuan dimulai dan dikirim setelah Pertemuan selesai. Laporan Tidak Terlaksana dapat diisi sejak tanggal Pertemuan. | ⬜ | Aturan waktu isi/kirim belum ada. |
| AC-TN-07.3 | Daftar absensi berisi anggota kelompok pada tanggal Pertemuan, dan setiap siswa diberi tepat satu status kehadiran. | ⬜ | Daftar absensi dari anggota kelompok pada tanggal Pertemuan (`GroupMemberships`) belum dirangkai. |
| AC-TN-07.4 | Sistem menampilkan isian wajib yang masih kosong dan menolak pengiriman sampai seluruh isian wajib terisi. | 🟡 | `AssessmentActivities::missingRequired` ada; validasi isian wajib lainnya belum. |
| AC-TN-07.5 | Bila seluruh siswa tidak hadir pada laporan Terlaksana, sistem meminta konfirmasi dan menyarankan pilihan Tidak Terlaksana. | ⬜ | Konfirmasi seluruh siswa tidak hadir. |
| AC-TN-07.6 | Laporan yang belum dikirim sampai tenggat diberi penanda Terlambat dan tetap dapat dikirim. | 🟡 | Parameter `meeting_report_deadline_hours` + `MeetingReportReviews::overdue()` ada. |
| AC-TN-07.7 | Laporan menampilkan keterangan presensi tentor sebagai informasi. Laporan tanpa presensi diberi penanda Tanpa Presensi, tetapi tetap dapat dikirim. | ⬜ | Keterangan presensi + penanda Tanpa Presensi. |
| AC-TN-07.8 | Bila sambungan internet terputus, isian laporan disimpan sementara dan dikirim saat sambungan kembali. | ⬜ | Simpan sementara offline (localStorage + kirim saat online) belum ada. |
| AC-TN-07.9 | Laporan yang sudah dikirim tidak dapat diubah. Laporan berstatus Perlu Perbaikan menampilkan catatan Admin dan dapat diperbaiki lalu dikirim ulang sebagai versi baru. | 🟡 | Versi + keputusan Perlu Perbaikan ada di AD-14; tampilan catatan untuk Tentor belum. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- Tabel `meeting_reports` (version, status, snapshot JSON), `meeting_report_reviews`, `meeting_not_held` (dicatat Admin); enum `NotHeldCategory`.
- `ProgramTargets` Terlaksana dan Daftar Tindak Lanjut "laporan belum dikirim" menunggu TN-07.

## 5. Pekerjaan

- [ ] Draf laporan di server (`meeting_report_drafts`) + autosave; `snapshot` dibekukan saat kirim.
- [ ] Form: Terlaksana/Tidak Terlaksana (kategori + uraian), absensi H/I/S/A per anggota, materi disampaikan, jurnal, nilai/portofolio wajib (TN-06).
- [ ] Validasi isian wajib → daftar yang kosong; konfirmasi bila semua tidak hadir.
- [ ] Penanda Terlambat & Tanpa Presensi (baca `attendances`).
- [ ] Offline: simpan di localStorage, antrean kirim saat online (tanpa service worker dulu — tanya).
- [ ] Hubungkan Terlaksana ke `ProgramTargets` dan sumber tindak lanjut AD-15.

## 6. Rancangan data

| Tabel | Kolom |
|---|---|
| `meeting_report_drafts` | meeting_id, tutor_id, content (JSON), saved_at |
| `meeting_reports` | (ada) snapshot: result, not_held_category?, not_held_reason?, attendance[{student_id,status}], material, journal, flags[late, no_attendance] |

## 7. API dan halaman

- `GET/PUT /api/v1/tentor/meetings/{id}/report-draft` · `POST /api/v1/tentor/meetings/{id}/report` (kirim) · `GET …/reports` (riwayat versi + catatan)
- Halaman `/tentor/jadwal/{meeting}/laporan`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [ ] Terlaksana sebelum mulai ditolak; kirim sebelum selesai ditolak; Tidak Terlaksana sejak tanggal.
- [ ] Absensi tepat satu status per anggota aktif pada tanggal.
- [ ] Isian wajib kosong 422 berisi daftar.
- [ ] Lewat tenggat → Terlambat tapi diterima; tanpa presensi → Tanpa Presensi.
- [ ] Laporan terkirim tidak dapat diubah; Perlu Perbaikan → versi baru.
- [ ] Terlaksana masuk hitungan AD-03.

## 10. Pertanyaan terbuka

- Simpan offline cukup localStorage di halaman, atau perlu PWA/service worker?

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
