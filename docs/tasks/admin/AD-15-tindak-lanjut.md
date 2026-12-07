# PRD AD-15 — Daftar Tindak Lanjut

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-15 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/tindak-lanjut` |
| Task | TA-R7 (dasar), TA7.2 |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-15 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan Daftar Tindak Lanjut bagi Admin, yaitu satu daftar yang menghimpun seluruh penanda dan peringatan yang memerlukan perhatian Admin. Butir daftar meliputi Pertemuan Perlu Ditinjau karena data dasarnya berubah, pemeriksaan Belum Diperiksa, materi rencana belum terisi, target Pertemuan belum terpenuhi, siswa belum ditempatkan, pengingat tanggal tidak efektif, perangkat belum siap, dan Kasus Penggantian yang perlu ditangani. Setiap butir memuat jenis, data terkait, alasan, waktu timbul, dan tautan ke data asal; Admin dapat menyaring butir dan menandainya selesai dengan catatan. Sistem tidak mengubah jadwal secara otomatis.

## 2. User story

**AD-15.1** Sebagai Admin, saya ingin melihat seluruh penanda dan peringatan dalam satu daftar yang terurut menurut tingkat kemendesakan dan tanggal Pertemuan agar tidak ada Pertemuan, kasus, atau dokumen yang terlewat.

**AD-15.2** Sebagai Admin, saya ingin Pertemuan yang terdampak perubahan masa kerja sama, data tentor, keanggotaan kelompok, ketersediaan, jam sekolah, atau tanggal tidak efektif diberi penanda Perlu Ditinjau agar saya dapat menyesuaikannya secara sadar.

**AD-15.3** Sebagai Admin, saya ingin membuka data asal dari setiap butir dan menyaring butir berdasarkan jenis, sekolah, tanggal, dan status agar tindak lanjut dapat saya kerjakan dengan cepat.

**AD-15.4** Sebagai Admin, saya ingin menandai butir selesai dengan catatan, atau butir selesai otomatis saat penyebabnya diperbaiki, agar daftar hanya berisi pekerjaan yang masih terbuka.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-15.1 | Setiap butir memuat jenis butir, data terkait, alasan, waktu timbul, dan tautan ke data asal. | ⬜ |  |
| AC-AD-15.2 | Butir yang mendesak tampil paling atas, kemudian diurutkan menurut tanggal Pertemuan terdekat. | ⬜ |  |
| AC-AD-15.3 | Admin dapat menyaring butir menurut jenis, sekolah, tanggal, dan status Terbuka atau Selesai. | ⬜ |  |
| AC-AD-15.4 | Admin dapat menandai butir selesai dengan catatan. Butir juga selesai otomatis ketika penyebabnya diperbaiki, dan butir yang selesai tetap tersimpan sebagai riwayat. | ⬜ |  |
| AC-AD-15.5 | Daftar tidak mengubah jadwal atau data asal secara otomatis. | ⬜ |  |
| AC-AD-15.6 | Penanda Perlu Ditinjau diberikan bila terjadi perubahan masa kerja sama sekolah, data tentor, keanggotaan kelompok, ketersediaan tentor, jam sekolah, hari libur, tanggal tidak efektif, atau kegiatan penilaian yang memengaruhi Pertemuan terbit yang laporannya belum dikirim. | ⬜ |  |
| AC-AD-15.7 | Penanda Perlu Ditinjau memuat penyebab, waktu timbul, dan tautan ke data yang berubah, dan selesai ketika penyebabnya diperbaiki atau Admin menandainya selesai dengan catatan. | ⬜ |  |

## 4. Kondisi kode saat ini

Penanda sementara tampil di halaman masing-masing (mis. Belum Ditempatkan di Kelompok).

## 5. Ketergantungan

- Semua modul menambah sumber penanda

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
