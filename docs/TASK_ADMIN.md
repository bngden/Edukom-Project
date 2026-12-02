# Rencana Task — Role Admin (SIM-Edukom) · disetujui 2026-11-29

Sumber: `docs/srs/SRS_Edukom_Revisi.md` (AD-01 s.d. AD-34), rincian angka di `docs/srs/SRS_Edukom_Lama.md`,
desain `stitch_edukom_erp_design_system/`. Urutan prioritas dokumen mengikuti `CLAUDE.md`; SRS menang atas desain
(`docs/TASK_OWNER.md` bagian 4).

Legenda ketergantungan: ✅ tersedia (T0.x/T1.x atau task Admin sebelumnya) · ⏳ task Admin lain di dokumen ini ·
❌ modul peran lain yang **belum dibangun** (Tentor TN, Kurir KR, Teknisi TK, Owner fase 3 OW).

## Fondasi yang sudah tersedia dari tim

| Fondasi | Dipakai Admin untuk |
|---|---|
| T0.1 Autentikasi, T0.2 Hak akses (`role:admin`), `access_denials` | semua task |
| T0.3 `Audit::record` | semua perubahan data penting |
| T0.4 `Notifier`, `Recipients` | pemberitahuan ke Owner/Tentor |
| T0.5 `PayrollPeriod`, `PeriodGuard`, `VersionTimeline` | AD-22, AD-23, data bertanggal berlaku |
| T1.1 `PolicyParameters` | durasi sesi, toleransi, radius sekolah, tenggat |
| T1.2–T1.3 `HonorRates` (tarif + tingkatan jarak) | AD-23 |
| T1.4 `LeaveRejectionReason` | AD-15 |
| T1.5 Masa simpan (`retention_targets`) | berkas bukti/lampiran dari modul Admin |
| `TracksUsage` / `reference_usage` | larangan hapus data induk yang sudah dipakai |

## Fase TA0 — Fondasi Admin

| Task | Isi | Kode | Ketergantungan | Status |
|---|---|---|---|---|
| TA0.1 | Layout Admin + Beranda Admin berisi data nyata | — | ✅ T0.x, ✅ Data Induk | 🟡 test lulus 2026-11-30 (`AdminOverview`, `GET /api/v1/admin/overview`) |
| TA0.2 | Konsolidasi Data Induk yang sudah ditulis: izin file bersama, migrate, test, PROGRESS | AD-01–03, 05 | ✅ | Kode ada; 5 migration Pending; 138 test belum dijalankan |

## Fase TA1 — Data Induk

| Task | Isi | Kode | Ketergantungan | Status |
|---|---|---|---|---|
| TA1.1 | Sekolah Mitra: sisa AC (Pertemuan Perlu Ditinjau, daftar Pertemuan sebelum nonaktif) | AD-01.8, 01.9 | ⏳ TA2.3 (Pertemuan) | Sebagian |
| TA1.2 | Peserta: impor berkas siswa (templat resmi, laporan per baris) | AD-02.4 | Keputusan CSV/XLSX (XLSX = paket baru) | Belum |
| TA1.3 | Peserta: penanda Perlu Ditinjau pada kelompok/Pertemuan | AD-02.7, 02.8 | ⏳ TA2.2, TA2.3 | Belum |
| TA1.4 | Program: target vs realisasi, lampiran kurikulum | AD-03 sisa | ⏳ TA2.3; ❌ TN-04 | Sebagian |
| TA1.5 | Tentor: akun Tentor dibuat saat simpan; batas akses tentor nonaktif | AD-05 sisa | ✅ T0.1; ditunda oleh user | Sebagian |
| TA1.6 | Tentor nonaktif → Kasus Penggantian | AD-05 sisa | ⏳ TA5.2 | Belum |

## Fase TA2 — Penjadwalan

| Task | Isi | Kode | Ketergantungan |
|---|---|---|---|
| TA2.1 | Kesepakatan jadwal, jam sekolah, libur, tanggal tidak efektif | AD-06 | ✅ AD-01, AD-02 — 🟡 test lulus 2026-11-30 (penanda Perlu Ditinjau → TA2.3) |
| TA2.2 | Kelompok dan rencana sesi (usulan otomatis) | AD-04 | ✅ AD-02, AD-03, TA2.1 — 🟡 test lulus 2026-12-01 (Perlu Ditinjau → TA2.3) |
| TA2.3 | Susun, periksa, terbitkan jadwal Pertemuan | AD-07 | ✅ TA2.1, TA2.2, AD-05 — 🟡 TA2.3a (draf + pemeriksaan) ditulis 2026-12-01; TA2.3b (terbit + halaman + Perlu Ditinjau) berikutnya |
| TA2.4 | Jadwal ulang dan pembatalan Pertemuan | AD-08 | ⏳ TA2.3 |
| TA2.5 | Kesiapan operasional + kendala nonperangkat | AD-09 | ⏳ TA2.3, TA3.2 |

## Fase TA3 — Rujukan dan Aset

| Task | Isi | Kode | Ketergantungan |
|---|---|---|---|
| TA3.1 | Daftar rujukan perangkat (jenis, kategori kendala) | AD-33 | ✅ pola T1.4 |
| TA3.2 | Inventaris perangkat + label QR | AD-29 | ⏳ TA3.1 (QR: perlu cek paket) |
| TA3.3 | Pengajuan pengadaan | AD-28 | ⏳ TA3.1; ❌ OW-09 (keputusan Owner) |
| TA3.4 | Penugasan distribusi + pemantauan serah terima | AD-30, AD-31 | ⏳ TA2.3, TA3.2; ❌ KR (Kurir) |
| TA3.5 | Verifikasi laporan kendala perangkat | AD-32 | ⏳ TA3.2; ❌ TN/KR pelapor (Admin bisa melapor sendiri) |

## Fase TA4 — Administrasi Pembelajaran

| Task | Isi | Kode | Ketergantungan |
|---|---|---|---|
| TA4.1 | Kewajiban dokumen + status kelengkapan | AD-10 | ✅ AD-03, AD-05; ⏳ TA2.3 (penugasan) |
| TA4.2 | Kegiatan penilaian | AD-12 | ⏳ TA2.2, TA2.3 |
| TA4.3 | Verifikasi dokumen tentor | AD-11 | ⏳ TA4.1; ❌ TN-05 (unggah) |
| TA4.4 | Verifikasi laporan Pertemuan | AD-13 | ⏳ TA2.3; ❌ TN-07 (laporan) |

## Fase TA5 — Izin dan Pengganti

| Task | Isi | Kode | Ketergantungan |
|---|---|---|---|
| TA5.1 | Peninjauan izin + pengesahan pengganti | AD-15 | ⏳ TA2.3; ✅ T1.4; ❌ TN-09–TN-12 |
| TA5.2 | Penggantian karena tentor nonaktif | AD-16 | ⏳ TA5.1 |
| TA5.3 | Izin tanpa pengganti → Owner | AD-17 | ⏳ TA5.1; ❌ OW-05 |
| TA5.4 | Rekap izin dan penggantian | AD-18 | ⏳ TA5.1 |

## Fase TA6 — Presensi dan Honorarium

| Task | Isi | Kode | Ketergantungan |
|---|---|---|---|
| TA6.1 | Presensi harian | AD-19 | ⏳ TA2.3; ❌ TN-13 (presensi) |
| TA6.2 | Koreksi presensi | AD-20 | ⏳ TA6.1; ❌ TN-13 |
| TA6.3 | Validasi presensi | AD-21 | ⏳ TA6.1, TA5.1 |
| TA6.4 | Rekap presensi + tutup/buka periode | AD-22 | ⏳ TA6.3, TA5.4; ✅ T0.5 |
| TA6.5 | Perhitungan honorarium + penyesuaian | AD-23 | ⏳ TA6.4, TA4.1 (bonus); ✅ T1.2, T1.3 |
| TA6.6 | Pengajuan honorarium + slip | AD-24 | ⏳ TA6.5; ❌ OW-07 |
| TA6.7 | Sanggahan honorarium | AD-25 | ⏳ TA6.6; ❌ TN (sanggahan), OW-08 |
| TA6.8 | Pencatatan pembayaran + ekspor | AD-26 | ⏳ TA6.6 |

## Fase TA7 — Lintas modul

| Task | Isi | Kode | Ketergantungan |
|---|---|---|---|
| TA7.1 | Peninjauan komponen honor & parameter (baca saja) | AD-27 | ✅ T1.1–T1.3 (API sudah `role:owner,admin`) — **bisa dikerjakan kapan saja** |
| TA7.2 | Daftar Tindak Lanjut | AD-14 | Bertahap: tiap task menambah sumber penandanya |
| TA7.3 | Pencarian dan ekspor laporan | AD-34 | ⏳ modul sumber; batas ekspor = K6 |

## Urutan pengerjaan (disetujui user 2026-11-29: mengikuti nomor)

TA0 (selesai ditulis) → TA2.1 → TA2.2 → TA2.3 → TA2.4 → TA1.x sisa (butuh Pertemuan dari TA2.3) → TA2.5 →
TA3.x → TA4.x → (tunggu modul TN/KR/OW) TA5.x, TA6.x → TA7.2 → TA7.3. TA7.1 (AD-27, baca saja) dapat disisipkan kapan saja.
