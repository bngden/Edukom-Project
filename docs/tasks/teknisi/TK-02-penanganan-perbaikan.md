# PRD TK-02 — Pencatatan Penanganan Perbaikan

| Atribut | Nilai |
|---|---|
| Kode SRS | TK-02 (revisi 2026-12-07) |
| Peran | Teknisi |
| Menu | `/teknisi/tiket/{id}` |
| Task | TTK2 |
| Status | ✅ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TK-02, Lampiran B (Tiket Servis) |
| Diperbarui | 2026-12-11 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Teknisi untuk mencatat penanganan perbaikan pada tiket. Teknisi mengubah status tiket menjadi Diproses saat mulai menangani perangkat yang sudah berada di kantor, lalu mencatat tindakan perbaikan, suku cadang yang dipakai beserta jumlahnya, biaya perbaikan bila ada, tanggal mulai, dan tanggal selesai. Sistem mencatat tanggal perangkat diterima di kantor dan lama penanganan secara otomatis.

## 2. User story

**TK-02.1** Sebagai Teknisi, saya ingin mengubah status tiket menjadi Diproses saat mulai menangani perangkat yang sudah di kantor agar Admin mengetahui perangkat sedang diperbaiki.

**TK-02.2** Sebagai Teknisi, saya ingin mencatat tindakan perbaikan, suku cadang, biaya, serta tanggal mulai dan selesai agar riwayat perbaikan perangkat tersimpan permanen.

**TK-02.3** Sebagai Teknisi, saya ingin tanggal diterima di kantor dan lama penanganan tercatat otomatis agar kinerja perbaikan dapat dipantau tanpa pencatatan manual.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TK-02.1 | Teknisi mengubah status tiket dari Dibuka menjadi Diproses saat mulai menangani perangkat. Tiket tidak dapat diproses selama perangkat belum berada di kantor. | ✅ | Mulai dari Terbuka saja; `DEVICE_NOT_AT_OFFICE` bila `devices.school_id` bukan kantor; tombol nonaktif di UI. |
| AC-TK-02.2 | Teknisi mencatat tindakan perbaikan, suku cadang, dan biaya pada tiket. | ✅ | Tindakan bertanggal (banyak entri), suku cadang (nama, jumlah ≥ 1, catatan), biaya rupiah bulat ≥ 0, tanggal mulai/selesai. |
| AC-TK-02.3 | Sistem mencatat tanggal perangkat diterima di kantor dan lama penanganan secara otomatis. | ✅ | `repair_tickets.arrived_at_office_at`: diisi saat tiket dibentuk bila perangkat di kantor, atau saat pemindaian penjemputan KR-03. Lama penanganan dihitung (hari kalender). |
| AC-TK-02.4 | Satu perangkat hanya memiliki satu tiket aktif pada satu waktu, dan setiap perubahan tiket tercatat pada riwayat perubahan data (OW-14). | ✅ | `active_device_id` unik (diisi otomatis dari status) + pemeriksaan di `confirmDamage`; audit `repair_ticket.started|updated` dengan nilai sebelum/sesudah. |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini. `Audit::record` (T0.3) tersedia untuk AC-TK-02.4.

## 5. Pekerjaan

- [ ] Tindakan `RepairTickets::start(ticket, technician)`: hanya dari `open`; tolak dengan kode `DEVICE_NOT_AT_OFFICE` bila lokasi perangkat bukan kantor; set `status = in_progress`, `handled_by`, `started_at` bawaan hari ini (dapat diubah); catat riwayat status; notifikasi `repair_ticket.in_progress` ke Admin.
- [ ] Formulir penanganan (hanya saat `in_progress`): tindakan perbaikan (teks, dapat ditambah beberapa entri bertanggal), suku cadang (nama + jumlah, beberapa baris), biaya perbaikan opsional (rupiah, **integer** sesuai konvensi `CLAUDE.md`), tanggal mulai, tanggal selesai (≥ tanggal mulai, ≤ hari ini).
- [ ] `arrived_at_office_at` otomatis:
  - perangkat sudah di kantor saat tiket dibentuk → isi dengan waktu pembentukan tiket;
  - perangkat masih di sekolah → diisi saat penjemputan KR-03 mencatat unit tiba di kantor (listener pada event serah terima).
- [ ] Lama penanganan dihitung, bukan diketik: `finished_at − arrived_at_office_at` (hari) ditampilkan; simpan nilai akhir saat tiket ditutup untuk pelaporan (AD-35/OW-11).
- [ ] Satu tiket aktif per perangkat: indeks unik parsial / kolom `active_device_id` (null saat tiket ditutup) + pemeriksaan di Domain; pembentukan tiket kedua untuk perangkat yang sama ditolak (dipakai AD-33).
- [ ] Setiap perubahan tiket (status, tindakan, suku cadang, biaya, tanggal) → `Audit::record` dengan nilai sebelum/sesudah: `repair_ticket.started`, `repair_ticket.updated`.
- [ ] Penguncian baris saat mengubah tiket agar dua Teknisi tidak menimpa perubahan satu sama lain (REL-03).

## 6. Rancangan data (usulan — difinalkan di rencana agent)

- `repair_tickets` (lihat TK-01) + `active_device_id` unik null, `cost` integer null, `handling_days` integer null.
- `repair_ticket_actions`: `ticket_id`, `performed_on` `DATE`, `description` text, `technician_id`, timestamps.
- `repair_ticket_parts`: `ticket_id`, `name` string, `quantity` integer > 0, `note` null.

## 7. API dan halaman

- `POST /api/v1/technician/tickets/{id}/start`
- `PUT /api/v1/technician/tickets/{id}` — tanggal mulai/selesai, biaya.
- `POST|DELETE /api/v1/technician/tickets/{id}/actions`, `…/parts` (hanya selama `in_progress`).
- Bagian "Penanganan" pada halaman `/teknisi/tiket/{id}`.

## 8. Ditunda / ketergantungan

- TTK1; KR-03 (event unit tiba di kantor); ❌ AD-33 (pembentukan tiket dan pemeriksaan satu tiket aktif di sisi Admin).

## 9. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.
- Mulai proses saat perangkat di sekolah → ditolak `DEVICE_NOT_AT_OFFICE`.
- Mulai proses dari status selain Dibuka → 422.
- Penjemputan KR-03 mengisi `arrived_at_office_at`; lama penanganan dihitung benar.
- Tiket aktif kedua untuk perangkat yang sama ditolak (termasuk uji paralel).
- Setiap perubahan menghasilkan baris audit dengan nilai sebelum/sesudah.
- Biaya negatif / jumlah suku cadang 0 → 422.

## 10. Pertanyaan terbuka

- Apakah suku cadang perlu dari daftar baku (stok), atau cukup teks bebas? SRS tidak menyebut stok suku cadang; usulan: teks bebas + jumlah.
- Satuan "lama penanganan": hari kalender atau hari kerja? Usulan: hari kalender.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-11 | Dibuat dari SRS revisi dosen 2026-12-07 § TK-02 |
