# PRD KR-01 — Melihat Tugas Distribusi

| Atribut | Nilai |
|---|---|
| Kode SRS | KR-01 (revisi 2026-12-07) |
| Peran | Kurir |
| Menu | `/kurir/tugas` |
| Task | TKR2 |
| Status | ✅ (TKR2, 2026-12-16) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § KR-01 |
| Diperbarui | 2026-12-11 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Kurir untuk melihat tugas distribusi yang ditugaskan Admin kepadanya. Rincian tugas memuat jenis kegiatan (Pengantaran, Penjemputan, atau Pengantaran Unit Cadangan), tanggal dan waktu pelaksanaan, sekolah tujuan, jumlah unit, daftar unit beserta kode asetnya, dan status tugas. Kurir menerima pemberitahuan saat tugas dibuat atau diubah, melihat informasi bila jadwal Pertemuan terkait berubah, dan menghubungi Admin bila berhalangan karena tugas tidak dapat ditolak melalui sistem.

## 2. User story

**KR-01.1** Sebagai Kurir, saya ingin melihat daftar tugas saya beserta jenis kegiatan, waktu, sekolah tujuan, dan daftar unit agar saya mengetahui perangkat yang harus diantar atau dijemput, ke mana, dan kapan.

**KR-01.2** Sebagai Kurir, saya ingin menerima pemberitahuan saat tugas dibuat atau diubah dan melihat perubahan jadwal Pertemuan terkait agar saya tidak bekerja dengan rencana yang lama.

**KR-01.3** Sebagai Kurir, saya ingin melihat status setiap tugas agar saya mengetahui tugas yang belum, sedang, dan sudah selesai.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-KR-01.1 | Kurir hanya melihat tugas yang ditugaskan kepadanya, dan menerima pemberitahuan saat tugas baru dibuat atau diubah. | ✅ | Daftar `/kurir/tugas` dan `GET /api/v1/courier/assignments` dibatasi `courier_id`; tugas Kurir lain 403 + `access_denials` (`DistributionAssignmentPolicy`). Notifikasi `distribution.assigned/updated/cancelled` sudah dikirim `DistributionAssignments`; tautannya membuka rincian tugas. |
| AC-KR-01.2 | Setiap tugas menampilkan status Ditugaskan, Sedang Berjalan, Selesai, atau Dibatalkan. | ✅ | Tab Akan Datang, Berjalan, Selesai, Dibatalkan beserta jumlahnya; chip status pada tiap tugas. |
| AC-KR-01.3 | Bila jadwal Pertemuan yang terkait tugas berubah, Kurir melihat informasi perubahan tersebut pada tugasnya. | ✅ | Banner "Jadwal berubah" dari `schedule_changed_at`/`schedule_change_note`; Kurir kini juga diberi notifikasi `distribution.schedule_changed`. Banner hilang saat Admin menyesuaikan (AC-AD-31.8). Tombol "tandai sudah dibaca" oleh Kurir tidak dibuat karena penanda itu milik keputusan Admin. |
| AC-KR-01.4 | Kurir tidak dapat menolak tugas melalui sistem. Kurir yang berhalangan menghubungi Admin untuk penggantian. | ✅ | Tidak ada tombol atau endpoint tolak; rincian tugas menampilkan "Berhalangan? Hubungi Admin" beserta nomor Admin aktif. |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini. Peran `kurir` sudah ada di `App\Enums\Role` (T0.1) dan middleware `role` (T0.2).

## 5. Pekerjaan

- [ ] Kelompok rute `/kurir` dengan middleware `auth` + `role:kurir` (dibuat di TKR0, dipakai di sini).
- [ ] Policy `DistributionAssignmentPolicy::view` — hanya `courier_id = auth()->id()`; tugas Kurir lain → 403 + `access_denials`.
- [ ] Daftar tugas dengan tab/penyaring status: **Akan Datang** (Ditugaskan), **Berjalan**, **Selesai**, **Dibatalkan**; urut tanggal–waktu pelaksanaan terdekat.
- [ ] Rincian tugas: jenis kegiatan, tanggal & waktu, sekolah (nama, alamat, tautan peta dari titik lokasi sekolah), Pertemuan terkait, jumlah unit, daftar unit (kode aset, jenis, status pindai).
- [ ] Banner "Jadwal berubah" pada tugas yang Pertemuannya dijadwalkan ulang/dibatalkan setelah tugas dibuat (AD-09) — tampilkan jadwal lama → baru dan waktu perubahan; hilang setelah Admin menyesuaikan tugas atau Kurir menandai sudah dibaca.
- [ ] Tidak ada tombol tolak tugas; tampilkan petunjuk "Berhalangan? Hubungi Admin" beserta kontak Admin.
- [ ] Notifikasi `assignment.created`, `assignment.updated`, `assignment.cancelled`, `assignment.meeting_changed` (pemicu ada di AD-31/AD-09; penerima Kurir disiapkan di sini).
- [ ] Tugas Dibatalkan tetap terlihat (baca saja) beserta alasan pembatalan dari Admin.

## 6. Rancangan data (usulan — difinalkan di rencana agent)

Tabel dimiliki AD-31 (lihat README bagian 3). Kolom minimum yang dibaca Kurir:

- `distribution_assignments`: `id`, `type` (`delivery`, `pickup`, `spare_delivery`), `school_id`, `courier_id` → `users`, `scheduled_at` `DATETIME(6)`, `status` (`assigned`, `in_progress`, `completed`, `cancelled`), `cancel_reason`, `started_at`, `completed_at`, `schedule_changed_at` (diisi saat Pertemuan terkait berubah, dikosongkan saat Admin menyesuaikan).
- `distribution_assignment_meetings`: `assignment_id`, `meeting_id` (satu tugas dapat mencakup beberapa Pertemuan, AC-AD-31.1).
- `distribution_assignment_items`: `assignment_id`, `device_id`, `state` (`pending`, `done`, `not_found`, `removed`).

## 7. API dan halaman

- `GET /api/v1/courier/assignments?status=` — daftar milik sendiri (Resource ringkas).
- `GET /api/v1/courier/assignments/{id}` — rincian + daftar unit + info perubahan jadwal.
- Halaman Blade: `/kurir/tugas`, `/kurir/tugas/{id}` (memanggil Domain yang sama dengan API).

## 8. Ditunda / ketergantungan

- ❌ AD-31 (pembuatan, perubahan, pembatalan tugas, notifikasi ke Kurir).
- ❌ AD-09 (pemicu perubahan jadwal Pertemuan → `schedule_changed_at`).
- Riwayat tugas selesai (KR-06.2) dibangun di task yang sama, PRD [KR-06](KR-06-akun-profil-notifikasi.md).

## 9. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.
- Kurir A tidak dapat membuka tugas Kurir B (API dan halaman) → 403 dan tercatat.
- Tugas Draf/Pertemuan Draf tidak pernah tampil (AD-07.8).
- Tidak ada endpoint tolak tugas (permintaan `POST …/reject` → 404/405).
- Perubahan jadwal Pertemuan menampilkan banner pada tugas terkait.

## 10. Pertanyaan terbuka

- Kapan status berubah Ditugaskan → Sedang Berjalan: saat pemindaian unit pertama (usulan) atau lewat tombol "Mulai Tugas"? Keputusan dipakai juga oleh AC-AD-31.6.
- Apakah Kurir perlu melihat tugas yang dialihkan ke Kurir lain (riwayat) atau langsung hilang dari daftarnya?

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-11 | Dibuat dari SRS revisi dosen 2026-12-07 § KR-01 |
