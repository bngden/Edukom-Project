# PRD TN-09 — Pengajuan Izin Terencana

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-09 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/izin` |
| Task | TT3.1 |
| Status | 🟡 |
| Pasangan sisi Admin/Owner | AD-16 (peninjauan izin), AD-17, AD-19 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-09 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk mengajukan izin tidak mengajar secara terencana, yaitu izin yang diajukan sebelum batas waktu izin terencana yang ditetapkan Owner. Tentor memilih satu atau beberapa Pertemuan miliknya yang sudah terbit dan belum berlangsung, mengisi alasan, dan melampirkan bukti bila ada, lalu melanjutkan dengan memilih calon pengganti. Setiap Pertemuan yang diajukan membentuk satu Kasus Penggantian, dan penugasan tidak berubah sebelum Admin memutuskan. Tentor dapat menarik pengajuan selama belum disetujui.

## 2. User story

**TN-09.1** Sebagai Tentor, saya ingin memilih satu atau beberapa Pertemuan dan mengisi alasan serta bukti izin agar saya dapat tidak mengajar tanpa mengganggu sekolah mitra.

**TN-09.2** Sebagai Tentor, saya ingin langsung melanjutkan ke pemilihan calon pengganti setelah mengajukan izin agar Pertemuan saya segera memperoleh pelaksana.

**TN-09.3** Sebagai Tentor, saya ingin menarik pengajuan izin yang belum disetujui dan calon yang sudah diminta ikut diberi tahu agar rencana saya dapat berubah tanpa membingungkan pihak lain.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-09.1 | Tentor memilih Pertemuan miliknya yang sudah terbit dan belum berlangsung, mengisi alasan, lalu mengajukan izin. | ⬜ |  |
| AC-TN-09.2 | Izin yang diajukan setelah batas waktu izin terencana diarahkan ke izin mendesak (TN-10). | ⬜ |  |
| AC-TN-09.3 | Setelah mengajukan, tentor melanjutkan dengan memilih calon pengganti (TN-11). | ⬜ |  |
| AC-TN-09.4 | Selama Admin belum memutuskan, penugasan tidak berubah. | ✅ | Penugasan baru berubah saat Admin mengesahkan (`Replacements::approveMany`). |
| AC-TN-09.5 | Tentor dapat menarik pengajuan selama belum disetujui, dan calon pengganti yang sudah diminta menerima pemberitahuan. | ⬜ |  |
| AC-TN-09.6 | Satu Pertemuan hanya dapat berada pada satu pengajuan izin yang masih aktif. | ⬜ |  |
| AC-TN-09.7 | Tentor Pengganti tidak dapat mengajukan izin atas Pertemuan yang ia gantikan, dan perubahan atas Pertemuan tersebut dilakukan melalui Admin. | ⬜ |  |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- Tabel `leave_requests`, `replacement_cases` (cause, leave_request_id, status); parameter `planned_leave_deadline`. Belum ada fungsi domain pembuatan izin dari Tentor.

## 5. Pekerjaan

- [ ] Domain `LeaveRequests::submit(Tutor, meetingIds, reason, attachment?)` → menentukan terencana/mendesak dari `planned_leave_deadline`, membuat satu `replacement_case` per Pertemuan.
- [ ] Tolak Pertemuan yang sudah berlangsung, bukan miliknya, sudah punya pengajuan aktif, atau yang ia gantikan.
- [ ] `LeaveRequests::withdraw()` selama belum disetujui + beri tahu calon yang sudah diminta.
- [ ] Halaman `/tentor/izin/baru` → lanjut ke pemilihan calon (TN-11).

## 6. Rancangan data

`leave_requests`: + `withdrawn_at`; indeks aktif per meeting di `replacement_cases`.

## 7. API dan halaman

- `POST /api/v1/tentor/leave-requests` · `POST /api/v1/tentor/leave-requests/{id}/withdraw`
- Halaman `/tentor/izin`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [ ] Lewat batas → dialihkan ke mendesak.
- [ ] Satu Pertemuan satu pengajuan aktif.
- [ ] Pengganti tidak dapat izin atas Pertemuan yang ia gantikan.
- [ ] Tarik pengajuan memberi tahu calon.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
