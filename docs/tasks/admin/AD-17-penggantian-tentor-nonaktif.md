# PRD AD-17 — Penanganan Penggantian karena Tentor Nonaktif

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-17 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/pengesahan-pengganti` |
| Task | TA5.2 |
| Status | 🟡 selesai sisi Admin 2026-12-13 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-17 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk mencarikan pengganti bagi Pertemuan milik tentor yang dinonaktifkan. Admin melihat Kasus Penggantian berpenyebab tentor nonaktif, melihat calon pengganti aktif yang diurutkan berdasarkan ketersediaan dan jarak, lalu mengirim satu permintaan kesediaan untuk satu atau beberapa Pertemuan sekaligus. Pertemuan yang diterima calon siap disahkan melalui AD-16, sedangkan yang ditolak atau kedaluwarsa kembali dicarikan calon lain.

## 2. User story

**AD-17.1** Sebagai Admin, saya ingin melihat Kasus Penggantian akibat tentor nonaktif agar Pertemuan yang ditinggalkan segera tertangani.

**AD-17.2** Sebagai Admin, saya ingin melihat calon pengganti aktif yang diurutkan berdasarkan ketersediaan dan jarak agar saya memilih calon yang paling sesuai.

**AD-17.3** Sebagai Admin, saya ingin mengirim satu permintaan kesediaan untuk beberapa Pertemuan sekaligus agar pencarian pengganti untuk banyak Pertemuan tidak dilakukan satu per satu.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-17.1 | Admin melihat Kasus Penggantian berpenyebab tentor nonaktif yang perlu ditangani. | ✅ | Kasus berpenyebab tentor nonaktif dibentuk otomatis (saat status disimpan + scheduler 5 menit, tanpa duplikat) dan tampil pada antrean (filter Penyebab). |
| AC-AD-17.2 | Admin melihat calon pengganti yang aktif, diurutkan berdasarkan ketersediaan dan jarak terdekat. | ✅ | Calon aktif dan bebas bentrok/jeda untuk semua Pertemuan terpilih, jarak terdekat dahulu. Ketersediaan tentor (TN) belum tersedia sehingga tidak dipakai pada peringkat. |
| AC-AD-17.3 | Admin memilih satu atau beberapa kasus dari tentor asal yang sama dan mengirim satu permintaan kesediaan kepada calon. | ✅ | Satu permintaan ke satu calon untuk banyak kasus dari tentor asal yang sama; batas respons dari parameter substitute_response_hours. |
| AC-AD-17.4 | Pertemuan yang diterima calon siap disahkan, sedangkan Pertemuan yang ditolak atau tidak ditanggapi sampai batas waktu kembali untuk dicarikan calon lain. | ✅ | Diterima → Menunggu Admin (disahkan di AD-16); ditolak/kedaluwarsa → Perlu Tindak Lanjut dan dapat dicarikan calon lain. Antarmuka jawaban calon (TN-10) ditunda; logika `respond` siap. |

## 4. Kondisi kode saat ini

`App\Domain\Replacement\SubstituteRequests` (`syncInactiveCases`, `candidatesFor`, `send`, `respond`, `expireOverdue`, `cancel`); hook di `Tutors::changeStatus`; scheduler tiap 5 menit. API `/api/v1/replacement-cases/{candidates,request}` dan `/api/v1/substitute-requests/{id}/cancel`; formulir pada `/admin/pengesahan-pengganti`. Ditunda (D8): halaman jawaban calon oleh Tentor (TN-10) dan ketersediaan tentor pada peringkat. 13 test baru; suite 930 lulus.

## 5. Ketergantungan

- AD-05, AD-16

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
| 2026-12-13 | TA5.2 selesai sisi Admin |
