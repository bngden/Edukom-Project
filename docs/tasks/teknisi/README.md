# Task Teknisi — Rencana dan Indeks PRD (SIM-Edukom)

- **Acuan:** `docs/srs/SRS_Edukom_Revisi.md` (revisi dosen **2026-12-07**, § 3.6 TK-01–TK-04; Lampiran A, B; REL-08,
  INT-10). Kebutuhan Admin yang bersinggungan: AD-30, AD-33, AD-36, AD-39.
- **PRD per fitur:** `docs/tasks/teknisi/TK-xx-*.md` (4 berkas, indeks di bagian 7) · **Status harian:** `docs/PROGRESS.md`
- Prioritas dokumen sama dengan irisan Admin: `DECISIONS.md` → file task → PRD → SRS revisi → SRS lama → Stitch.

Legenda: ✅ selesai & test lulus · 🟡 ada kode, belum lengkap · ⬜ belum · ⏸ ditunda (menunggu modul lain)
· ❌ modul peran lain belum dibangun (AD, KR, TN).

Kode task Teknisi memakai awalan **TTK**.

## 1. Ruang lingkup peran Teknisi

Teknisi menangani perangkat rusak melalui **tiket perbaikan** yang terbentuk ketika Admin mengonfirmasi laporan kendala
(AC-AD-33.3). Teknisi mencatat penanganan, menyelesaikan tiket, atau mengajukan perangkat sebagai Tidak Dapat Diperbaiki
untuk dikonfirmasi Admin. Teknisi **tidak** mengakses data penggajian maupun administrasi siswa (§ 3.6, AC-TK-04.2;
Lampiran A: AST-08 "Ya").

Perangkat klien: PC atau ponsel (§ 5.6) — halaman `/teknisi` responsif, nyaman di desktop maupun ponsel.

## 2. Fondasi yang sudah tersedia

| Fondasi | Dipakai Teknisi untuk |
|---|---|
| T0.1 Autentikasi, `App\Enums\Role::Teknisi`, T0.2 `role:teknisi`, `access_denials` | semua task |
| T0.3 `Audit::record` | setiap perubahan tiket (AC-TK-02.4 → OW-14/AD-39) |
| T0.4 `Notifier`, `Recipients` | tiket baru, perangkat tiba, hasil konfirmasi Admin (TK-04.3) |
| AD-05 broker `invitations` + `/aktivasi/{token}` | aktivasi akun Teknisi (TK-04.1) |
| Dari irisan Kurir: layout dasar peran lapangan, endpoint `me/*`, komponen pemindai QR, `/p/{qr_token}` | TK-04 |

## 3. Ketergantungan pada modul lain

| Modul | Dipakai pada | Isi yang dibutuhkan |
|---|---|---|
| AD-30 Inventaris (TA3.2) | semua | perangkat, status, lokasi (kantor/sekolah), `qr_token` |
| AD-33 Verifikasi laporan kendala (TA3.5) | TK-01–TK-03 | pembentukan tiket, konfirmasi Tidak Dapat Diperbaiki |
| KR-04 / TN-18 laporan kendala | TK-01 | isi laporan, foto, pelapor |
| KR-03 penjemputan | TK-01.3, TK-02.3 | perangkat tiba di kantor (`arrived_at_office_at`) |
| AD-36 Akun pengguna (TA7.4) | TK-04 | pembuatan akun Teknisi + undangan |

### Kepemilikan tabel bersama (usulan, konfirmasi dengan pengerja irisan Admin)

| Tabel (usulan nama) | Dibuat oleh | Dipakai oleh |
|---|---|---|
| `repair_tickets` | TA3.5 (AD-33) — **atau TTK1 bila dikerjakan lebih dulu** | TK-01–TK-03, AD-33 |
| `repair_ticket_parts` (suku cadang) | **TTK2** | TK-02, TK-03 |
| `repair_ticket_status_changes` (riwayat status) | **TTK1** | TK-01, AD-33.6 |

Bila TTK dikerjakan sebelum TA3.5, buat migration `repair_tickets` dengan kolom minimum di PRD TK-01 dan catat di
`DECISIONS.md`. Pembentukan tiket dari konfirmasi laporan tetap milik AD-33; di test, tiket dibuat lewat factory.

## 4. Urutan task

| Task | Isi | Kode | PRD | Ketergantungan | Status |
|---|---|---|---|---|---|
| TTK0 | Layout `/teknisi`, aktivasi akun, profil + kata sandi, notifikasi, profil perangkat + riwayat perbaikan lewat QR | TK-04 | [TK-04](TK-04-akun-profil-notifikasi.md) | TKR0, TKR1 (pakai ulang); ❌ AD-36, AD-30 | ✅ |
| TTK1 | Daftar tiket + penyaring, rincian tiket (laporan, foto, pelapor, lokasi, riwayat), keterangan Menunggu Unit Dijemput | TK-01 | [TK-01](TK-01-tiket-riwayat-perangkat.md) | TTK0; ❌ AD-33 | ✅ |
| TTK2 | Mulai proses (Dibuka → Diproses), catatan tindakan, suku cadang, biaya, tanggal; tanggal tiba & lama penanganan otomatis | TK-02 | [TK-02](TK-02-penanganan-perbaikan.md) | TTK1; KR-03 | ✅ |
| TTK3 | Penyelesaian: Selesai → perangkat Tersedia; ajukan Tidak Dapat Diperbaiki; tiket terkunci; riwayat permanen | TK-03 | [TK-03](TK-03-penyelesaian-perbaikan.md) | TTK2; ❌ AD-33.5 | ⬜ |
| TTK4 | Konsolidasi: matriks akses peran × endpoint Teknisi, uji mesin status tiket (INT-10), data demo | semua | semua | TTK0–TTK3 | ⬜ |

## 5. Status per kebutuhan (ringkas, 2026-12-11)

| Kode | Status | Catatan |
|---|---|---|
| TK-01 | ✅ | TTK1: daftar, rincian, riwayat status (tabel `repair_ticket_status_changes`) |
| TK-02 | ✅ | TTK2: mulai, tindakan, suku cadang, biaya, tanggal; tiba di kantor dan lama penanganan otomatis |
| TK-03 | ⬜ | Konfirmasi Tidak Dapat Diperbaiki ada di Admin (AD-33.5) |
| TK-04 | ⬜ | Memakai ulang akun, notifikasi, dan pemindai dari irisan Kurir |

## 6. Cara kerja

Satu task = satu sesi agent = satu commit `feat(TTKx): …`. Prompt:

```text
Baca CLAUDE.md, docs/tasks/teknisi/README.md, dan docs/tasks/teknisi/TK-xx-<slug>.md. Kerjakan task TTKx.
Buat rencana dulu, tunggu persetujuan saya, baru kerjakan.
```

Di akhir task: perbarui bagian "Status implementasi" di PRD, `docs/PROGRESS.md`, log `docs/graphify/log/`, lalu
`python -m graphify save-result …` dan `python -m graphify update .` (lihat `docs/graphify/GRAPHIFY.md`).

### Mesin status tiket (Lampiran B)

```text
Dibuka ──(TK-02.1, perangkat di kantor)──► Diproses ──(TK-03.1, perangkat di kantor)──► Selesai            [terkunci]
                                              └──(TK-03.2, alasan)──► Menunggu Konfirmasi Admin
                                                                         └──(AD-33.5)──► Tidak Dapat Diperbaiki [terkunci]
```

Akibat pada perangkat dan laporan kendala:

| Transisi tiket | Status perangkat | Laporan kendala |
|---|---|---|
| terbentuk (AD-33.3) | Rusak → Perbaikan | Dilaporkan → Dikonfirmasi |
| Diproses | tetap Perbaikan | tetap |
| Selesai | Perbaikan → **Tersedia** (REL-08) | → Selesai |
| Menunggu Konfirmasi Admin | tetap Perbaikan | tetap |
| Tidak Dapat Diperbaiki (dikonfirmasi Admin) | → **Nonaktif** | → Selesai |

Semua transisi lewat kelas tindakan Domain `RepairTickets` dalam satu transaksi; transisi lain ditolak (INT-10).

## 7. Indeks PRD (TK-01–TK-04)

| Kode | PRD | Task | Status |
|---|---|---|---|
| TK-01 | [Melihat Tiket Perbaikan dan Riwayat Perangkat](TK-01-tiket-riwayat-perangkat.md) | TTK1 | ✅ |
| TK-02 | [Pencatatan Penanganan Perbaikan](TK-02-penanganan-perbaikan.md) | TTK2 | ✅ |
| TK-03 | [Penyelesaian Perbaikan](TK-03-penyelesaian-perbaikan.md) | TTK3 | ⬜ |
| TK-04 | [Akun, Profil, dan Notifikasi Teknisi](TK-04-akun-profil-notifikasi.md) | TTK0 | ✅ |

> **Catatan 2026-12-15:** sebagian modul Admin yang disebut ❌ sudah ada di kode. Lihat [`../kurir/REKONSILIASI-2026-12-15.md`](../kurir/REKONSILIASI-2026-12-15.md).

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-11 | Dibuat dari SRS revisi dosen 2026-12-07 § 3.6, mengikuti format `docs/tasks/admin/` |
| 2026-12-15 | Ditambahkan ke repo; catatan rekonsiliasi dengan kode Admin |
