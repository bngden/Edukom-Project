# PRD TK-01 — Melihat Tiket Perbaikan dan Riwayat Perangkat

| Atribut | Nilai |
|---|---|
| Kode SRS | TK-01 (revisi 2026-12-07) |
| Peran | Teknisi |
| Menu | `/teknisi/tiket` |
| Task | TTK1 |
| Status | ✅ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TK-01, Lampiran B (Tiket Servis) |
| Diperbarui | 2026-12-11 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Teknisi untuk melihat daftar tiket perbaikan yang terbentuk dari laporan kendala yang dikonfirmasi Admin. Daftar dapat disaring berdasarkan status, tanggal, dan perangkat. Setiap tiket menampilkan identitas perangkat, laporan kendala, foto kerusakan, pelapor, lokasi perangkat, dan riwayat perbaikan sebelumnya, serta keterangan Menunggu Unit Dijemput bila perangkat masih berada di sekolah.

## 2. User story

**TK-01.1** Sebagai Teknisi, saya ingin melihat dan menyaring daftar tiket perbaikan berdasarkan status, tanggal, dan perangkat agar saya dapat mengatur urutan pekerjaan.

**TK-01.2** Sebagai Teknisi, saya ingin melihat laporan kendala, foto, pelapor, dan riwayat perbaikan sebelumnya pada setiap tiket agar saya dapat memeriksa kerusakan dengan informasi yang lengkap.

**TK-01.3** Sebagai Teknisi, saya ingin mengetahui tiket yang perangkatnya masih di sekolah agar saya tidak menunggu perangkat yang belum dijemput.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TK-01.1 | Teknisi melihat daftar tiket dengan penyaring status, tanggal, dan perangkat. | ✅ |  |
| AC-TK-01.2 | Setiap tiket menampilkan perangkat, laporan kendala, foto, pelapor, lokasi perangkat, dan riwayat perbaikan sebelumnya. | ✅ |  |
| AC-TK-01.3 | Tiket untuk perangkat yang masih berada di sekolah diberi keterangan Menunggu Unit Dijemput. | ✅ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

## 5. Pekerjaan

- [ ] Daftar `/teknisi/tiket`: kolom nomor tiket, kode aset + jenis, kategori kendala, tanggal dibuat, lokasi perangkat, status, lama terbuka.
- [ ] Penyaring: status (Dibuka, Diproses, Menunggu Konfirmasi Admin, Selesai, Tidak Dapat Diperbaiki), rentang tanggal dibuat, perangkat (kode aset / jenis). Bawaan: tiket aktif (Dibuka, Diproses, Menunggu Konfirmasi Admin).
- [ ] Lencana **Menunggu Unit Dijemput** bila lokasi perangkat = sekolah (dihitung dari lokasi perangkat saat ini, bukan kolom statis); tombol "Mulai Proses" nonaktif untuk tiket ini (lihat TK-02).
- [ ] Rincian tiket: identitas perangkat (kode aset, jenis, merek, tipe, nomor seri), laporan kendala (kategori, uraian, waktu), foto kerusakan (disk privat, dibuka lewat pemeriksaan hak akses), pelapor (nama + peran saja — tanpa data pribadi lain), lokasi perangkat, riwayat status tiket, dan **riwayat perbaikan sebelumnya** pada perangkat yang sama (tiket Selesai/Tidak Dapat Diperbaiki terdahulu beserta tindakan dan suku cadang).
- [ ] Teknisi melihat **semua** tiket (bukan hanya miliknya) — belum ada konsep penugasan tiket per Teknisi di SRS.
- [ ] Data siswa, sekolah selain nama/alamat lokasi, dan data penggajian tidak pernah dimuat di Resource Teknisi.

## 6. Rancangan data (usulan — difinalkan di rencana agent)

`repair_tickets` (pemilik AD-33; buat di sini bila belum ada):

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id`, `number` | | nomor tampil, mis. `TKT-2026-0001` |
| `device_id` | FK | indeks unik parsial untuk tiket aktif (lihat TK-02, AC-TK-02.4) |
| `issue_report_id` | FK | laporan kendala sumber |
| `status` | string | `open`, `in_progress`, `completed`, `awaiting_admin`, `unrepairable` |
| `opened_at` | `DATETIME(6)` | saat Admin mengonfirmasi |
| `arrived_at_office_at` | `DATETIME(6)` null | otomatis (TK-02.3) |
| `started_at`, `finished_at` | `DATE` null | diisi Teknisi (TK-02.2) |
| `closed_at` | `DATETIME(6)` null | |
| `handled_by` | FK `users` null | Teknisi terakhir yang menangani |

`repair_ticket_status_changes`: `ticket_id`, `from`, `to`, `actor_id`, `note`, `created_at`.

## 7. API dan halaman

- `GET /api/v1/technician/tickets?status=&from=&to=&device=` — paginasi.
- `GET /api/v1/technician/tickets/{id}` — rincian + riwayat perbaikan perangkat.
- Halaman `/teknisi/tiket`, `/teknisi/tiket/{id}`.

## 8. Ditunda / ketergantungan

- ❌ AD-33 (pembentukan tiket saat konfirmasi), ❌ AD-30 (perangkat), KR-04/TN-18 (laporan + foto), KR-03 (lokasi kembali ke kantor).

## 9. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.
- Penyaring status/tanggal/perangkat menghasilkan baris yang benar.
- Perangkat berlokasi di sekolah → lencana Menunggu Unit Dijemput; setelah dijemput (lokasi kantor) → lencana hilang.
- Riwayat perbaikan sebelumnya tampil urut terbaru, termasuk tiket yang ditangani Teknisi lain.
- Resource Teknisi tidak memuat kolom data pribadi pelapor maupun data siswa/penggajian.
- Kurir, Tentor → 403 pada semua endpoint `/technician/*`; Admin → sesuai AD-33 (lihat).

## 10. Pertanyaan terbuka

- Apakah ada lebih dari satu Teknisi, dan perlukah tiket diambil/ditugaskan ke Teknisi tertentu? SRS tidak mengatur; usulan: semua Teknisi melihat semua tiket, `handled_by` mencatat siapa yang memproses.
- Prioritas tiket (mis. perangkat dibutuhkan Pertemuan terdekat) — tidak ada di SRS; tidak dibangun kecuali diminta.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-11 | Dibuat dari SRS revisi dosen 2026-12-07 § TK-01 |
