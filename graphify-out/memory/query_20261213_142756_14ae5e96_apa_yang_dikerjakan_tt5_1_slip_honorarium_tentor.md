---
type: "query"
date: "2026-12-13T14:27:56.516301+00:00"
question: "Apa yang dikerjakan TT5.1 slip honorarium Tentor"
contributor: "graphify"
---

# Q: Apa yang dikerjakan TT5.1 slip honorarium Tentor

## Answer

# TT5.1 — Slip dan status pembayaran (2026-12-13)

- Migration `2026_12_18_000010` (`receipt_confirmed_at`), `App\Domain\Payroll\TutorPayslips` (list, own, open, detail, confirmReceipt) memakai `PayrollPayments::status` dan `PayrollController::slipDownloadFor`.
- `TentorPayslipController`, `Web\Tentor\HonorariumController`, views `tentor/honorarium*.blade.php`. Pasangan: AD-25, AD-27.
- Test: `TentorPayslipTest` (6).