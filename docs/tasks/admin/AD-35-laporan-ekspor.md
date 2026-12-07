# PRD AD-35 — Pencarian dan Ekspor Laporan Administrasi

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-35 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/laporan-ekspor` |
| Task | TA7.3 |
| Status | ⬜ |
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
| AC-AD-35.1 | Laporan peserta memuat sekolah, tahun ajaran, kelas, kelompok, nama siswa, NIS, dan NISN. | ⬜ |  |
| AC-AD-35.2 | Laporan jadwal memuat sekolah, program, kelompok, tentor, tanggal, jam, status, dan penerbit jadwal. | ⬜ |  |
| AC-AD-35.3 | Laporan realisasi memuat sekolah, kelompok, Pertemuan, tentor, hasil pelaksanaan, status laporan, keterlambatan, pemeriksa, dan jumlah siswa hadir. | ⬜ |  |
| AC-AD-35.4 | Laporan kelengkapan dokumen memuat tentor, jenis dokumen, periode, cakupan, tenggat, status, waktu unggah pertama, dan keterangan keterlambatan. | ⬜ |  |
| AC-AD-35.5 | Hasil mengikuti seluruh penyaring yang dipilih, menampilkan keterangan Hasil Kosong bila tidak ada data, dan dapat diekspor. | ⬜ |  |
| AC-AD-35.6 | Ekspor tersedia dalam bentuk lembar kerja dan dokumen siap cetak, serta memuat judul, penyaring yang dipakai, nama pengekspor, dan waktu ekspor. | ⬜ |  |
| AC-AD-35.7 | Ekspor hanya memuat data yang berwenang dilihat oleh pengguna dan mengikuti penyaring yang sedang aktif. | ⬜ |  |
| AC-AD-35.8 | Bila data terlalu banyak, sistem meminta pengguna mempersempit penyaring atau menyiapkan berkas ekspor dan memberi tahu pengguna setelah siap diunduh. | ⬜ |  |
| AC-AD-35.9 | Setiap ekspor tercatat pada riwayat perubahan data (OW-14). | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

## 5. Ketergantungan

- modul sumber; batas ekspor = K6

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
