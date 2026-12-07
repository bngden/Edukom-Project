# PRD AD-32 — Pemantauan Serah Terima dan Konfirmasi Unit Hilang

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-32 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/distribusi` |
| Task | TA3.4 |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-32 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk memantau pelaksanaan serah terima perangkat oleh Kurir. Admin melihat perkembangan setiap penugasan, yaitu unit yang sudah dan belum dipindai beserta bukti foto, waktu, dan hasil pemeriksaan lokasi. Admin menerima pemberitahuan ketika unit ditolak saat pemindaian, ketika penugasan selesai, dan ketika Kurir melaporkan unit tidak ditemukan, lalu mengonfirmasi unit yang tidak ditemukan sebagai Hilang dengan alasan.

## 2. User story

**AD-32.1** Sebagai Admin, saya ingin melihat perkembangan setiap penugasan beserta unit yang sudah dipindai, foto, waktu, dan hasil pemeriksaan lokasi agar saya mengetahui keberadaan setiap unit.

**AD-32.2** Sebagai Admin, saya ingin menerima pemberitahuan saat unit ditolak, penugasan selesai, atau unit tidak ditemukan agar masalah serah terima segera ditangani.

**AD-32.3** Sebagai Admin, saya ingin mengonfirmasi unit yang tidak ditemukan sebagai Hilang dengan alasan agar status unit diubah oleh pihak yang berwenang.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-32.1 | Admin melihat perkembangan setiap penugasan, yaitu unit yang sudah dan belum dipindai beserta bukti foto, waktu, dan hasil pemeriksaan lokasi. | ⬜ |  |
| AC-AD-32.2 | Admin menerima pemberitahuan ketika unit ditolak saat pemindaian, ketika penugasan selesai, dan ketika Kurir melaporkan unit tidak ditemukan. | ⬜ |  |
| AC-AD-32.3 | Admin mengonfirmasi unit yang tidak ditemukan sebagai Hilang dengan alasan. Sebelum dikonfirmasi, status unit tidak berubah. | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

## 5. Ketergantungan

- AD-31; ❌ KR-02, KR-03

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
