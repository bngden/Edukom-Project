---
type: "query"
date: "2026-12-13T12:59:19.366246+00:00"
question: "Apa yang dikerjakan TT3.1 izin Tentor"
contributor: "graphify"
---

# Q: Apa yang dikerjakan TT3.1 izin Tentor

## Answer

# TT3.1 — Pengajuan izin Tentor (2026-12-13)

- Domain baru `App\Domain\Replacement\LeaveRequests`: `submit`, `withdraw`, `kindFor`, `plannedDeadline`, `adminInService`, `resource`.
- API `TentorLeaveController` (index/store/withdraw milik Tentor; attachment untuk Admin/Owner). Web `Tentor\IzinController` + `tentor/izin.blade.php`.
- Migration `leave_requests`: `reason_type`, `attachment_name`, `withdrawn_at`.
- Aturan: jenis ditetapkan server; setelah jam mulai 409 `MEETING_STARTED`; satu Pertemuan satu kasus terbuka (`LEAVE_ALREADY_ACTIVE`); pengganti tidak bisa izin (`SUBSTITUTE_CANNOT_LEAVE`); sakit mendesak tanpa surat 422; mendesak → Admin (jam layanan) atau Owner.
- Test: `tests/Feature/Tentor/TentorLeaveTest.php` (12). Pasangan Admin: AD-16/18.