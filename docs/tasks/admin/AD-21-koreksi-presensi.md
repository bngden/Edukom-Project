# PRD AD-21 — Peninjauan Koreksi Presensi

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-21 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/koreksi-presensi` |
| Task | TA6.2 |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-21 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk meninjau dan memutuskan pengajuan koreksi presensi dari tentor. Admin menerima pemberitahuan setiap ada pengajuan baru, lalu meninjau sesi, jenis koreksi, alasan, bukti pendukung, data presensi, catatan percobaan presensi, dan penanda lembar presensi fisik sekolah. Admin memutuskan Diterima atau Ditolak dengan catatan, atau meminta informasi tambahan; pada koreksi lupa presensi pulang yang diterima, Admin mengisi jam pulang koreksi tanpa mengubah data presensi asli.

## 2. User story

**AD-21.1** Sebagai Admin, saya ingin menerima pemberitahuan setiap ada pengajuan koreksi presensi agar pengajuan tidak tertunda.

**AD-21.2** Sebagai Admin, saya ingin meninjau alasan, bukti, catatan percobaan presensi, dan penanda lembar fisik sekolah agar keputusan saya dapat dipertanggungjawabkan.

**AD-21.3** Sebagai Admin, saya ingin menerima, menolak, atau meminta informasi tambahan dengan catatan agar status sesi menjadi jelas.

**AD-21.4** Sebagai Admin, saya ingin mengisi jam pulang koreksi pada koreksi lupa presensi pulang tanpa mengubah data asli agar sesi dapat dihitung dengan tetap menjaga keaslian data presensi.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-21.1 | Admin menerima pemberitahuan setiap ada pengajuan koreksi baru. | ⬜ |  |
| AC-AD-21.2 | Admin memutuskan Diterima atau Ditolak dengan catatan, atau meminta informasi tambahan kepada tentor. | ⬜ |  |
| AC-AD-21.3 | Koreksi yang diterima menjadikan sesi sah dengan penanda Dikoreksi, sedangkan koreksi yang ditolak menjadikan sesi tidak sah. | ⬜ |  |
| AC-AD-21.4 | Pada koreksi lupa presensi pulang yang diterima, Admin mengisi jam pulang koreksi. Data presensi asli tidak diubah. | ⬜ |  |
| AC-AD-21.5 | Lembar presensi fisik hanya menjadi bukti pendukung dan bukan syarat sesi sah. | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

## 5. Ketergantungan

- AD-20; ❌ TN-15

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
