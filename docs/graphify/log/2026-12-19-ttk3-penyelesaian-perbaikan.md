# TTK3 — Penyelesaian perbaikan oleh Teknisi

- Branch: feat/TTK3-penyelesaian-perbaikan
- Cakupan: `Repair\RepairTickets::complete` dan `requestUnrepairable`, `Inventory\DeviceIssues::closeAfterRepair`, request `UnrepairableRequest`, aksi `complete`/`unrepairable` di controller web dan API Teknisi, dialog di `teknisi/tiket-detail`, migrasi `add_closing_to_repair_tickets`.
- Test: TeknisiCompletionTest (11 tes); suite penuh 1458 lulus.
