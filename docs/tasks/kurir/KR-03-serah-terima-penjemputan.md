# PRD KR-03 — Serah Terima Penjemputan Perangkat

| Atribut | Nilai |
|---|---|
| Kode SRS | KR-03 (revisi 2026-12-07) |
| Peran | Kurir |
| Menu | `/kurir/tugas/{id}/penjemputan` |
| Task | TKR5 |
| Status | ✅ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § KR-03, Lampiran B (Aset) |
| Diperbarui | 2026-12-11 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Kurir untuk mencatat penjemputan setiap unit dari sekolah mitra. Kurir memindai label QR setiap unit, sistem mencocokkannya dengan daftar tugas dan memperingatkan bila masih ada unit yang belum dipindai, lalu Kurir mengunggah foto kondisi perangkat sebelum dikemas. Unit bermasalah dapat langsung dilaporkan dari layar penjemputan, dan unit yang tidak ditemukan ditandai dengan alasan. Data yang dicatat adalah unit, waktu, lokasi, foto kondisi, serta keterangan unit bermasalah atau tidak ditemukan; tugas selesai setelah setiap unit dijemput atau ditandai.

## 2. User story

**KR-03.1** Sebagai Kurir, saya ingin memindai label QR setiap unit yang dijemput dan diperingatkan bila masih ada unit yang belum dipindai agar tidak ada perangkat yang tertinggal.

**KR-03.2** Sebagai Kurir, saya ingin mengunggah foto kondisi perangkat sebelum dikemas agar kondisi perangkat saat dijemput terdokumentasi.

**KR-03.3** Sebagai Kurir, saya ingin langsung melaporkan unit yang bermasalah dari layar penjemputan agar kerusakan tercatat tanpa berpindah menu.

**KR-03.4** Sebagai Kurir, saya ingin menandai unit yang tidak ditemukan dengan alasan agar tugas tetap dapat diselesaikan dan Admin dapat menindaklanjutinya.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-KR-03.1 | Kurir memindai label QR setiap unit satu per satu, hanya pada tugas penjemputan miliknya. | ✅ | `/kurir/tugas/{id}/penjemputan`; pemindaian memakai `Handovers::checkScan` bersama (cabang penjemputan). |
| AC-KR-03.2 | Sistem mencocokkan unit yang dipindai dengan daftar tugas dan menampilkan peringatan bila masih ada unit yang belum dipindai. | ✅ | Unit di luar daftar / sudah dijemput / bukan di sekolah tujuan ditolak (`NOT_IN_ASSIGNMENT`, `ALREADY_SCANNED`, `NOT_AT_SCHOOL`); tombol Selesaikan → 409 `UNITS_PENDING` + daftar kode. |
| AC-KR-03.3 | Kurir mengunggah foto kondisi perangkat di sekolah sebelum perangkat dikemas. | ✅ | Foto kamera wajib + lokasi dicek `LocationCheck` (sama dengan KR-02); satu foto per kiriman. |
| AC-KR-03.4 | Unit yang berhasil dijemput kembali berstatus Tersedia dengan lokasi kantor Edukom. Unit yang rusak atau sedang dalam perbaikan tetap pada statusnya dan hanya berpindah lokasi ke kantor. | ✅ | `DistributionAssignments::scan`: Terdistribusi → Tersedia, lokasi kantor; Rusak/Perbaikan tetap + `devices.arrived_at_office_at`. |
| AC-KR-03.5 | Bila unit bermasalah, Kurir dapat langsung melaporkan kendala dari layar penjemputan (KR-04). | ✅ | Tombol Laporkan kendala per unit → formulir KR-04 (`unit`), kembali ke layar penjemputan. |
| AC-KR-03.6 | Bila unit tidak ditemukan, Kurir menandainya Tidak Ditemukan dengan alasan, sehingga tugas dapat diselesaikan dan Admin menerima pemberitahuan untuk menindaklanjuti. | ✅ | `POST …/items/{item}/not-found` alasan wajib; status perangkat tak berubah; notifikasi `distribution.unit_not_found` ke Admin. |
| AC-KR-03.7 | Tugas penjemputan menjadi Selesai setelah setiap unit berhasil dijemput atau ditandai Tidak Ditemukan. | ✅ | Selesai otomatis setelah unit terakhir dijemput/ditandai; notifikasi `distribution.completed`. |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini. Memakai ulang dari TKR3: `handover_records`, `LocationCheck`, unggah foto kamera,
token idempoten; dari TKR4: formulir laporan kendala.

## 5. Pekerjaan

- [ ] Layar penjemputan: daftar unit dengan status Belum dipindai / Dijemput / Bermasalah / Tidak Ditemukan.
- [ ] `Handovers::scanForPickup` — tolak unit yang tidak ada di daftar atau tidak berlokasi di sekolah tujuan, dengan alasan.
- [ ] Tombol "Selesaikan" menampilkan **peringatan** daftar unit belum dipindai; tidak dapat selesai sebelum setiap unit dijemput atau ditandai Tidak Ditemukan (AC-KR-03.2, AC-KR-03.7).
- [ ] Foto kondisi dari kamera sebelum dikemas, lokasi dibaca saat foto (pemeriksaan lokasi sama dengan KR-02).
- [ ] Transisi status saat dijemput (satu transaksi, `lockForUpdate`):
  - Terdistribusi → **Tersedia**, lokasi → kantor Edukom.
  - Rusak / Perbaikan → **status tetap**, lokasi → kantor (AC-KR-03.4). Catat `arrived_at_office_at` untuk tiket (dipakai TK-02.3).
- [ ] Tombol "Laporkan kendala" per unit membuka formulir KR-04 dengan perangkat & sekolah terisi; laporan kerusakan menandai unit Rusak **dan** unit tetap dihitung dijemput, pindah ke kantor (AC-KR-04.3).
- [ ] Tandai **Tidak Ditemukan** dengan alasan wajib: `assignment_items.state = not_found`; **status perangkat tidak berubah** (Hilang hanya lewat konfirmasi Admin, AC-AD-32.3); notifikasi `handover.unit_not_found` ke Admin.
- [ ] Tugas Selesai otomatis setelah semua unit tertangani; notifikasi `assignment.completed` ke Admin.
- [ ] Audit: `handover.unit_picked_up`, `handover.unit_not_found`, `assignment.completed`.

## 6. Rancangan data (usulan — difinalkan di rencana agent)

- `handover_records.direction = pickup`; `recipient_name` kosong.
- `distribution_assignment_items`: `state` (`pending`, `done`, `not_found`, `removed`), `not_found_reason` text null, `issue_report_id` FK null.
- `devices.arrived_at_office_at` `DATETIME(6)` null (atau kolom pada `repair_tickets` bila tiket sudah ada) — diisi saat unit Rusak/Perbaikan tiba di kantor; dipakai TK-01.3 dan TK-02.3.

## 7. API dan halaman

- `POST /api/v1/courier/assignments/{id}/scans` (dipakai bersama KR-02, perilaku sesuai jenis tugas).
- `POST /api/v1/courier/assignments/{id}/pickups` — foto kondisi, koordinat, ketelitian, unit yang dijemput, `client_token`.
- `POST /api/v1/courier/assignments/{id}/items/{item}/not-found` — `{reason}`.
- Halaman `/kurir/tugas/{id}/penjemputan`.

## 8. Ditunda / ketergantungan

- TKR3, TKR4; ❌ AD-31 (tugas penjemputan, termasuk yang dibuat dari laporan kendala AD-33), ❌ AD-32 (konfirmasi Hilang).
- Notifikasi "perangkat sudah tiba di kantor" untuk Teknisi (TK-04.3) dipicu dari sini setelah modul Teknisi ada.

## 9. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.
- Peringatan muncul dan penyelesaian ditolak selama ada unit `pending`.
- Unit Terdistribusi dijemput → Tersedia + lokasi kantor; unit Rusak/Perbaikan → status tetap + lokasi kantor.
- Tidak Ditemukan → status perangkat tidak berubah, Admin menerima notifikasi, tugas dapat Selesai.
- Laporan kerusakan dari layar penjemputan → unit Rusak dan tetap dihitung dijemput.
- Kirim ulang idempoten; tugas pengantaran tidak dapat dipakai di endpoint penjemputan.

## 10. Pertanyaan terbuka

- Foto kondisi: satu foto seluruh unit atau per unit? (sama dengan pertanyaan KR-02).
- Apakah pemeriksaan lokasi (dalam area sekolah) wajib untuk penjemputan? § 5.4.2 menyebut "foto serah terima" tanpa membedakan; usulan: wajib, sama dengan pengantaran.
- Alasan Tidak Ditemukan: teks bebas atau pilihan baku (mis. daftar rujukan baru)?

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-11 | Dibuat dari SRS revisi dosen 2026-12-07 § KR-03 |
