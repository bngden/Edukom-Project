# TT5.2 — Sanggahan honorarium (2026-12-13)

- Migration `2026_12_18_000011` (`withdrawn_at`), enum `ObjectionStatus::Withdrawn`, `PayrollObjections::withdraw`, audit `payroll_objection.submitted/withdrawn`.
- `TutorPayslips::detail` memuat `objections`, `can_object`, `objection_deadline`; `Api\V1\TentorObjectionController`; form di `tentor/honorarium-slip.blade.php`. Pasangan: AD-26, OW-08.
- Test: `TentorObjectionTest` (7).
