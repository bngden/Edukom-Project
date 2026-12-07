# PRD AD-10 — Pemantauan Kesiapan Operasional

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-10 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/kesiapan-operasional` |
| Task | TA2.5 |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-10 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk memantau kesiapan perangkat setiap Pertemuan dan mencatat kendala nonperangkat. Kesiapan dihitung dari kebutuhan laptop setiap Pertemuan, unit yang dialokasikan, dan unit yang sudah terdistribusi, dan Pertemuan yang belum siap dalam jendela peringatan masuk ke Daftar Tindak Lanjut. Admin dapat mencatat koreksi status kesiapan dengan alasan. Kendala nonperangkat dicatat dengan Pertemuan terdampak, kategori (sekolah tutup, listrik atau jaringan, atau lainnya), uraian, pihak terkait, tindakan, dan status penanganan.

## 2. User story

**AD-10.1** Sebagai Admin, saya ingin melihat status kesiapan perangkat setiap Pertemuan yang dihitung dari data pengantaran agar Pertemuan yang belum siap terlihat sebelum hari pelaksanaan.

**AD-10.2** Sebagai Admin, saya ingin Pertemuan yang belum siap dalam jendela peringatan masuk ke Daftar Tindak Lanjut agar tidak ada Pertemuan yang terlewat.

**AD-10.3** Sebagai Admin, saya ingin mencatat koreksi status kesiapan dengan alasan tanpa menimpa status otomatis agar kondisi lapangan tercatat dengan jujur.

**AD-10.4** Sebagai Admin, saya ingin mencatat kendala nonperangkat beserta tindakan dan status penanganannya agar penyelesaian kendala dapat dipantau.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-10.1 | Setiap Pertemuan menampilkan status kesiapan Belum Siap, Sebagian Siap, Siap, atau Tidak Diketahui berdasarkan data pengantaran perangkat. Pertemuan di sekolah yang memakai komputer sendiri ditampilkan sebagai Perangkat Sekolah. | ⬜ |  |
| AC-AD-10.2 | Pertemuan yang belum Siap dalam jendela peringatan yang ditetapkan Owner muncul pada Daftar Tindak Lanjut. | ⬜ |  |
| AC-AD-10.3 | Admin dapat mencatat koreksi status kesiapan dengan alasan. Koreksi ditampilkan berdampingan dengan status otomatis dan tidak menimpanya. | ⬜ |  |
| AC-AD-10.4 | Admin mencatat kendala nonperangkat dan perkembangannya dengan status Terbuka, Ditangani, atau Selesai. Status Selesai wajib disertai tindakan akhir. | ⬜ |  |
| AC-AD-10.5 | Penyesuaian jadwal akibat kendala dilakukan melalui AD-09. | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

## 5. Ketergantungan

- AD-08 (Terbit), AD-30/31 (inventaris & distribusi)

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
