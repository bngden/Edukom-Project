# PRD OW-09 — Keputusan Pengadaan Aset

| Atribut | Nilai |
|---|---|
| Kode SRS | OW-09 (revisi 2026-12-07) |
| Peran | Owner |
| Menu | `/owner/pengadaan` (menu "Pengadaan Aset") |
| Task | TO3a |
| Status | ✅ selesai 2026-12-14 (branch `feat/TO3a-pengadaan-aset`) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § OW-09; koreksi desain `TASK_OWNER.md` tabel 4.1 ("Ditolak" final, alasan wajib) |
| Pasangan | AD-29 (pengajuan Admin), AD-28 (inventaris perangkat) |

## 1. Tujuan

Owner meninjau pengajuan pengadaan perangkat dari Admin, memutuskan Disetujui atau Ditolak, dan memantau penerimaan perangkat atas pengajuan yang disetujui.

## 2. User story

**OW-09.1** Melihat pengajuan yang menunggu keputusan beserta jenis perangkat, jumlah, alasan, dan lampiran.
**OW-09.2** Menyetujui dengan menetapkan spesifikasi, jumlah disetujui, dan perkiraan anggaran per item.
**OW-09.3** Menolak dengan alasan wajib.
**OW-09.4** Memantau penerimaan perangkat: Belum Diterima, Diterima Sebagian, Diterima Lengkap.

## 3. Acceptance criteria dan status

| Kode | Kriteria | Status | Rencana implementasi |
|---|---|---|---|
| AC-OW-09.1 | Owner menerima pemberitahuan pengajuan dan melihat daftar yang menunggu keputusan beserta jenis, jumlah, alasan, lampiran. | ✅ | Notifikasi `procurement_request.submitted` sudah ada (AD-29), diberi tautan ke halaman Owner. Daftar `/owner/pengadaan` (default Diajukan) dan detail. |
| AC-OW-09.2 | Owner memutuskan Disetujui atau Ditolak; penolakan wajib beralasan. | ✅ | `ProcurementDecisions::approve|reject`. Ditolak bersifat final (Admin membuat pengajuan baru atau menyalin). |
| AC-OW-09.3 | Pada Disetujui, Owner menetapkan spesifikasi dan jumlah disetujui, dan dapat mencatat perkiraan anggaran. | ✅ | Kolom baru per item: `specification`, `estimated_budget` (Rupiah). Jumlah disetujui 0..jumlah diajukan; minimal satu item > 0. |
| AC-OW-09.4 | Pengajuan yang sudah diputuskan tidak dapat diubah. Pembatalan keputusan hanya oleh Owner dengan alasan. | ✅ | `revoke`: kembali ke Diajukan, isian keputusan dikosongkan (tetap ada di riwayat perubahan). Ditolak bila sudah ada perangkat yang diterima atau sudah disalin. |
| AC-OW-09.5 | Owner memantau penerimaan: Belum Diterima, Diterima Sebagian, Diterima Lengkap. | ✅ | Kolom baru `devices.procurement_request_item_id` (boleh kosong). Penerimaan dihitung dari perangkat tertaut. Admin memilih pengajuan asal saat mendaftarkan perangkat; tidak boleh melebihi jumlah disetujui dan jenisnya harus sama. |
| AC-OW-09.6 | Owner menerima pengingat atas pengajuan yang belum diputuskan melewati batas waktu. | ✅ | Parameter `procurement_reminder_workdays` (bawaan 3 hari kerja). Perintah terjadwal, satu pengingat per pengajuan (`reminded_at`). |

## 4. Rancangan data, API, halaman

- **Migration (hanya menambah):** `procurement_requests.decided_by`, `reminded_at`; `procurement_request_items.specification`, `estimated_budget`; `devices.procurement_request_item_id`.
- **API (`role:owner`):** `GET /owner/procurement-requests`, `GET /owner/procurement-requests/{id}`, `POST .../{id}/approve|reject|revoke`, `GET .../{id}/attachments/{aid}`.
- **Halaman:** `/owner/pengadaan` (daftar + saring status), `/owner/pengadaan/{id}` (detail, form setuju/tolak/batalkan keputusan, progres penerimaan).
- **Sisi Admin:** `/admin/pengadaan` menampilkan keputusan, jumlah disetujui, dan progres penerimaan; form perangkat baru di inventaris punya pilihan "Pengajuan asal".
- **Notifikasi:** `procurement_request.approved|rejected|revoked` ke Admin; `procurement_request.reminder` ke Owner. **Audit:** `procurement_request.approved|rejected|revoked`.

## 5. Asumsi (menunggu koreksi)

- Jumlah disetujui tidak boleh melebihi jumlah diajukan.
- Pembatalan keputusan berlaku untuk Disetujui dan Ditolak; mengembalikan status ke Diajukan.
- Hari kerja dihitung Senin–Jumat tanpa kalender libur.

## 6. Test wajib

Satu test per AC, matriks akses (Admin/Tentor 403, tamu 401), tautan perangkat (jenis salah, melebihi jumlah, pengajuan belum disetujui), pengingat tidak ganda.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-14 | Dibuat dan selesai di TO3a |
