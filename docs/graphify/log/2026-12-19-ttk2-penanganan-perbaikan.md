# TTK2 — Penanganan perbaikan oleh Teknisi

- Branch: feat/TTK2-penanganan-perbaikan
- Cakupan: domain `Repair\RepairTickets` (start, update, addAction/removeAction, addPart/removePart, handlingDays), 4 FormRequest `Requests\Technician`, aksi tambahan di `Web\Teknisi\TiketController` dan `Api\V1\TechnicianTicketController`, migrasi `add_handling_to_repair_tickets` (+ tabel `repair_ticket_actions`, `repair_ticket_parts`), hook di `DeviceIssues::confirmDamage` dan `DistributionAssignments::scan`.
- Test: 16 tes baru (TeknisiHandlingTest).
