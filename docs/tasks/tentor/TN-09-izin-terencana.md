# PRD TN-09 — Pengajuan Izin Terencana

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-09 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/izin` |
| Task | TT3.1 |
| Status | ✅ |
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
| AC-TN-09.1 | Tentor memilih Pertemuan miliknya yang sudah terbit dan belum berlangsung, mengisi alasan, lalu mengajukan izin. | ✅ | `LeaveRequests::submit`, halaman `/tentor/izin`, `POST /api/v1/tentor/leave-requests` (TT3.1). |
| AC-TN-09.2 | Izin yang diajukan setelah batas waktu izin terencana diarahkan ke izin mendesak (TN-10). | ✅ | Jenis ditetapkan server dari `planned_leave_deadline` dengan jam server; layar hanya memberi petunjuk. |
| AC-TN-09.3 | Setelah mengajukan, tentor melanjutkan dengan memilih calon pengganti (TN-11). | ✅ | Tombol "Pilih calon pengganti" di `/tentor/izin` menuju `/tentor/izin/{id}/calon` (TT3.2). |
| AC-TN-09.4 | Selama Admin belum memutuskan, penugasan tidak berubah. | ✅ | Penugasan baru berubah saat Admin mengesahkan (`Replacements::approveMany`). |
| AC-TN-09.5 | Tentor dapat menarik pengajuan selama belum disetujui, dan calon pengganti yang sudah diminta menerima pemberitahuan. | ✅ | `LeaveRequests::withdraw`; permintaan ke calon dibatalkan dan calon diberi tahu. |
| AC-TN-09.6 | Satu Pertemuan hanya dapat berada pada satu pengajuan izin yang masih aktif. | ✅ | 409 `LEAVE_ALREADY_ACTIVE` bila Pertemuan masih di kasus terbuka. |
| AC-TN-09.7 | Tentor Pengganti tidak dapat mengajukan izin atas Pertemuan yang ia gantikan, dan perubahan atas Pertemuan tersebut dilakukan melalui Admin. | ✅ | 409 `SUBSTITUTE_CANNOT_LEAVE`. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- Tabel `leave_requests`, `replacement_cases` (cause, leave_request_id, status); parameter `planned_leave_deadline`. Belum ada fungsi domain pembuatan izin dari Tentor.

## 5. Pekerjaan

- [x] Domain `LeaveRequests::submit(Tutor, meetingIds, reason, attachment?)` → menentukan terencana/mendesak dari `planned_leave_deadline`, membuat satu `replacement_case` per Pertemuan.
- [x] Tolak Pertemuan yang sudah berlangsung, bukan miliknya, sudah punya pengajuan aktif, atau yang ia gantikan.
- [x] `LeaveRequests::withdraw()` selama belum disetujui + beri tahu calon yang sudah diminta.
- [x] Halaman `/tentor/izin/baru` → lanjut ke pemilihan calon (TN-11).

## 6. Rancangan data

`leave_requests`: + `withdrawn_at`; indeks aktif per meeting di `replacement_cases`.

## 7. API dan halaman

- `POST /api/v1/tentor/leave-requests` · `POST /api/v1/tentor/leave-requests/{id}/withdraw`
- Halaman `/tentor/izin`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Lewat batas → dialihkan ke mendesak.
- [x] Satu Pertemuan satu pengajuan aktif.
- [x] Pengganti tidak dapat izin atas Pertemuan yang ia gantikan.
- [x] Tarik pengajuan memberi tahu calon.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT3.1: pengajuan, tarik, halaman `/tentor/izin`; AC-09.3 menunggu TT3.2 |
| 2026-12-13 | TT3.2: AC-09.3 terpenuhi |
