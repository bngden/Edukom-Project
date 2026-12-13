---
type: "query"
date: "2026-12-13T13:38:55.195038+00:00"
question: "Apa yang dikerjakan TT3.3 tanggapan permintaan pengganti Tentor"
contributor: "graphify"
---

# Q: Apa yang dikerjakan TT3.3 tanggapan permintaan pengganti Tentor

## Answer

# TT3.3 — Tanggapan permintaan menjadi pengganti (2026-12-13)

- `App\Domain\Replacement\SubstituteInbox` (`list`, `own`, `resource`, `respond`, `withdraw`, `assertNoAcceptedConflict`) membungkus `SubstituteRequests::respond`.
- `SubstituteRequests`: `withdrawAccepted` (sebelum disahkan; kasus kembali `waiting_substitute`), `declineConflicting` (bentrok → ditolak otomatis), notifikasi `received` diperkaya (sekolah, kelompok, jam, transport).
- API `TentorSubstituteRequestController`; web `PermintaanPenggantiController` + `tentor/permintaan-pengganti.blade.php`; `TentorNotificationLinks` memetakan `substitute_request.` ke halaman ini.
- Migration `2026_12_18_000008` (`withdrawn_at`). Test: `TentorSubstituteInboxTest` (10). Pasangan Admin: AD-16/17.