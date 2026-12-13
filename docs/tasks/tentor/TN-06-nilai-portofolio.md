# PRD TN-06 — Pencatatan Nilai dan Portofolio Siswa

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-06 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/jadwal` |
| Task | TT2.4 |
| Status | ✅ |
| Pasangan sisi Admin/Owner | AD-13 (kegiatan penilaian), AD-14 (verifikasi laporan), OW (buka kembali laporan) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-06 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk mencatat nilai dan portofolio siswa berdasarkan kegiatan penilaian yang ditetapkan Admin pada Pertemuan yang ditugaskan kepadanya. Data yang diinputkan adalah nilai siswa dalam rentang yang berlaku dan/atau portofolio berupa catatan atau berkas hasil karya. Bila Pertemuan diajar dua tentor, setiap tentor mencatat pada laporannya sendiri. Perubahan nilai setelah laporan dikirim wajib disertai alasan.

## 2. User story

**TN-06.1** Sebagai Tentor, saya ingin melihat kegiatan penilaian dan siswa sasarannya pada Pertemuan saya agar saya mengetahui penilaian yang harus dilakukan.

**TN-06.2** Sebagai Tentor, saya ingin mencatat nilai setiap siswa dan mengunggah portofolio hasil karya agar hasil belajar siswa dapat direkap dan ditelusuri.

**TN-06.3** Sebagai Tentor, saya ingin mengubah nilai setelah laporan dikirim dengan menyertakan alasan agar koreksi nilai tetap tercatat.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-06.1 | Tentor hanya dapat mencatat nilai dan portofolio pada Pertemuan yang memiliki Penugasan Sah atas namanya, untuk siswa sasaran kegiatan penilaian. | ✅ | `TutorAssessments`; hanya siswa sasaran, Penugasan Sah lewat `CurrentTutor::meeting` |
| AC-TN-06.2 | Tentor dapat melihat kegiatan penilaian, tetapi tidak dapat mengubahnya. | ✅ | Tentor hanya membaca kegiatan; tidak ada endpoint ubah kegiatan |
| AC-TN-06.3 | Nilai harus berada dalam rentang yang berlaku. Nilai kosong dan nilai nol dibedakan pada tampilan dan rekap. | ✅ | Rentang 0–100 bulat (default Q); `score` null ≠ 0, tampil "Belum dinilai" |
| AC-TN-06.4 | Bila Pertemuan diajar dua tentor, setiap tentor mencatat nilai dan portofolio pada laporannya sendiri. | ✅ | `assessment_entries.tutor_id`, unik per tentor; `missingRequired` per tentor |
| AC-TN-06.5 | Perubahan nilai setelah laporan dikirim wajib disertai alasan dan tercatat. Nilai pada laporan yang sudah terverifikasi hanya dapat diubah setelah Owner membuka kembali laporan tersebut. | ✅ | Alasan wajib setelah kirim (422), tercatat di `assessment_entry_changes` + audit; terverifikasi 409 `REPORT_LOCKED`. Pembukaan kembali oleh Owner belum ada di sistem (OW). |

## 4. Kondisi kode saat ini (branch `feat/TT2.4-penilaian`)

- Tabel `assessment_activities`, `assessment_activity_meetings`, `assessment_entries` (score, portfolio_path); `AssessmentActivities::missingRequired()` dipakai laporan.

## 5. Pekerjaan

- [x] Tambah `assessment_entries.tutor_id` (+ unik activity/meeting/student/tutor), `note`, riwayat perubahan `assessment_entry_changes` (alasan).
- [x] Input nilai per siswa sasaran + unggah portofolio (aturan berkas AD-38).
- [x] Setelah laporan dikirim: wajib alasan; setelah terverifikasi: ditolak kecuali laporan dibuka kembali.
- [x] Rentang nilai dari parameter/konstanta (tanya).

## 6. Rancangan data

| Tabel | Kolom |
|---|---|
| `assessment_entries` | + tutor_id, portfolio_note?, updated_reason? |
| `assessment_entry_changes` | assessment_entry_id, before, after, reason, changed_by, changed_at |

## 7. API dan halaman

- `GET/PUT /api/v1/tentor/meetings/{id}/assessments` · `POST …/assessments/{entry}/portfolio`
- Bagian laporan di `/tentor/jadwal/{meeting}/laporan`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Siswa bukan sasaran ditolak.
- [x] Nilai di luar rentang 422; kosong vs 0 dibedakan di rekap.
- [x] Dua tentor mencatat terpisah.
- [x] Ubah setelah kirim tanpa alasan 422; setelah terverifikasi 409.

## 10. Pertanyaan terbuka

- Rentang nilai: dijawab default 0–100 bulat (konstanta `TutorAssessments::MIN/MAX`).

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT2.4 selesai |
