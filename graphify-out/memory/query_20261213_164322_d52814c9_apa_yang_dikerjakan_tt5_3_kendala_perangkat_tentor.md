---
type: "query"
date: "2026-12-13T16:43:22.882270+00:00"
question: "Apa yang dikerjakan TT5.3 kendala perangkat Tentor"
contributor: "graphify"
---

# Q: Apa yang dikerjakan TT5.3 kendala perangkat Tentor

## Answer

# TT5.3 — Kendala perangkat Tentor (2026-12-13)

- Migration `2026_12_18_000012` (`is_damage`), `DeviceIssues::report` membedakan kerusakan vs kendala biasa; `Inventory\TutorDevices` (lookup per sekolah penugasan sah, report, mine); `Api\V1\TentorDeviceIssueController`; `Web\Tentor\KendalaController`; view `tentor/kendala.blade.php`. Pasangan: AD-33, AD-34, TK.
- Test: `TentorDeviceIssueTest` (7).