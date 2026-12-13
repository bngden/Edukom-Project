---
type: "query"
date: "2026-12-13T13:44:54.999472+00:00"
question: "Apa yang dikerjakan TT3.4 riwayat izin Tentor"
contributor: "graphify"
---

# Q: Apa yang dikerjakan TT3.4 riwayat izin Tentor

## Answer

# TT3.4 — Riwayat izin dan penggantian (2026-12-13)

- `App\Domain\Replacement\LeaveHistory::for(Tutor)`; `TentorLeaveController::history`; `IzinController::riwayat` + `tentor/izin-riwayat.blade.php`.
- `Replacements::notify` dibuat public; notifikasi baru di `SubstituteRequests` (accepted/declined/expired) dan `NoSubstitute` (escalated_notice, outcome).
- Test: `TentorLeaveHistoryTest` (5). Pasangan Admin: AD-19.