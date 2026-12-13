# PRD TN-04 — Pengunggahan Lampiran Kurikulum Sekolah

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-04 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/jadwal` |
| Task | TT4.2 |
| Status | ⬜ |
| Pasangan sisi Admin/Owner | AD-03.6 (tautan kurikulum di pemantauan target), AD-38 (aturan berkas) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-04 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk mengunggah kurikulum sekolah sebagai lampiran acuan pada program sekolah yang ditugaskan kepadanya. Unggahan ulang disimpan sebagai versi baru. Lampiran ini bukan kewajiban dokumen administrasi dan tidak memengaruhi status kelengkapan maupun bonus.

## 2. User story

**TN-04.1** Sebagai Tentor, saya ingin mengunggah kurikulum sekolah pada program yang saya ampu agar acuan pembelajaran sekolah tersimpan bersama program tersebut.

**TN-04.2** Sebagai Tentor, saya ingin mengunggah versi kurikulum yang lebih baru tanpa menghapus versi lama agar perubahan kurikulum sekolah dapat ditelusuri.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-04.1 | Tentor hanya dapat mengunggah lampiran pada program sekolah yang ditugaskan kepadanya. | ⬜ |  |
| AC-TN-04.2 | Unggahan ulang disimpan sebagai versi baru, dan versi lama tetap tersimpan. | ⬜ |  |
| AC-TN-04.3 | Lampiran kurikulum tidak memengaruhi status kelengkapan administrasi maupun bonus. | ⬜ |  |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- Belum ada. `ProgramTargets` menandai kurikulum ⏸ TN-04. Aturan berkas umum ada di `app/Domain/Files` (AD-38).

## 5. Pekerjaan

- [ ] Tabel `curriculum_attachments` (school_id, program_id, academic_year, version, file, uploaded_by).
- [ ] Hanya untuk kombinasi sekolah + program yang punya Pertemuan dengan Penugasan Sah tentor tersebut.
- [ ] Tidak tercatat sebagai kewajiban dokumen; tampil di panel target AD-03.

## 6. Rancangan data

| Tabel | Kolom |
|---|---|
| `curriculum_attachments` | school_id, program_id, academic_year, version, file_path, original_name, uploaded_by, uploaded_at |

## 7. API dan halaman

- `GET/POST /api/v1/tentor/curriculum-attachments` · halaman `/tentor/kurikulum`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [ ] Program yang tidak diampu → 403.
- [ ] Unggah ulang = versi baru.
- [ ] Status kelengkapan administrasi tidak berubah.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
