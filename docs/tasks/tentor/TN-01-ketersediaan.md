# PRD TN-01 — Pengisian Ketersediaan Waktu Mengajar

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-01 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/ketersediaan` |
| Task | TT1.2 |
| Status | ✅ |
| Pasangan sisi Admin/Owner | AD-07 (bahan penyusunan), AD-17 (rekomendasi pengganti), AD-15 (Perlu Ditinjau) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-01 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk mengisi dan mengonfirmasi waktu ketersediaannya mengajar. Data yang diinputkan adalah hari, jam mulai, jam selesai, tanggal mulai berlaku, tanggal akhir berlaku, dan catatan. Ketersediaan baru menggantikan ketersediaan lama hanya pada hari dan tanggal yang beririsan, dan ketersediaan lama tetap tersimpan. Ketersediaan menjadi bahan Admin dalam menyusun jadwal dan dalam rekomendasi calon pengganti, tetapi perubahannya tidak mengubah jadwal yang sudah terbit.

## 2. User story

**TN-01.1** Sebagai Tentor, saya ingin mengisi hari, jam mulai, jam selesai, dan periode berlaku ketersediaan saya beserta catatan agar Admin menyusun jadwal sesuai waktu yang saya nyatakan.

**TN-01.2** Sebagai Tentor, saya ingin mengonfirmasi ketersediaan melalui tindakan Simpan dan Konfirmasi agar ketersediaan yang dipakai Admin adalah yang sudah saya setujui.

**TN-01.3** Sebagai Tentor, saya ingin memperbarui ketersediaan tanpa menghapus riwayat sebelumnya agar perubahan waktu mengajar saya tercatat.

**TN-01.4** Sebagai Tentor, saya ingin ketersediaan saya dipakai dalam rekomendasi calon pengganti agar saya hanya diminta menggantikan pada waktu yang saya sanggupi.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-01.1 | Tentor hanya dapat mengisi ketersediaan atas namanya sendiri. | ✅ | `TutorAvailabilities`, `TentorAvailabilityTest` |
| AC-TN-01.2 | Hari, jam mulai, jam selesai, tanggal mulai, dan tanggal akhir wajib diisi. Sistem menolak jam selesai yang tidak lebih akhir dari jam mulai dan tanggal akhir yang mendahului tanggal mulai. | ✅ | `TutorAvailabilities`, `TentorAvailabilityTest` |
| AC-TN-01.3 | Tentor menyimpan ketersediaan melalui tindakan Simpan dan Konfirmasi. Ketersediaan baru menggantikan ketersediaan lama hanya pada hari dan tanggal yang beririsan, dan ketersediaan lama tetap tersimpan sebagai riwayat. | ✅ | `TutorAvailabilities`, `TentorAvailabilityTest` |
| AC-TN-01.4 | Perubahan ketersediaan tidak mengubah jadwal yang sudah terbit. Bila perubahan membuat tentor tidak tersedia pada Pertemuan yang sudah terbit, Admin menerima penanda Perlu Ditinjau pada Daftar Tindak Lanjut (AD-15). | ✅ | `TutorAvailabilities`, `TentorAvailabilityTest` |

## 4. Kondisi kode saat ini (branch `feat/TT1.2-ketersediaan`)

- Belum ada tabel ketersediaan. `ScheduleChecks` (AD-07) menganggap semua tentor **Belum Mengisi** dan meminta dasar koordinasi; `Replacements::candidates` (AD-17) belum memakai ketersediaan.

## 5. Pekerjaan

- [x] Tabel `tutor_availabilities` (berversi: baris baru menggantikan baris lama hanya pada hari + rentang tanggal yang beririsan; lama tetap tersimpan, `superseded_by`).
- [x] Domain `TutorAvailabilities::confirm()` (Simpan dan Konfirmasi), `::statusFor(Tutor, date, start, end)` → Tersedia / Tidak Tersedia / Belum Mengisi.
- [x] `ScheduleChecks` (pemeriksaan 5), `Schedules` (`availability_unconfirmed`), `ScheduleBoard::tutors`, dan urutan calon `Replacements::candidates` memakai ketersediaan. ⏸ `SubstituteRequests::candidatesFor` belum mengurutkan menurut ketersediaan.
- [x] Setelah konfirmasi: cari Pertemuan Terbit tentor yang kini di luar ketersediaan → `FollowUps` Perlu Ditinjau (AD-15).
- [x] Halaman `/tentor/ketersediaan`: grid Senin–Sabtu, form hari/jam/periode/catatan, riwayat versi.

## 6. Rancangan data

| Tabel | Kolom |
|---|---|
| `tutor_availabilities` | tutor_id, weekday (1–6), starts_at, ends_at, valid_from, valid_until, note?, confirmed_at, superseded_at?, created_by |

## 7. API dan halaman

- `GET /api/v1/tentor/availabilities` · `POST /api/v1/tentor/availabilities` (Simpan dan Konfirmasi, satu batch)
- Halaman `/tentor/ketersediaan`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Tentor lain tidak dapat melihat/mengisi.
- [x] Jam selesai ≤ jam mulai dan tanggal akhir < mulai → 422.
- [x] Irisan menggantikan sebagian, riwayat tetap.
- [x] Pertemuan Terbit di luar ketersediaan → tindak lanjut Admin; jadwal tidak berubah.
- [x] Pemeriksaan jadwal AD-07 membaca Tersedia/Tidak Tersedia.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT1.2 selesai: tabel `tutor_availabilities`, domain, API `/api/v1/tentor/availabilities`, halaman `/tentor/ketersediaan` |
