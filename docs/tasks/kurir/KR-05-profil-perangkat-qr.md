# PRD KR-05 — Melihat Profil Perangkat melalui Label QR

| Atribut | Nilai |
|---|---|
| Kode SRS | KR-05 (revisi 2026-12-07) |
| Peran | Kurir |
| Menu | `/p/{qr_token}` (tautan di label QR) · `/kurir/pindai` |
| Task | TKR1 |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § KR-05, § 5.4.3, SEC-12, PRF-13 |
| Diperbarui | 2026-12-11 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Kurir untuk melihat profil singkat perangkat dengan memindai label QR, sebagai pengganti catatan kertas di lapangan. Profil memuat kode aset, jenis perangkat, status, lokasi, dan kendala yang masih terbuka, dan hanya dapat dibuka oleh pengguna yang sudah masuk ke sistem.

## 2. User story

**KR-05.1** Sebagai Kurir, saya ingin melihat kode aset, jenis, status, lokasi, dan kendala terbuka suatu perangkat dengan memindai label QR agar saya dapat memastikan identitas dan kondisinya di lapangan.

**KR-05.2** Sebagai Kurir, saya ingin profil perangkat hanya terbuka setelah saya masuk ke sistem agar informasi perangkat tidak dapat dilihat orang lain yang memindai label.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-KR-05.1 | Profil singkat menampilkan kode aset, jenis perangkat, status, lokasi, dan kendala yang masih terbuka. | ⬜ |  |
| AC-KR-05.2 | Profil hanya dapat dibuka oleh pengguna yang sudah masuk ke sistem dan berwenang. Pemindaian di luar sistem tidak menampilkan informasi perangkat. | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

## 5. Pekerjaan

- [ ] **Komponen pemindai bersama** (Blade component + JS ringan, mis. `html5-qrcode` sesuai § 5.2): kamera belakang, membaca tautan `/p/{qr_token}` atau kode aset, kolom ketik kode aset manual, panduan bila izin kamera ditolak. Dipakai KR-02, KR-03, KR-04, TN-18, TK-04.2.
- [ ] Rute `/p/{qr_token}` di belakang `auth`: tamu diarahkan ke login, lalu kembali ke profil (intended URL); tidak ada data perangkat apa pun di respons tamu.
- [ ] `qr_token` acak dan tidak berurutan (SEC-12) — kolom milik AD-30; tebakan token/ID → 404 tanpa membocorkan keberadaan.
- [ ] Tampilan per peran dari satu Domain `DeviceProfiles::forRole`:
  - Kurir & Tentor: kode aset, jenis, status, lokasi, kendala terbuka.
  - Teknisi: + riwayat perbaikan (TK-04.2).
  - Admin: diarahkan ke halaman inventaris lengkap.
  - Owner: sesuai OW-11 (baca saja) atau 403 — ikuti matriks peran.
- [ ] Dari profil, tombol cepat "Laporkan kendala" (KR-04).
- [ ] Target waktu: profil tampil p95 ≤ 2 detik setelah kode terbaca (PRF-13) — query ringan, tanpa N+1.

## 6. Rancangan data

Tidak ada tabel baru. Membaca `devices` (AD-30), rujukan jenis perangkat (AD-34), `device_issue_reports` berstatus
`reported`/`confirmed` sebagai "kendala terbuka".

## 7. API dan halaman

- `GET /api/v1/devices/by-qr/{qr_token}` dan `GET /api/v1/devices/by-code/{asset_code}` → Resource sesuai peran.
- Halaman `/p/{qr_token}` (profil), `/kurir/pindai` (pemindai mandiri dari menu).

## 8. Ditunda / ketergantungan

- ❌ AD-30 (tabel perangkat, `qr_token`, label). Sementara pakai factory perangkat.
- Pustaka QR (sisi server) adalah keputusan AD-30 ("paket QR: tanya dulu").

## 9. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.
- Tamu membuka `/p/{token}` → redirect login, tidak ada kode aset/status di HTML.
- Token acak salah → 404; token tidak dapat ditebak dari `id`.
- Kurir tidak melihat riwayat perbaikan; Teknisi melihatnya.
- Kendala terbuka tampil; kendala Ditolak/Selesai tidak.

## 10. Pertanyaan terbuka

- Apakah Kurir boleh membuka profil perangkat yang tidak ada dalam tugasnya? SRS KR-05 tidak membatasi; AD-36.4 menyebut Kurir "hanya melihat tugas distribusinya". Usulan: boleh melihat profil singkat (tanpa data sekolah lain selain lokasi), keputusan dicatat di `DECISIONS.md`.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-11 | Dibuat dari SRS revisi dosen 2026-12-07 § KR-05 |
