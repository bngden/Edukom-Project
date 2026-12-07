# PRD AD-31 — Penugasan Distribusi Perangkat kepada Kurir

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-31 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/distribusi` |
| Task | TA3.4 |
| Status | ⬜ |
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
| AC-AD-31.1 | Penugasan wajib dikaitkan dengan satu atau beberapa Pertemuan terbit pada sekolah tujuan dan memenuhi kebutuhan distribusi perangkat yang terbentuk saat jadwal diterbitkan. | ⬜ |  |
| AC-AD-31.2 | Untuk pengantaran, hanya perangkat berstatus Tersedia yang dapat dipilih. Untuk penjemputan, hanya perangkat yang berada di sekolah tujuan yang dapat dipilih. | ⬜ |  |
| AC-AD-31.3 | Perangkat yang rusak, sedang diperbaiki, hilang, nonaktif, atau sudah dialokasikan pada waktu yang bertumpang tindih tidak dapat dipilih untuk pengantaran. | ⬜ |  |
| AC-AD-31.4 | Hanya Kurir aktif yang dapat ditunjuk, dan Kurir menerima pemberitahuan penugasan. | ⬜ |  |
| AC-AD-31.5 | Status penugasan adalah Ditugaskan, Sedang Berjalan, Selesai, dan Dibatalkan. | ⬜ |  |
| AC-AD-31.6 | Selama belum berjalan, Admin dapat mengubah rincian, mengganti Kurir, atau membatalkan penugasan dengan alasan. Setelah berjalan, Admin hanya dapat mengganti Kurir atau mengeluarkan dan mengganti unit yang belum dipindai. | ⬜ |  |
| AC-AD-31.7 | Admin dapat membuat penugasan pengantaran unit cadangan atau penjemputan langsung dari laporan kendala yang dikonfirmasi. | ⬜ |  |
| AC-AD-31.8 | Bila jadwal yang terkait penugasan berubah, Admin menerima informasi perubahan dan memutuskan penyesuaian penugasan. | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

## 5. Ketergantungan

- AD-08, AD-30; ❌ KR-01–KR-03

## 6. Rancangan data, API, dan halaman

Disusun di awal task (rencana agent → persetujuan user), lalu ditulis di bagian ini sebelum kode dibuat:
- tabel dan kolom (ikuti konvensi `CLAUDE.md`: uang integer, `DATE`/`DATETIME(6)`, data induk tidak dihapus);
- endpoint `/api/v1/...` (`role:admin`, FormRequest, Resource) dan halaman Blade yang memanggil Domain yang sama;
- event notifikasi dan aksi audit (`<subjek>.<kejadian>`).

## 7. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.

## 8. Pertanyaan terbuka

- Belum ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
