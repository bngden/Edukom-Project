# Task Kurir — Rencana dan Indeks PRD (SIM-Edukom)

- **Acuan:** `docs/srs/SRS_Edukom_Revisi.md` (revisi dosen **2026-12-07**, § 3.5 KR-01–KR-06; Lampiran A, B, D; § 5.4.2,
  5.4.3, 5.4.6). Kebutuhan Admin yang bersinggungan: AD-30, AD-31, AD-32, AD-33, AD-34, AD-36.
- **PRD per fitur:** `docs/tasks/kurir/KR-xx-*.md` (6 berkas, indeks di bagian 7) · **Status harian:** `docs/PROGRESS.md`
- Prioritas dokumen sama dengan irisan Admin: `DECISIONS.md` → file task → PRD → SRS revisi → SRS lama → Stitch.

Legenda: ✅ selesai & test lulus · 🟡 ada kode, belum lengkap · ⬜ belum · ⏸ ditunda (menunggu modul lain)
· ❌ modul peran lain belum dibangun (AD, TN, TK).

Kode task Kurir memakai awalan **TKR** (TK sudah dipakai sebagai kode peran Teknisi).

## 1. Ruang lingkup peran Kurir

Kurir mengantar, memasang, dan menjemput perangkat di sekolah mitra. Kurir **hanya** melihat tugas distribusi miliknya,
mencatat serah terima per unit, dan melaporkan kendala. Kurir tidak memutuskan perbaikan, pengadaan, maupun status Hilang
(Lampiran A: AST-04 "Lihat tugas sendiri", AST-05 "Ya", AST-06 "Lapor").

Perangkat klien: ponsel Android/iOS dengan GPS dan kamera, Chrome/Safari (§ 5.6, USA-02–USA-04). Semua halaman `/kurir`
dirancang mobile-first (lebar minimum 360 px, tanpa scroll horizontal).

## 2. Fondasi yang sudah tersedia

| Fondasi | Dipakai Kurir untuk |
|---|---|
| T0.1 Autentikasi, `App\Enums\Role::Kurir`, T0.2 `role:kurir`, `access_denials` | semua task |
| T0.3 `Audit::record` | serah terima, laporan kendala, perubahan profil |
| T0.4 `Notifier`, `Recipients` | notifikasi tugas, perubahan jadwal, hasil verifikasi laporan (KR-06) |
| T1.1 `PolicyParameters` | `max_location_accuracy_meters` (bawaan 50 m), ketentuan berkas unggahan |
| AD-01 titik lokasi dan batas area per sekolah | pemeriksaan lokasi foto serah terima (AC-AD-01.13 ⏸ menunggu KR-02/TN-14) |
| AD-05 broker `invitations` + halaman `/aktivasi/{token}` | aktivasi akun Kurir (KR-06), cukup digeneralisasi |

## 3. Ketergantungan pada modul Admin (belum dibangun)

Fitur Kurir memakai data yang dibuat Admin. Pada 2026-12-07 seluruh modul Aset Admin masih ⬜.

| Modul Admin | Dipakai pada | Isi yang dibutuhkan |
|---|---|---|
| AD-36 Akun pengguna (TA7.4) | KR-06 | pembuatan akun Kurir + undangan aktivasi |
| AD-34 Daftar rujukan (TA3.1) | KR-04 | kategori kendala (termasuk kategori kerusakan "Unit tidak berfungsi") |
| AD-30 Inventaris + QR (TA3.2) | KR-02–KR-05 | tabel perangkat, kode aset, token QR acak, status, lokasi |
| AD-31 Penugasan distribusi (TA3.4) | KR-01–KR-03 | tabel penugasan + daftar unit, status penugasan |
| AD-32 Pemantauan serah terima (TA3.4) | KR-02, KR-03 | membaca data serah terima yang dicatat Kurir |
| AD-33 Verifikasi laporan kendala (TA3.5) | KR-04, KR-06 | memverifikasi laporan Kurir, mengirim hasil verifikasi |

### Kepemilikan tabel bersama (usulan, konfirmasi dengan pengerja irisan Admin)

| Tabel (usulan nama) | Dibuat oleh | Dipakai oleh |
|---|---|---|
| `devices` (+ `qr_token`, `status`, `location_type`, `school_id`) | TA3.2 (AD-30) | KR-02–KR-05, TK-01–TK-04 |
| `distribution_assignments`, `distribution_assignment_items`, `distribution_assignment_meetings` | TA3.4 (AD-31) | KR-01–KR-03 |
| `handover_records` (bukti serah terima per unit) | **TKR3** (KR-02) | KR-03, AD-32 |
| `device_issue_reports` | task yang lebih dulu dikerjakan di antara **TKR4** (KR-04), TN-18, TA3.5 | KR-04, TN-18, AD-33, TK-01 |

Bila task Kurir dikerjakan sebelum task Admin terkait, task Kurir **boleh membuat migration tabel Admin** dengan kolom
minimum sesuai PRD Admin, lalu mencatatnya di `DECISIONS.md` agar tidak dibuat dua kali. Data uji memakai factory.

## 4. Urutan task

Urutan mengikuti ketergantungan: akun dan layout dulu, lalu komponen pemindai QR yang dipakai berulang, lalu alur tugas.

| Task | Isi | Kode | PRD | Ketergantungan | Status |
|---|---|---|---|---|---|
| TKR0 | Layout `/kurir` (mobile), aktivasi akun dari undangan, profil + kata sandi, panel notifikasi | KR-06.1, KR-06.3 | [KR-06](KR-06-akun-profil-notifikasi.md) | T0.1, T0.4, AD-05; ❌ AD-36 (akun dibuat lewat seeder/command sementara) | ✅ |
| TKR1 | Komponen pemindai QR + input kode aset manual, profil singkat perangkat `/p/{qr_token}` | KR-05 | [KR-05](KR-05-profil-perangkat-qr.md) | ❌ AD-30 | ✅ |
| TKR2 | Daftar dan rincian tugas, status, informasi perubahan jadwal, riwayat tugas selesai | KR-01, KR-06.2 | [KR-01](KR-01-tugas-distribusi.md) | TKR0; AD-31 (sudah ada) | ✅ |
| TKR3 | Serah terima pengantaran: pindai per unit, foto kamera + pemeriksaan lokasi, penerima, selesai otomatis | KR-02 | [KR-02](KR-02-serah-terima-pengantaran.md) | TKR1, TKR2 | ✅ |
| TKR4 | Laporan kendala perangkat (menu + dari penjemputan), simpan sementara saat luring, token idempoten | KR-04 | [KR-04](KR-04-laporan-kendala.md) | TKR1; ❌ AD-34 | ✅ |
| TKR5 | Serah terima penjemputan: pindai, peringatan unit belum dipindai, foto kondisi, unit Tidak Ditemukan | KR-03 | [KR-03](KR-03-serah-terima-penjemputan.md) | TKR3, TKR4 | ✅ |
| TKR6 | Konsolidasi: matriks akses peran × endpoint Kurir, uji lapangan (kamera, lokasi, sinyal lemah), data demo | semua | semua | TKR0–TKR5 | ✅ |

## 5. Status per kebutuhan (ringkas, 2026-12-11)

| Kode | Status | Catatan |
|---|---|---|
| KR-01 | ✅ | TKR2 |
| KR-02 | ✅ | Pemeriksaan lokasi dibangun di sini dan dipakai ulang TN-14 |
| KR-03 | ✅ | TKR5; konfirmasi Hilang tetap di Admin (AD-32.3) |
| KR-04 | ✅ | TKR4; satu alur laporan dipakai bersama TN-18 dan AD-33.2 |
| KR-05 | ✅ | TKR1; halaman profil QR dipakai bersama Tentor dan Teknisi |
| KR-06 | ✅ | TKR0, TKR2 |

Uji lapangan manual: [UJI-LAPANGAN.md](UJI-LAPANGAN.md) (kamera, lokasi, sinyal lemah — belum dijalankan di ponsel nyata).

## 6. Cara kerja

Satu task = satu sesi agent = satu commit `feat(TKRx): …`. Prompt:

```text
Baca CLAUDE.md, docs/tasks/kurir/README.md, dan docs/tasks/kurir/KR-xx-<slug>.md. Kerjakan task TKRx.
Buat rencana dulu, tunggu persetujuan saya, baru kerjakan.
```

Di akhir task: perbarui bagian "Status implementasi" di PRD (kolom Status dan Catatan pada tabel AC), `docs/PROGRESS.md`,
log `docs/graphify/log/`, lalu `python -m graphify save-result …` dan `python -m graphify update .`
(lihat `docs/graphify/GRAPHIFY.md`).

Aturan yang berlaku untuk semua task Kurir:

- Waktu kejadian selalu dari server; koordinat, ketelitian, dan identitas perangkat klien dicatat (SEC-10).
- Lokasi dibaca **hanya** saat foto bukti diambil, tidak dilacak terus-menerus (AC-AD-01.13, AC-KR-02.7).
- Foto diambil langsung dari kamera (`<input type="file" accept="image/*" capture="environment">` atau `getUserMedia`),
  dikompres di klien, disimpan di disk privat dan hanya dibuka lewat pemeriksaan hak akses (AD-38, PRF-10).
- Setiap kiriman dari lapangan membawa token unik agar kirim ulang tidak membuat data ganda (REL-04, § 5.4.6).
- Perubahan status perangkat dan penugasan hanya lewat kelas tindakan Domain, di dalam transaksi dengan penguncian baris
  (§ 5.4.5, REL-03, INT-10).
- Kurir hanya mengakses tugas miliknya; akses ke tugas Kurir lain ditolak 403 dan dicatat (AD-36.4, AD-36.5).

## 7. Indeks PRD (KR-01–KR-06)

Setiap PRD memuat: kebutuhan fungsional, user story, tabel AC beserta status, kondisi kode, pekerjaan, usulan rancangan
data/API/halaman, hal yang ditunda, test wajib, dan pertanyaan terbuka.

| Kode | PRD | Task | Status |
|---|---|---|---|
| KR-01 | [Melihat Tugas Distribusi](KR-01-tugas-distribusi.md) | TKR2 | ✅ |
| KR-02 | [Serah Terima Pengantaran Perangkat](KR-02-serah-terima-pengantaran.md) | TKR3 | ✅ |
| KR-03 | [Serah Terima Penjemputan Perangkat](KR-03-serah-terima-penjemputan.md) | TKR5 | ✅ |
| KR-04 | [Pelaporan Kendala Perangkat](KR-04-laporan-kendala.md) | TKR4 | ✅ |
| KR-05 | [Melihat Profil Perangkat melalui Label QR](KR-05-profil-perangkat-qr.md) | TKR1 | ✅ |
| KR-06 | [Akun, Profil, dan Notifikasi Kurir](KR-06-akun-profil-notifikasi.md) | TKR0, TKR2 (riwayat) | ✅ |

> **Catatan 2026-12-15:** sebagian modul Admin yang disebut ❌ sudah ada di kode. Lihat [`../kurir/REKONSILIASI-2026-12-15.md`](../kurir/REKONSILIASI-2026-12-15.md).

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-11 | Dibuat dari SRS revisi dosen 2026-12-07 § 3.5, mengikuti format `docs/tasks/admin/` |
| 2026-12-15 | Ditambahkan ke repo; catatan rekonsiliasi dengan kode Admin |
