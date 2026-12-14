# TO3c — Izin mendesak dan eskalasi tanpa pengganti (2026-12-14)

- `Replacement\OwnerLeaveDecisions`; `Api\V1\OwnerEscalationController`; `Web\Owner\EskalasiController`; view `owner/eskalasi/index`. Memanggil `Replacements::approveMany/rejectLeave/assignDirect` dan `NoSubstitute::recordOwnerDecision`. Pasangan: AD-16, AD-18, TN-10.
- Test: `UrgentLeaveEscalationTest` (10).
