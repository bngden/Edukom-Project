# PRD TN-11 — Pemilihan Calon Tentor Pengganti

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-11 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/izin` |
| Task | TT3.2 |
| Status | 🟡 |
| Pasangan sisi Admin/Owner | AD-16, AD-17, AD-18, AD-37 (jarak) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-11 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor yang mengajukan izin untuk memilih calon tentor pengganti. Sistem menyarankan tentor aktif yang tidak bentrok jadwal, diurutkan berdasarkan ketersediaan lalu jarak terdekat ke sekolah, dengan peringatan bila jeda antarsekolah calon tidak mencukupi, tanpa menampilkan alamat calon. Pada izin terencana, permintaan dikirim kepada satu calon pada satu waktu; pada izin mendesak, permintaan dapat dikirim kepada beberapa calon sekaligus. Bila calon menerima, kasus diteruskan kepada Admin; bila tidak ada calon yang menerima, kasus menjadi Perlu Tindak Lanjut.

## 2. User story

**TN-11.1** Sebagai Tentor, saya ingin melihat daftar calon pengganti yang tersedia dan diurutkan berdasarkan ketersediaan dan jarak agar saya memilih calon yang paling mungkin menerima.

**TN-11.2** Sebagai Tentor, saya ingin melihat peringatan bila jeda waktu calon antara dua sekolah tidak mencukupi agar saya tidak meminta calon yang tidak mungkin hadir tepat waktu.

**TN-11.3** Sebagai Tentor, saya ingin mengirim permintaan kepada satu calon pada izin terencana atau beberapa calon sekaligus pada izin mendesak agar pengganti diperoleh secepat mungkin.

**TN-11.4** Sebagai Tentor, saya ingin kasus diteruskan kepada Admin saat calon menerima, atau ditandai Perlu Tindak Lanjut bila tidak ada calon, agar Pertemuan saya tetap ditangani.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-11.1 | Daftar calon hanya berisi tentor aktif yang tidak bentrok jadwal dan belum ditugaskan pada Pertemuan yang sama. | 🟡 | `Replacements::candidates` + `scheduleProblems` sudah memfilter tentor aktif & bentrok. |
| AC-TN-11.2 | Daftar diurutkan berdasarkan ketersediaan, kemudian jarak terdekat ke sekolah. Sistem hanya menampilkan nama dan perkiraan jarak, tanpa alamat calon. | 🟡 | Jarak dari `TutorDistances`; urutan ketersediaan menunggu TN-01; respons harus tanpa alamat. |
| AC-TN-11.3 | Sistem menampilkan peringatan bila jeda waktu calon antara dua sekolah tidak mencukupi. | 🟡 | Parameter `inter_school_gap_warning_minutes` + pemeriksaan jeda ada. |
| AC-TN-11.4 | Pada izin terencana, permintaan dikirim kepada satu calon pada satu waktu. Pada izin mendesak, permintaan dapat dikirim kepada beberapa calon sekaligus dan calon pertama yang menerima yang dipakai. | 🟡 | `SubstituteRequests::send(candidate, caseIds)` ada; aturan satu-calon (terencana) vs banyak (mendesak) perlu ditegakkan. |
| AC-TN-11.5 | Bila calon menerima, kasus diteruskan kepada Admin untuk disahkan. Bila tidak ada calon atau seluruh calon menolak, kasus menjadi Perlu Tindak Lanjut, dan tentor dapat menandai kondisi tanpa pengganti secara manual. | 🟡 | `NoSubstitute` menandai Perlu Tindak Lanjut; tombol "tanpa pengganti" dari Tentor belum. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- `Replacements`, `SubstituteRequests`, `NoSubstitute`, `TutorDistances` (dibangun AD-16–AD-18, AD-37).

## 5. Pekerjaan

- [ ] Endpoint calon untuk Tentor (nama + perkiraan jarak + peringatan jeda saja).
- [ ] Kirim permintaan: terencana satu per satu; mendesak beberapa sekaligus, pertama menerima dipakai.
- [ ] Tandai tanpa pengganti secara manual.

## 6. Rancangan data

Tidak ada tabel baru.

## 7. API dan halaman

- `GET /api/v1/tentor/leave-requests/{id}/candidates` · `POST …/substitute-requests` · `POST …/no-substitute`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [ ] Respons tidak memuat alamat/koordinat.
- [ ] Terencana: permintaan kedua ditolak selama yang pertama menunggu.
- [ ] Mendesak: penerima pertama dipakai, lainnya dibatalkan.
- [ ] Semua menolak → Perlu Tindak Lanjut.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
