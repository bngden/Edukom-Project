# PRD AD-29 — Pengajuan Pengadaan Aset

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-29 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/pengadaan` |
| Task | TA3.3 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-29 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk mengajukan pengadaan perangkat atau aksesoris baru kepada Owner. Pengajuan memuat satu atau beberapa kebutuhan barang, masing-masing berisi jenis perangkat, jumlah, dan alasan atau kondisi stok, serta lampiran pendukung. Sistem memperingatkan Admin bila stok tersedia di bawah batas minimum atau bila sudah ada pengajuan serupa yang menunggu. Admin dapat mengubah atau membatalkan pengajuan selama belum diputuskan dan menerima pemberitahuan keputusan Owner, sedangkan merek, tipe, dan spesifikasi akhir ditetapkan Owner.

## 2. User story

**AD-29.1** Sebagai Admin, saya ingin mengajukan kebutuhan pengadaan beserta jenis perangkat, jumlah, alasan, dan lampiran agar Owner dapat meninjau dan memutuskan pembelian.

**AD-29.2** Sebagai Admin, saya ingin menerima peringatan stok di bawah batas minimum dan peringatan pengajuan serupa yang masih menunggu agar pengajuan saya tepat waktu dan tidak ganda.

**AD-29.3** Sebagai Admin, saya ingin mengubah atau membatalkan pengajuan selama belum diputuskan dan menyalin pengajuan yang ditolak agar pengajuan dapat diperbaiki dengan mudah.

**AD-29.4** Sebagai Admin, saya ingin menerima pemberitahuan keputusan Owner dan menyaring daftar pengajuan agar saya dapat menindaklanjuti pengajuan yang disetujui.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-29.1 | Admin membuat dan mengirim pengajuan. Setelah dikirim, pengajuan berstatus Diajukan, memperoleh nomor pengajuan, dan diteruskan kepada Owner. | ✅ | Form `/admin/pengadaan` dan `POST /api/v1/procurement-requests`; status Diajukan, nomor `PGD-xxxxxx`, lampiran PDF/JPG/PNG, notifikasi ke Owner. |
| AC-AD-29.2 | Sistem menampilkan peringatan kepada Admin ketika jumlah perangkat yang tersedia berada di bawah batas stok minimum. | ✅ | Parameter baru `min_device_stock` (grup Operasional, kosong = peringatan nonaktif; Owner mengisi di Parameter Kebijakan). Menghitung perangkat berstatus Tersedia per jenis. |
| AC-AD-29.3 | Sistem memperingatkan bila sudah ada pengajuan lain yang masih menunggu untuk jenis perangkat yang sama, tanpa menghalangi pengajuan. | ✅ | Peringatan `pending_similar` memuat nomor pengajuan Diajukan lain; tidak menghalangi. |
| AC-AD-29.4 | Admin dapat mengubah atau membatalkan pengajuan selama belum diputuskan. Pengajuan yang ditolak tidak diubah, tetapi dapat disalin menjadi pengajuan baru. | ✅ | Ubah/batal hanya saat Diajukan (409 `REQUEST_NOT_OPEN`); salin pengajuan Ditolak (`copied_from_id`). Status Ditolak diisi modul Owner. |
| AC-AD-29.5 | Admin menerima pemberitahuan keputusan Owner dan dapat menyaring daftar pengajuan berdasarkan status, jenis perangkat, dan tanggal. | ✅ | Saring status/jenis/tanggal ✅. Pemberitahuan keputusan Owner ✅ (TO3a: `procurement_request.approved/rejected/revoked`); progres penerimaan tampil di `/admin/pengadaan`. |

## 4. Kondisi kode saat ini

TA3.3 (2026-12-13): `App\Domain\Procurement\ProcurementRequests`, model `ProcurementRequest*`, enum `ProcurementStatus`, API `/api/v1/procurement-requests`, halaman `/admin/pengadaan`. Sisi keputusan Owner (OW-09) belum dibangun.

## 5. Ketergantungan

- AD-34; ❌ OW-09

## 6. Rancangan data, API, dan halaman

- **Tabel:** `procurement_requests` (number, status, note, copied_from_id, submitted_by/at, cancelled_at, decided_at, decision_note), `procurement_request_items` (device_type_id, quantity, reason, approved_quantity — diisi Owner), `procurement_request_attachments`.
- **API (`role:admin`):** `GET|POST /procurement-requests`, `GET /procurement-requests/warnings`, `GET|PATCH /{id}`, `POST /{id}/cancel|copy`, `GET /{id}/attachments/{aid}`.
- **Halaman:** `/admin/pengadaan` (daftar, saring, dialog buat/ubah, batalkan, salin).
- **Notifikasi:** `procurement_request.submitted|cancelled` ke Owner. **Audit:** `procurement_request.submitted|updated|cancelled`.

## 7. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.

## 8. Pertanyaan terbuka

- Batas stok minimum memakai parameter baru `min_device_stock` (satu angka untuk semua jenis); Owner bisa meminta per jenis.
- Pemberitahuan keputusan, status Disetujui/Ditolak, jumlah disetujui: menunggu OW-09.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-13 | TA3.3: AC-29.1–29.4 ✅; AC-29.5 🟡 (pemberitahuan keputusan menunggu OW-09); rancangan diisi |
