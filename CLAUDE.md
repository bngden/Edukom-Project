# SIM-Edukom — Panduan untuk Agent

SIM-Edukom adalah ERP untuk CV Edukom Jaya Abadi (layanan pembelajaran TIK di SD mitra).
Peran: Owner, Admin, Tentor, Kurir, Teknisi. Irisan Owner (fase 0–2) sudah dibangun; pengembangan saat ini:
**irisan role Admin** mengikuti SRS revisi 2026-12-07 (Laravel, API JSON `/api/v1`, halaman Blade yang memanggil
Domain yang sama; desain dari Stitch).

## Peta dokumen

| File | Isi | Boleh diubah agent? |
|---|---|---|
| `CLAUDE.md` | Panduan ini | Hanya menambah bagian yang diminta task (misal "Perintah", "Hak akses", "Data berversi") |
| `docs/README.md` | Indeks seluruh dokumen | Ya (tambah baris saat menambah dokumen) |
| `docs/tasks/owner/` | Irisan Owner: `TASK_OWNER.md` (rencana), `T*.md` (satu task per file), `API_OWNER.md` | **Tidak** |
| `docs/tasks/admin/README.md` | Rencana irisan Admin: peta penomoran, fase & task TA-R*/TA*, status, indeks PRD | Ya, hanya kolom status/catatan |
| `docs/tasks/admin/AD-xx-*.md` | PRD per fitur Admin (AD-01–AD-40): kebutuhan, user story, AC + status, kondisi kode, pekerjaan, data, API, halaman, test | Ya: kolom status AC, "Kondisi kode", centang "Pekerjaan", "Riwayat dokumen" |
| `docs/tasks/tentor/README.md` | Rencana irisan Tentor: prinsip, fondasi dari Admin, pasangan TN↔AD, task TT*, status, indeks PRD | Ya, hanya kolom status/catatan |
| `docs/tasks/tentor/TN-xx-*.md` | PRD per fitur Tentor (TN-01–TN-19), format sama dengan PRD Admin | Ya: kolom status AC, "Kondisi kode", centang "Pekerjaan", "Riwayat dokumen" |
| `docs/srs/SRS_Edukom_Revisi.md` | SRS terbaru (revisi dosen 2026-12-07): kebutuhan per peran OW, AD (AD-01–AD-40), TN, KR, TK. KU lama dipindah ke peran (AD-37–AD-40, OW-14) | **Tidak** |
| `docs/srs/arsip/SRS_Edukom_Revisi_2026-11.md` | SRS revisi sebelumnya (AD-01–AD-34 + KU-01–KU-10). Hanya untuk menelusuri kode lama | **Tidak** |
| `docs/srs/SRS_Edukom_Lama.md` | SRS lama per modul (ADM, IZN, PAY, AST, RPT, SET) — rincian angka/aturan yang hilang di revisi | **Tidak** |
| `docs/DECISIONS.md` | Keputusan Owner dan default yang dipakai | Tidak (diisi manusia) |
| `docs/PROGRESS.md` | Status task, asumsi, hal yang perlu dikonfirmasi | **Ya** (wajib diisi di akhir task) |
| `design/stitch/` | HTML + screenshot dari Stitch MCP (diisi di T2.1) | Ya, hanya di T2.1 |

Urutan prioritas bila ada yang bertentangan: **DECISIONS.md → file task → PRD → SRS revisi → SRS lama → desain Stitch**.
Kode kebutuhan di komentar kode lama (sebelum 2026-12-07) memakai penomoran arsip; peta kode lama → baru ada di
`docs/tasks/admin/README.md` bagian "Peta penomoran".
Desain Stitch hanya acuan tampilan, bukan acuan aturan bisnis.

## Cara kerja per task

1. Kerjakan **hanya** task yang diminta (misalnya `docs/tasks/owner/T0.2-hak-akses.md`). Jangan mengerjakan task lain.
2. Mulai dengan rencana singkat: file yang akan dibuat/diubah, migration, endpoint, dan daftar test. Tunggu persetujuan.
3. Bila ada hal yang tidak diatur di task, cari di SRS (kode kebutuhan disebut di task). Bila tetap tidak ada,
   **berhenti dan tanya**, atau ambil asumsi paling sederhana dan catat di laporan. Jangan mengarang fitur.
4. Selesai bila semua butir Definition of Done terpenuhi, `php artisan test` dan `./vendor/bin/pint --test` lulus.
5. Perbarui `docs/PROGRESS.md`: status, ringkasan perubahan, asumsi, hal yang perlu dikonfirmasi.
6. Jangan commit atau push kecuali diminta. Usulkan pesan commit: `feat(T0.2): <ringkasan>`.

## Konvensi kode

- Bahasa kode Inggris (kelas, tabel, kolom, nilai enum snake_case). Label dan pesan ke pengguna bahasa Indonesia.
- Uang: integer rupiah (`BIGINT UNSIGNED`). Dilarang float untuk uang.
- Zona waktu `Asia/Jakarta`. Tanggal berlaku bertipe `DATE`; waktu kejadian `DATETIME(6)`.
- Data induk dan riwayat tidak dihapus; pakai status aktif/nonaktif.
- Perubahan data penting dicatat lewat `App\Domain\Audit\Audit::record(...)` (tersedia setelah T0.3).
- Setiap endpoint dilindungi middleware `role` / Policy di server; setiap feature test menguji akses semua role.
- Validasi lewat FormRequest. Aturan bisnis di `app/Domain/<Konteks>/` (Actions/Services), bukan di Controller.
- Struktur: `app/Enums`, `app/Domain/<Konteks>`, `app/Http/Controllers/Api/V1`, `app/Http/Requests/Api/V1`,
  `app/Http/Resources/V1`.
- Respons API: `{ "data": ... }`, daftar dengan `meta` paginasi; galat `{ "message", "code", "errors" }`
  (401 UNAUTHENTICATED, 403 FORBIDDEN, 404 NOT_FOUND, 409 CONFLICT, 422 VALIDATION_ERROR, 423 LOCKED).
- Operasi tulis lintas tabel dibungkus `DB::transaction`.
- Nilai kebijakan (durasi, toleransi, tarif, batas waktu) tidak di-hardcode; ambil dari `PolicyParameters`
  / `HonorRates` (tersedia setelah T1.1–T1.3).
- Migration lama yang sudah dijalankan tidak diubah; buat migration baru.
- Jangan memasang atau meng-upgrade paket di luar yang disebut task tanpa bertanya.

## Perintah

| Keperluan | Perintah |
|---|---|
| Setup lokal | `composer install` → `cp .env.example .env` → `php artisan key:generate` → isi `DB_*` dan `SEED_*` → `php artisan migrate` |
| Akun bawaan (hanya `APP_ENV=local`) | `php artisan db:seed` → owner@edukom.test, admin@edukom.test (kata sandi dari `SEED_OWNER_PASSWORD` / `SEED_ADMIN_PASSWORD`) |
| Membuat akun | `php artisan edukom:create-user {role} {email} {name}` (kata sandi interaktif) |
| Menjalankan test | `php artisan test` (Pest). Filter: `php artisan test --filter=Login` |
| Database test | MySQL lokal Laragon `db_edukom_test` (diatur di `phpunit.xml`; buat sekali `CREATE DATABASE db_edukom_test`, nyalakan MySQL Laragon). `RefreshDatabase` = `migrate:fresh`. DB dev tetap remote `db_edukom` (MariaDB 11.8): jangan bergantung urutan key JSON, dan `distinct()` pada relasi ber-`orderBy` perlu `reorder()`. |
| Format kode | `./vendor/bin/pint --test` (cek), `./vendor/bin/pint` (rapikan) |
| Tampilan web | `npm install` → `npm run build` (atau `npm run dev`) → `php artisan serve` → `/login`. Desain: skill `.claude/skills/frontend-design` |
| Dokumentasi API | `php artisan scribe:generate` → `/docs`; ringkasan endpoint Owner: `docs/tasks/owner/API_OWNER.md` |
| Data demo (hanya local) | `php artisan db:seed --class=DemoSeeder` (setelah `db:seed`) |
| Data demo Admin (hanya local) | `php artisan db:seed --class=AdminDemoSeeder` (setelah `db:seed`): sekolah, kelas, siswa, program, tentor, kalender, kelompok, rencana sesi, dan draf jadwal; dilewati bila sudah ada |
| Masa simpan | `php artisan edukom:purge-retention [--dry-run]` (terjadwal 02.00 WIB; butuh `schedule:run` tiap menit) |
| Peta kode (graphify) | `python -m graphify query "<pertanyaan>"`; setelah mengubah kode: `python -m graphify update .` |

Catatan:
- **Tombol "Tambah…/Ubah…" tidak merespons?** Dialog dibuka oleh `resources/js/app.js`. Bila ada berkas `public/hot`
  sisa `npm run dev` yang sudah dimatikan, halaman memuat JS dari server dev yang mati sehingga semua tombol dialog diam.
  Hapus `public/hot` lalu `npm run build`, atau jalankan lagi `npm run dev`. Cek galat di Console browser (`[edukom] ...`).
- Query harus terparsial: jangan `Model::all()` / `get()` tanpa batas; pakai paginasi/`chunk`/`lazy`, pilih kolom yang perlu, eager load, dan indeks untuk kolom filter.
- Feature test API mengirim `spaHeaders()` (Referer `http://localhost`) agar Sanctum memakai sesi.

## Hak akses

- Setiap route API yang dilindungi memakai `auth:sanctum` lalu `role:<peran,...>`, misalnya
  `Route::middleware(['auth:sanctum', 'role:owner,admin'])`. Nilai peran sama dengan `App\Enums\Role`
  (`owner`, `admin`, `tentor`, `kurir`, `teknisi`). Bila nama peran salah ketik, aplikasi langsung melempar exception.
- Belum login → 401 `UNAUTHENTICATED`. Peran tidak cocok → 403 `FORBIDDEN`.
- Pembatasan per objek (data milik sendiri, SEC-05) memakai Policy/Gate (`Gate::authorize`, `$this->authorize`).
- **Tidak ada `Gate::before`.** Owner tidak otomatis boleh melakukan semua hal; setiap kemampuan Owner harus diatur jelas.
- Setiap 403 dari middleware `role` atau Policy/Gate dicatat otomatis ke tabel `access_denials`
  (`App\Domain\Access\Actions\RecordAccessDenial`, dipanggil dari `bootstrap/app.php`). Galat bisnis 403 lewat
  `ApiException::forbidden()` (misalnya `ACCOUNT_INACTIVE`) dan `abort(403)` tidak dicatat.
- Test: `actingAsRole(Role::Owner)` membuat user dengan peran tersebut lalu login, dan mengembalikan `User`.
  Dataset matriks akses (`tests/Datasets/Roles.php`): `all_roles`, `all_roles_except_owner`,
  `all_roles_except_owner_admin`, atau `->with(rolesExcept(Role::Owner, Role::Admin))` untuk kombinasi lain.

```php
it('menolak role selain owner', function (Role $role) {
    actingAsRole($role);
    $this->withHeaders(spaHeaders())->getJson('/api/v1/...')->assertForbidden();
})->with('all_roles_except_owner');
```

## Riwayat perubahan (audit)

- Catat setiap perubahan data penting dengan `App\Domain\Audit\Audit::record($action, $subject, $before, $after, $reason)`
  **di dalam** `DB::transaction` yang sama dengan perubahannya (bila transaksi batal, catatan ikut batal).
- `$action`: `<subjek>.<kejadian>` snake_case, misalnya `policy_parameter.version_created`.
- `$subject`: model Eloquent (label diambil dari kolom `name`, kalau tidak ada dari ID) atau
  `['type' => ..., 'id' => ..., 'label' => ...]` untuk subjek non-model.
- Bila `$before` dan `$after` diisi, hanya atribut yang berubah yang disimpan. Key yang mengandung
  `password`, `token`, atau `secret` disamarkan `***`.
- Pelaku diambil otomatis dari user login; tanpa login (command, job) → pelaku `system`.
- Tabel `audit_logs` append-only: model melempar exception saat update/delete, dan trigger DB menolak
  UPDATE/DELETE. Penghapusan hanya lewat `php artisan edukom:purge-audit --before=YYYY-MM-DD`.
- Sudah tercatat otomatis: `access.denied` (setiap 403 otorisasi), `auth.account_locked`, `audit.purged`.
- `subject_type` memakai alias morph map (`AppServiceProvider`): `policy_parameter`, `honor_component`,
  `leave_rejection_reason`, `retention_run`, `payroll_period`, dst. Model baru yang menjadi subjek audit wajib
  ditambahkan ke morph map (`User` sengaja tidak).
- Audit versi (`VersionTimeline`) memakai `versionSubject()`: versi milik objek lain mencatat **objek induknya**
  (versi parameter → parameter, tarif/set tingkatan → komponen honor), agar `GET /audit-logs?subject_type=&subject_id=`
  memuat seluruh riwayat objek itu.
- API: `GET /api/v1/audit-logs` (owner, admin), filter `subject_type`, `subject_id`, `actor_id`, `action`,
  `date_from`, `date_to` (YYYY-MM-DD), 25 per halaman, terbaru dulu.

## Notifikasi

- Kirim lewat `App\Domain\Notification\Notifier::send($users, new EdukomNotification(event: 'procurement.submitted',
  title: ..., message: ..., subjectType: ..., subjectId: ..., actionUrl: '/owner/pengadaan/12'))`. Boleh dipanggil di
  dalam transaksi: notifikasi baru dikirim setelah commit, dan kegagalan kirim hanya dicatat di log (proses pemicu tetap sukses).
- Penerima umum: `Recipients::owners()`, `Recipients::admins()` (user aktif saja).
- Kode event ditulis di task yang membuat pemicunya. Jangan memuat data kesehatan atau data pribadi yang tidak perlu.
- API (semua peran login, hanya milik sendiri; milik user lain → 404): `GET /api/v1/notifications?status=unread|read|all`
  (20 per halaman), `GET /notifications/unread-count`, `POST /notifications/{id}/read`, `POST /notifications/read-all`.

## Data referensi (alasan baku)

- Alasan penolakan izin/calon pengganti: `LeaveRejectionReason` (dikelola Owner; Admin hanya memilih yang `is_active`).
  API `GET /api/v1/leave-rejection-reasons` (owner: `status=active|inactive|all`, `search`; admin: selalu aktif saja).
- Model referensi yang boleh dihapus hanya bila belum dipakai memakai `App\Domain\Reference\TracksUsage`
  (`isUsed()`, `usageCount()`), dihitung oleh `ReferenceUsage::countsFor()` dari registry `config('edukom.reference_usage')`.
- **Modul pemakai wajib:** (1) mendaftarkan `[tabel, kolom_fk]`-nya di `edukom.reference_usage`, dan (2) menyimpan
  **salinan nama alasan** saat dipakai, agar perubahan nama atau penonaktifan tidak mengubah data lama.
- Hapus alasan yang sudah dipakai → 409 `REFERENCE_IN_USE`.

## Masa simpan data

- Masa simpan per jenis (`RetentionCatalog`: `attendance_evidence`, `leave_attachment`, `handover_photo`,
  `honorarium_slip`, `audit_log`) adalah parameter kebijakan grup `retention` (`retention_<jenis>_months`); diubah lewat
  `POST /api/v1/policy-parameters/{key}/versions`.
- `php artisan edukom:purge-retention [--dry-run]` (terjadwal harian 02.00 WIB di `routes/console.php`). Berkas yang lebih
  tua dari batas dihapus dan kolom berkasnya dikosongkan; **baris data tidak dihapus**. `audit_log` dihapus lewat
  `AuditPurger` (satu-satunya jalur hapus riwayat). Hasil di `retention_runs`, audit `retention.purged`, notifikasi Owner.
- **Modul yang menyimpan berkas bukti/lampiran/foto/slip wajib** mendaftarkan `[Model::class, kolom_tanggal, kolom_berkas]`
  di `config('edukom.retention_targets')` (satu path per baris, disk bawaan).
- Data induk yang sudah dipakai (sekolah, tentor, program, perangkat) tidak boleh punya endpoint hapus bebas: pakai
  status nonaktif, dan bila hapus diizinkan task, wajib cek `TracksUsage::isUsed()` (pola T1.4).
- API (owner): `GET /api/v1/retention`, `GET /retention-runs`, `POST /retention-runs/dry-run`.

## Data berversi

- Nilai kebijakan (parameter, tarif, tingkatan jarak) disimpan sebagai versi dengan tanggal berlaku, tidak pernah ditimpa.
- Tabel versi: `$table->effectiveDating();` (kolom `effective_from`, `effective_to`, `reason`, `created_by`,
  `cancelled_at`, `cancelled_by`, `cancel_reason`) + indeks `(kolom deret, effective_from)`.
- Model: `use HasEffectiveDating;` dan definisikan `versionSeries()` = query versi sejenis, misalnya
  `static::query()->where('key', $this->key)`. Versi aktif: `->activeOn($tanggal)`; status: `$v->versionStatus()`
  (Terjadwal, Berlaku, Berakhir, Dibatalkan).
- Tambah versi hanya lewat `VersionTimeline::add(new Model([... 'effective_from' => ...]), $alasan)`: menolak tanggal
  di periode terkunci (423 `LOCKED_PERIOD`) dan tanggal ≤ versi terakhir (409), menutup versi sebelumnya H-1,
  mencatat audit `<model>.version_created`.
- Batalkan lewat `VersionTimeline::cancel($versi, $alasan)`: hanya versi terakhir yang belum berlaku; versi sebelumnya
  kembali tanpa tanggal akhir; audit `<model>.version_cancelled`.
- Periode penggajian: `PayrollPeriod` (satu bulan kalender). `PeriodGuard::isLocked($tanggal)` /
  `assertNotLocked($tanggal, $field)`; bulan tanpa periode dianggap terbuka.
- Test memakai model contoh `Tests\Fixtures\TestVersion` (tabel dari `tests/database/migrations`, dimuat oleh `tests/TestCase.php`).
