# PRD TN-03 — Pengisian Materi Rencana

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-03 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/jadwal` |
| Task | TT2.2 |
| Status | ✅ |
| Pasangan sisi Admin/Owner | AD-14 (verifikasi laporan), parameter `lesson_plan_deadline` (K5) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-03 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk mengisi materi rencana mengajar pada setiap Pertemuan yang ditugaskan kepadanya sebelum tenggat yang ditetapkan. Bila satu Pertemuan diajar dua tentor, setiap tentor mengisi materi rencananya sendiri dan dapat melihat milik rekannya. Materi rencana dapat diubah sampai laporan dikirim dan setiap penyimpanan tercatat. Tentor menerima pengingat bila materi belum terisi sampai tenggat, dan setelah pengganti disahkan, pengisian beralih kepada tentor pengganti.

## 2. User story

**TN-03.1** Sebagai Tentor, saya ingin mengisi dan mengubah materi rencana saya pada setiap Pertemuan sebelum laporan dikirim agar persiapan mengajar saya tercatat untuk kelompok dan tanggal yang tepat.

**TN-03.2** Sebagai Tentor, saya ingin melihat materi rencana rekan mengajar pada Pertemuan yang sama tanpa dapat mengubahnya agar pembagian materi kami selaras.

**TN-03.3** Sebagai Tentor, saya ingin menerima pengingat bila materi rencana belum terisi sampai tenggat agar persiapan saya tidak terlewat.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-03.1 | Tentor hanya dapat mengisi dan mengubah materi rencana miliknya. Materi rencana tentor lain pada Pertemuan yang sama dapat dilihat, tetapi tidak dapat diubah. | ✅ | `LessonPlans`, `TentorLessonPlanTest` |
| AC-TN-03.2 | Setiap penyimpanan materi rencana tercatat sebagai riwayat. | ✅ | `LessonPlans`, `TentorLessonPlanTest` |
| AC-TN-03.3 | Materi rencana yang belum diisi sampai tenggat diberi penanda Materi Belum Terisi, dan tentor menerima pengingat. | ✅ | `LessonPlans`, `TentorLessonPlanTest` |
| AC-TN-03.4 | Materi rencana dapat diubah sampai laporan Pertemuan dikirim, lalu terkunci. | ✅ | `LessonPlans`, `TentorLessonPlanTest` |
| AC-TN-03.5 | Setelah pengganti disahkan, tentor asal tidak dapat lagi mengisi materi rencana pada Pertemuan tersebut, dan tentor pengganti mengisi materi rencananya sendiri. | ✅ | `LessonPlans`, `TentorLessonPlanTest` |

## 4. Kondisi kode saat ini (branch `feat/TT2.2-materi-rencana`)

- Tabel `meeting_lesson_plans` (berversi) dan `lesson_plan_reminders` (satu pengingat per Pertemuan+tentor). Domain `App\Domain\Tutor\LessonPlans`; `TentorLessonPlanController`; bagian materi di `/tentor/jadwal/{meeting}`; penjadwal `edukom:lesson-plan-reminders` tiap jam. Terkunci bila ada laporan Pertemuan untuk Pertemuan itu (dihitung dinamis, tanpa kolom `locked_at`). Status materi muncul di daftar/detail jadwal (AC-TN-02.2).

## 5. Pekerjaan

- [x] Tabel `meeting_lesson_plans` (per meeting + tentor, berversi tiap simpan; `locked_at` saat laporan dikirim).
- [x] Domain `LessonPlans::save()` — tolak bila bukan Penugasan Sah tentor, bila laporan sudah dikirim, atau bila tentor sudah digantikan.
- [x] Penjadwal harian: tandai **Materi Belum Terisi** + notifikasi pengingat setelah tenggat.
- [x] Tampilkan materi rekan (baca saja) pada Pertemuan dua tentor.

## 6. Rancangan data

| Tabel | Kolom |
|---|---|
| `meeting_lesson_plans` | meeting_id, tutor_id, version, content (text), saved_at, locked_at? |

## 7. API dan halaman

- `GET/PUT /api/v1/tentor/meetings/{id}/lesson-plan`
- Bagian di halaman `/tentor/jadwal/{meeting}`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Materi rekan terlihat tapi PUT ke milik rekan 403.
- [x] Setiap simpan menambah versi.
- [x] Lewat tenggat → penanda + satu notifikasi pengingat.
- [x] Terkunci setelah laporan dikirim.
- [x] Tentor asal ditolak setelah pengganti disahkan.

## 10. Pertanyaan terbuka

- Tenggat K5 (H-1 23.59 WIB) sudah final?

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT2.2 selesai |
