# PRD OW-06 — Pembukaan Kembali Laporan Pertemuan Terverifikasi

| Atribut | Nilai |
|---|---|
| Kode SRS | OW-06 (revisi 2026-12-07) |
| Peran | Owner |
| Menu | `/owner/pembelajaran` (menu "Pembelajaran"; OW-10 menambah ringkasan di halaman yang sama) |
| Task | TO3b |
| Status | ✅ selesai 2026-12-14 (branch `feat/TO3b-buka-kembali-laporan`) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § OW-06; dialog "Buka Kembali Laporan" di Stitch sudah sesuai (`TASK_OWNER.md` Fase 3) |
| Pasangan | AD-14 (verifikasi Admin, AC-14.4), TN-07 (laporan Tentor) |

## 1. Tujuan

Owner dapat membuka kembali laporan Pertemuan yang sudah Terverifikasi bila ditemukan kekeliruan, tanpa menghilangkan versi terverifikasi sebelumnya.

## 2. User story

**OW-06.1** Membuka kembali laporan Terverifikasi dengan alasan.
**OW-06.2** Versi terverifikasi tetap tersimpan sebagai riwayat.
**OW-06.3** Tentor pemilik laporan dan Admin diberi tahu beserta alasan.

## 3. Acceptance criteria dan status

| Kode | Kriteria | Status | Implementasi |
|---|---|---|---|
| AC-OW-06.1 | Hanya Owner yang dapat membuka kembali laporan Terverifikasi; alasan wajib. | ✅ | `MeetingReportReopening::reopen`; `role:owner`; bukan Terverifikasi → 409 `REPORT_NOT_VERIFIED`; bukan versi terbaru → 409 `NOT_LATEST_VERSION`. |
| AC-OW-06.2 | Menghasilkan versi baru Perlu Perbaikan; versi terverifikasi tetap tersimpan. | ✅ | Baris `meeting_reports` baru (`version`+1, isi disalin dari versi asal, `reopened_from_id`); versi lama tidak diubah. Tentor memperbaiki lewat formulir laporan yang sudah ada, kirim ulang menjadi versi berikutnya (Menunggu Verifikasi). |
| AC-OW-06.3 | Tentor pemilik laporan dan Admin menerima pemberitahuan beserta alasan. | ✅ | Event `meeting_report.reopened` ke tentor (tautan ke formulir laporan) dan Admin (antrean Perlu Perbaikan). Alasan tampil sebagai catatan di formulir tentor. |

## 4. Rancangan

- **Migration (hanya menambah):** `meeting_reports.reopened_from_id`, `reopened_by`, `reopened_at`, `reopen_reason`.
- **API (`role:owner`):** `GET /owner/meeting-reports` (filter `status`, `school_id`, `tutor_id`), `GET /owner/meeting-reports/{id}`, `POST /owner/meeting-reports/{id}/reopen`.
- **Halaman:** `/owner/pembelajaran` (daftar laporan, bawaan Terverifikasi), `/owner/pembelajaran/laporan/{id}` (isi saat dikirim, riwayat versi, dialog Buka kembali).
- **Audit:** `meeting_report.reopened` (alasan tersimpan).

## 5. Asumsi (menunggu koreksi)

- Hanya versi terbaru yang dapat dibuka; laporan yang sudah dibuka tidak dapat dibuka dua kali.
- Pembukaan kembali tidak mengubah presensi atau honorarium (selaras AC-14.6).

## 6. Test wajib

Satu test per AC, Admin tidak dapat memutuskan versi yang dibuka kembali, alur kirim ulang lalu verifikasi, halaman web, matriks akses (Admin/Tentor/Kurir 403, tamu 401).

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-14 | Dibuat dan selesai di TO3b |
