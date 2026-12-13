---
type: "query"
date: "2026-12-13T13:05:39.229143+00:00"
question: "Apa yang dikerjakan TT3.2 pilih calon pengganti Tentor"
contributor: "graphify"
---

# Q: Apa yang dikerjakan TT3.2 pilih calon pengganti Tentor

## Answer

# TT3.2 — Pemilihan calon pengganti (2026-12-13)

- Domain baru `App\Domain\Replacement\TutorSubstitutes` (`candidates`, `requests`, `send`, `markNoSubstitute`) memakai `Replacements::candidates` dan `SubstituteRequests::candidatesFor/send`.
- `SubstituteRequests::send(..., $allowPending)` untuk izin mendesak; `respond` membatalkan permintaan lain saat satu calon menerima (`cancelOtherWaiting`) dan menolak hanya menjadikan Perlu Tindak Lanjut bila tak ada permintaan lain menunggu (`hasOtherWaiting`).
- API di `TentorLeaveController`; web `IzinController::calon` + `tentor/izin-calon.blade.php`.
- Test: `tests/Feature/Tentor/TentorSubstituteChoiceTest.php` (10). Pasangan Admin: AD-16/17/18.