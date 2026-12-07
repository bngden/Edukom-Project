# TA-R3 — AD-05 Tentor: akun + undangan aktivasi (2026-12-07)

- `app/Domain/Tutor/TutorAccounts.php` (baru): ensureAccount, sendInvitation, activate, allowsLogin, status.
- `app/Domain/Tutor/Tutors.php`: create/update membuat atau menyamakan akun; resendInvitation; delete ikut menghapus akun belum aktif.
- `app/Domain/Auth/Actions/LoginUser.php`: tolak tentor Nonaktif di luar masa akses (`TUTOR_ACCESS_ENDED`).
- `app/Domain/Policy/ParameterCatalog.php`: `inactive_tutor_access_days` (30 hari).
- `config/auth.php`: broker `invitations` (7 hari).
- `app/Mail/TutorInvitationMail.php`, `resources/views/mail/tutor-invitation.blade.php`.
- `app/Http/Controllers/Web/ActivationController.php`, `resources/views/auth/aktivasi.blade.php`, rute `/aktivasi`.
- API `POST /tutors/{tutor}/invitation`; web `POST /admin/tentor/{tutor}/undangan`.
- Migration `create_tutor_tables`: email wajib unik, invited_at, activated_at.
- Test: `tests/Feature/Tutor/TutorAccountTest.php`.
