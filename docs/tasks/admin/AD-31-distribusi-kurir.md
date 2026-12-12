# PRD AD-31 — Penugasan Distribusi Perangkat kepada Kurir

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-31 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/distribusi` |
| Task | TA3.4 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-31 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk membuat penugasan distribusi perangkat kepada Kurir yang terkait dengan Pertemuan yang sudah terbit, berdasarkan kebutuhan distribusi perangkat yang terbentuk saat jadwal diterbitkan. Data penugasan memuat jenis kegiatan (Pengantaran, Penjemputan, atau Pengantaran Unit Cadangan), sekolah tujuan, Pertemuan terkait, tanggal dan waktu pelaksanaan, Kurir yang ditunjuk, dan daftar unit perangkat. Sistem hanya menawarkan unit yang layak dan tidak bentrok pemakaiannya. Admin dapat mengubah, mengganti Kurir, atau membatalkan penugasan sesuai tahapnya, membuat penugasan langsung dari laporan kendala, dan menerima informasi bila jadwal terkait berubah.

## 2. User story

**AD-31.1** Sebagai Admin, saya ingin membuat penugasan Kurir yang terkait dengan Pertemuan terbit beserta jenis kegiatan, sekolah, waktu, dan daftar unit agar instruksi pengantaran dan penjemputan jelas.

**AD-31.2** Sebagai Admin, saya ingin sistem hanya menawarkan unit yang layak dan tidak dialokasikan pada waktu yang bertumpang tindih agar pemakaian perangkat tidak bentrok.

**AD-31.3** Sebagai Admin, saya ingin mengubah rincian, mengganti Kurir, atau membatalkan penugasan sesuai tahapnya agar penugasan mengikuti perubahan di lapangan.

**AD-31.4** Sebagai Admin, saya ingin membuat penugasan unit cadangan atau penjemputan langsung dari laporan kendala yang dikonfirmasi dan menerima informasi saat jadwal terkait berubah agar penanganan perangkat cepat.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-31.1 | Penugasan wajib dikaitkan dengan satu atau beberapa Pertemuan terbit pada sekolah tujuan dan memenuhi kebutuhan distribusi perangkat yang terbentuk saat jadwal diterbitkan. | ✅ | Penugasan memilih Pertemuan terbit di sekolah tujuan; kebutuhan laptop (`ScheduleBoard::meetingNeeds`) wajib dipenuhi bila sekolah memakai Laptop Edukom. |
| AC-AD-31.2 | Untuk pengantaran, hanya perangkat berstatus Tersedia yang dapat dipilih. Untuk penjemputan, hanya perangkat yang berada di sekolah tujuan yang dapat dipilih. | ✅ | Pengantaran: Tersedia; penjemputan: Terdistribusi di sekolah tujuan (`eligibleDevices`). |
| AC-AD-31.3 | Perangkat yang rusak, sedang diperbaiki, hilang, nonaktif, atau sudah dialokasikan pada waktu yang bertumpang tindih tidak dapat dipilih untuk pengantaran. | ✅ | Rusak/Perbaikan/Hilang/Nonaktif dan unit teralokasi pada rentang waktu bertumpang tindih ditolak 422. |
| AC-AD-31.4 | Hanya Kurir aktif yang dapat ditunjuk, dan Kurir menerima pemberitahuan penugasan. | ✅ | Hanya pengguna Kurir aktif; notifikasi `distribution.assigned`. |
| AC-AD-31.5 | Status penugasan adalah Ditugaskan, Sedang Berjalan, Selesai, dan Dibatalkan. | ✅ | Enum `DistributionStatus`: Ditugaskan, Sedang Berjalan, Selesai, Dibatalkan. |
| AC-AD-31.6 | Selama belum berjalan, Admin dapat mengubah rincian, mengganti Kurir, atau membatalkan penugasan dengan alasan. Setelah berjalan, Admin hanya dapat mengganti Kurir atau mengeluarkan dan mengganti unit yang belum dipindai. | ✅ | Ubah/batal (alasan wajib) hanya Ditugaskan; ganti Kurir saat aktif; setelah berjalan hanya mengeluarkan/menambah unit belum dipindai. |
| AC-AD-31.7 | Admin dapat membuat penugasan pengantaran unit cadangan atau penjemputan langsung dari laporan kendala yang dikonfirmasi. | ✅ | `source_issue_id` pada penugasan: pengantaran cadangan atau penjemputan unit pada laporan yang dikonfirmasi; sekolah harus sama (TA3.5). |
| AC-AD-31.8 | Bila jadwal yang terkait penugasan berubah, Admin menerima informasi perubahan dan memutuskan penyesuaian penugasan. | ✅ | `MeetingChanges` memanggil `DistributionAssignments::meetingChanged`: rentang dihitung ulang, Admin diberi tahu, ditandai "Jadwal berubah" sampai ditinjau. |

## 4. Kondisi kode saat ini

TA3.4 (2026-12-13): sisi Admin selesai. Sisi Kurir (KR-02/KR-03: mulai, pindai, laporan) belum ada modulnya; metode `start/scan/rejectScan/reportNotFound/complete` sudah di domain dan diuji.

## 5. Ketergantungan

- AD-08, AD-30; ❌ KR-01–KR-03

## 6. Rancangan data, API, dan halaman

- **Tabel:** `distribution_assignments`, `distribution_assignment_meetings`, `distribution_assignment_units`.
- **API (`role:admin`):** `/api/v1/distribution-assignments` (index, store, show, update, `/eligible-devices`, `/{id}/courier|cancel|units|schedule-acknowledged`, `/units/{u}/remove`).
- **Halaman:** `/admin/distribusi` (daftar+filter), `/buat`, `/{id}` (pantau).
- **Domain:** `App\Domain\Distribution\DistributionAssignments`; `InventoryDeviceCounts` menggantikan `NullDeviceCounts` untuk Kesiapan Operasional (AD-10).
- Audit `distribution.*`.

## 7. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.

## 8. Pertanyaan terbuka

- Belum ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-13 | TA3.4: AC-31.1–31.6, 31.8 ✅; AC-31.7 ⏸ menunggu AD-33; rancangan diisi |
| 2026-12-13 | TA3.5: AC-31.7 ✅ |
