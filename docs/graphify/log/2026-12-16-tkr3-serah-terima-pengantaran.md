# TKR3 — Serah terima pengantaran

- Branch: feat/TKR3-serah-terima-pengantaran
- Cakupan: KR-02. Migrasi `handover_records` (juga mencatat upaya ditolak), `LocationCheck` bersama di `app/Domain/Shared`, `Handovers::checkScan/confirmDelivery` (idempoten per `client_token`, kunci baris perangkat), layar `/kurir/tugas/{id}/serah-terima` + API `/courier/assignments/{id}/scans|deliveries`.
- Test: 11 tes baru (KurirHandoverTest).
