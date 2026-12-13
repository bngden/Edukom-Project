# PRD AD-35 — Pencarian dan Ekspor Laporan Administrasi

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-35 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/laporan-ekspor` |
| Task | TA7.3 |
| Status | ✅ Selesai |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-35 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk mencari, menyaring, dan mengekspor laporan rinci, yaitu laporan peserta, jadwal, realisasi Pertemuan, dan kelengkapan dokumen tentor, dengan penyaring periode, sekolah, kelas atau kelompok, tentor, dan status. Ekspor tersedia dalam bentuk lembar kerja dan dokumen siap cetak yang memuat judul, penyaring, nama pengekspor, dan waktu ekspor. Ketentuan ekspor ini juga berlaku bagi ekspor pada dashboard Owner. Bila data terlalu banyak, berkas ekspor disiapkan terlebih dahulu dan pengguna diberi tahu saat berkas siap diunduh.

## 2. User story

**AD-35.1** Sebagai Admin, saya ingin memilih jenis laporan dan menyaringnya berdasarkan periode, sekolah, kelas atau kelompok, tentor, dan status agar data yang saya berikan sesuai permintaan.

**AD-35.2** Sebagai Admin, saya ingin mengekspor laporan ke lembar kerja atau dokumen siap cetak yang memuat judul, penyaring, nama pengekspor, dan waktu ekspor agar laporan mudah dibagikan dan dapat ditelusuri asalnya.

**AD-35.3** Sebagai Admin, saya ingin ekspor data yang besar disiapkan terlebih dahulu lalu saya diberi tahu saat siap diunduh agar saya tidak perlu menunggu di halaman.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-35.1 | Laporan peserta memuat sekolah, tahun ajaran, kelas, kelompok, nama siswa, NIS, dan NISN. | ✅ | Dites di `ReportExportTest`. |
| AC-AD-35.2 | Laporan jadwal memuat sekolah, program, kelompok, tentor, tanggal, jam, status, dan penerbit jadwal. | ✅ | Dites di `ReportExportTest`. |
| AC-AD-35.3 | Laporan realisasi memuat sekolah, kelompok, Pertemuan, tentor, hasil pelaksanaan, status laporan, keterlambatan, pemeriksa, dan jumlah siswa hadir. | ✅ | Dites di `ReportExportTest`. |
| AC-AD-35.4 | Laporan kelengkapan dokumen memuat tentor, jenis dokumen, periode, cakupan, tenggat, status, waktu unggah pertama, dan keterangan keterlambatan. | ✅ | Dites di `ReportExportTest`. |
| AC-AD-35.5 | Hasil mengikuti seluruh penyaring yang dipilih, menampilkan keterangan Hasil Kosong bila tidak ada data, dan dapat diekspor. | ✅ | Dites di `ReportExportTest`. |
| AC-AD-35.6 | Ekspor tersedia dalam bentuk lembar kerja dan dokumen siap cetak, serta memuat judul, penyaring yang dipakai, nama pengekspor, dan waktu ekspor. | ✅ | Dites di `ReportExportTest`. |
| AC-AD-35.7 | Ekspor hanya memuat data yang berwenang dilihat oleh pengguna dan mengikuti penyaring yang sedang aktif. | ✅ | Dites di `ReportExportTest`. |
| AC-AD-35.8 | Bila data terlalu banyak, sistem meminta pengguna mempersempit penyaring atau menyiapkan berkas ekspor dan memberi tahu pengguna setelah siap diunduh. | ✅ | Dites di `ReportExportTest`. |
| AC-AD-35.9 | Setiap ekspor tercatat pada riwayat perubahan data (OW-14). | ✅ | Dites di `ReportExportTest`. |

## 4. Kondisi kode saat ini

Laporan peserta/jadwal/realisasi/dokumen dengan penyaring, Hasil Kosong, ekspor CSV dan dokumen cetak, penyiapan berkas lewat job + notifikasi, audit `report.exported`. Halaman `/admin/laporan-ekspor`; API `/api/v1/reports/*`.

## 5. Ketergantungan

- modul sumber; batas ekspor = K6

## 6. Rancangan data, API, dan halaman

- Tabel `report_exports` (pemilik, jenis, format, penyaring JSON, status pending/ready/failed, berkas di disk `local`, jumlah baris, `ready_at` DATETIME(6)).
- Domain `App\Domain\Reporting\ReportCatalog` (empat laporan: peserta, jadwal, realisasi, dokumen + penyaring) dan `ReportExports` (pratinjau, ekspor langsung, antre, berkas). Job `PrepareReportExport`.
- API (`role:admin`): `GET /api/v1/reports/{type}`, `GET /reports/{type}/export?format=csv|print`, `POST /reports/{type}/exports` (202), `GET /report-exports`, `GET /report-exports/{id}/download` (hanya pemilik).
- Halaman `/admin/laporan-ekspor` (penyaring, pratinjau 50 baris, Hasil Kosong, ekspor, daftar berkas saya).
- Batas `export_row_limit` (K6): kosong = tidak dibatasi; terlampaui = 409 `EXPORT_TOO_LARGE`.
- Notifikasi `report.export_ready`/`report.export_failed`; audit `report.exported`, `report.prepared`.

## 7. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.

## 8. Pertanyaan terbuka

- Belum ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-13 | TA7.3: pencarian dan ekspor laporan rinci. |
