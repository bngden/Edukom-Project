# PRD TN-02 — Melihat Jadwal Mengajar dan Penugasan

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-02 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/jadwal` |
| Task | TT1.1 |
| Status | 🟡 |
| Pasangan sisi Admin/Owner | AD-08 (penerbitan), AD-09 (jadwal ulang/batal), AD-16/17 (pengganti), AD-13 (kegiatan penilaian) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-02 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan dashboard bagi Tentor untuk melihat seluruh Pertemuan terbit yang ditugaskan kepadanya, termasuk Pertemuan sebagai Tentor Pengganti. Setiap Pertemuan menampilkan sekolah, program, kelompok, tanggal, jam, nama tentor lain bila diajar dua tentor, status materi rencana, status laporan, dan kegiatan penilaian. Tentor menerima pemberitahuan saat jadwal terbit, berubah, dibatalkan, atau saat disahkan sebagai pengganti, dan dapat mengunduh jadwal resmi miliknya per sekolah dan semester sebagai pengganti dokumen Jadwal Pembelajaran.

## 2. User story

**TN-02.1** Sebagai Tentor, saya ingin melihat seluruh Pertemuan saya beserta sekolah, program, kelompok, tanggal, jam, dan rekan mengajar agar saya mengetahui tanggung jawab mengajar saya.

**TN-02.2** Sebagai Tentor, saya ingin melihat status materi rencana, laporan, dan kegiatan penilaian pada setiap Pertemuan agar saya mengetahui pekerjaan yang masih harus diselesaikan.

**TN-02.3** Sebagai Tentor, saya ingin menerima pemberitahuan saat jadwal terbit, berubah, dibatalkan, atau saat saya disahkan sebagai pengganti agar saya selalu memakai jadwal terbaru.

**TN-02.4** Sebagai Tentor, saya ingin mengunduh jadwal resmi saya per sekolah dan semester beserta jumlah minggu efektif agar saya tidak perlu menyusun dan mengunggah dokumen Jadwal Pembelajaran sendiri.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-02.1 | Tentor hanya melihat Pertemuan terbit yang memiliki Penugasan Sah atas namanya, beserta sekolah, program, kelompok, tanggal, jam, dan nama tentor lain bila Pertemuan diajar dua tentor. | ✅ | `TutorSchedule::meetings`, `GET /api/v1/tentor/meetings`, halaman `/tentor/jadwal` dan detail. Draf/Siap Terbit tidak tampil; milik tentor lain 404. |
| AC-TN-02.2 | Setiap Pertemuan menampilkan status materi rencana, status laporan, dan kegiatan penilaian yang berlaku. | 🟡 | Status laporan dan kegiatan penilaian tampil; status materi rencana ⏸ menunggu TN-03 (tampil "Belum tersedia"). |
| AC-TN-02.3 | Tentor menerima pemberitahuan saat jadwal baru terbit, dijadwalkan ulang, dibatalkan, atau saat ia disahkan sebagai pengganti. | 🟡 | Notifikasi terbit, jadwal ulang, dan batal ada; tautannya kini menuju `/tentor/jadwal` (`TentorNotificationLinks`). Notifikasi saat disahkan sebagai pengganti belum diverifikasi ⏸ (TT3.x). |
| AC-TN-02.4 | Tentor dapat mengunduh jadwal resmi miliknya per sekolah dan semester beserta jumlah minggu efektif. Unduhan ini menggantikan dokumen Jadwal Pembelajaran sehingga tidak perlu diunggah. | ✅ | `GET /api/v1/tentor/schedules/export` (cetak HTML/CSV) memuat jumlah minggu efektif = minggu kalender yang memuat Pertemuan Terbit tentor. |

## 4. Kondisi kode saat ini (branch `feat/TT1.1-jadwal-tentor`)

- `meetings`, `meeting_tutors`, `schedules` (AD-07/08), `MeetingChanges` (AD-09), `replacement_cases` (AD-16/17).
- Layout/rute `/tentor` dan `CurrentTutor` dari TT0.1; `TutorSchedule` (daftar, detail, unduhan), `TentorJadwalController`, `Web\Tentor\JadwalController`, view `tentor/jadwal` dan `tentor/jadwal-detail`; test `TentorScheduleTest`.

## 5. Pekerjaan

- [x] Fondasi (TT0.1): layout Tentor mobile-first, rute `role:tentor` prefix `/tentor`, `CurrentTutor` (User → Tutor) + guard data milik sendiri.
- [x] Domain `TutorSchedule::meetings(Tutor, from, to)` — hanya Terbit + Penugasan Sah atas nama tentor (termasuk sebagai pengganti; tentor asal yang sudah digantikan tidak melihatnya lagi).
- [x] Kartu Pertemuan: sekolah, program, kelompok, tanggal, jam, rekan, status materi (TN-03), status laporan (TN-07), kegiatan penilaian (AD-13).
- [x] Unduh jadwal resmi per sekolah + semester (HTML cetak/PDF browser + CSV) dengan jumlah minggu efektif.
- [x] Beranda Tentor: Pertemuan hari ini + pekerjaan tertunda (materi, laporan, presensi pulang, klarifikasi).

## 6. Rancangan data

Tidak ada tabel baru.

## 7. API dan halaman

- `GET /api/v1/tentor/meetings?from=&to=` · `GET /api/v1/tentor/meetings/{id}` · `GET /api/v1/tentor/schedules/export?school_id=&academic_year=&semester=&format=`
- Halaman `/tentor` (beranda), `/tentor/jadwal` (minggu/daftar), `/tentor/jadwal/{meeting}`

## 8. Ditunda / ketergantungan

- ⏸ Status materi rencana tampil setelah TN-03.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Hanya Pertemuan Terbit dengan Penugasan Sah atas namanya; Draf/Siap Terbit/milik tentor lain tidak tampil (404).
- [x] Pengganti melihat Pertemuan yang digantikan; tentor asal tidak.
- [x] Unduhan berisi minggu efektif sesuai kalender.
- [x] Matriks akses: semua peran selain tentor 403.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT1.1 selesai: AC-TN-02.1 dan 02.4 ✅; 02.2 dan 02.3 🟡 |
