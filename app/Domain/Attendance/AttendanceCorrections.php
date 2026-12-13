<?php

namespace App\Domain\Attendance;

use App\Domain\Audit\Audit;
use App\Domain\Files\FileRules;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Domain\Payroll\PeriodRecap;
use App\Domain\Policy\PolicyParameters;
use App\Enums\AttendanceStatus;
use App\Enums\CorrectionKind;
use App\Enums\CorrectionStatus;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Meeting;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Koreksi presensi (AD-21). Pengajuan dibuat modul Tentor (TN-15); `submit` dan `provideInfo` disediakan agar logikanya
 * teruji. Data presensi asli tidak pernah diubah: koreksi hanya menambah jam pulang koreksi dan penanda Dikoreksi.
 */
class AttendanceCorrections
{
    /**
     * @param  array{kind: CorrectionKind, reason: string, evidence_path?: ?string, school_sheet_attached?: bool}  $data
     */
    public static function submit(Meeting $meeting, Tutor $tutor, array $data): AttendanceCorrection
    {
        PeriodRecap::assertEditable($meeting->date);
        $days = (int) (app(PolicyParameters::class)->getOrNull('attendance_correction_deadline_days') ?? 60);
        if ($meeting->date->addDays($days)->endOfDay()->isPast()) {
            throw ApiException::conflict("Batas pengajuan koreksi {$days} hari setelah Pertemuan telah lewat.", [], 'CORRECTION_DEADLINE_PASSED');
        }
        if (trim((string) ($data['reason'] ?? '')) === '') {
            throw ApiException::validation('Alasan koreksi wajib diisi.', ['reason' => ['Tulis alasan.']]);
        }

        return DB::transaction(function () use ($meeting, $tutor, $data) {
            // Satu sesi hanya boleh memiliki satu pengajuan aktif (AC-TN-15.1).
            $active = AttendanceCorrection::query()->where('meeting_id', $meeting->id)->where('tutor_id', $tutor->id)
                ->whereIn('status', array_map(fn ($s) => $s->value, CorrectionStatus::open()))->lockForUpdate()->exists();
            if ($active) {
                throw ApiException::conflict('Sesi '.$meeting->date->format('d/m/Y').' sudah memiliki pengajuan koreksi yang masih aktif.', [], 'CORRECTION_ALREADY_ACTIVE');
            }
            $attendance = Attendance::query()->where('meeting_id', $meeting->id)->where('tutor_id', $tutor->id)->first();
            $c = AttendanceCorrection::query()->create(['meeting_id' => $meeting->id, 'tutor_id' => $tutor->id, 'attendance_id' => $attendance?->id, 'kind' => $data['kind'],
                'reason' => $data['reason'], 'evidence_path' => $data['evidence_path'] ?? null, 'school_sheet_attached' => $data['school_sheet_attached'] ?? false,
                'status' => CorrectionStatus::Pending, 'submitted_at' => now(), 'group_key' => $data['group_key'] ?? null,
                'evidence_name' => $data['evidence_name'] ?? null, 'evidence_uploads' => ($data['evidence_path'] ?? null) ? 1 : 0, 'evidence_first_at' => ($data['evidence_path'] ?? null) ? now() : null]);
            $meeting->loadMissing('school:id,name');
            Notifier::send(Recipients::admins(), new EdukomNotification('attendance_correction.submitted', 'Pengajuan koreksi presensi',
                "{$tutor->name} · {$meeting->school->name} · {$meeting->date->format('d/m/Y')} ({$c->kind->label()}).", 'attendance_correction', $c->id, '/admin/koreksi-presensi'));

            return $c;
        });
    }

    /** Tentor melengkapi informasi yang diminta Admin; pengajuan kembali menunggu keputusan. */
    public static function provideInfo(AttendanceCorrection $c, string $info): AttendanceCorrection
    {
        if ($c->status !== CorrectionStatus::InfoRequested) {
            throw ApiException::conflict('Pengajuan tidak sedang meminta informasi tambahan.', [], 'CORRECTION_STATE_CONFLICT');
        }
        $c->forceFill(['extra_info' => $info, 'status' => CorrectionStatus::Pending])->save();
        Notifier::send(Recipients::admins(), new EdukomNotification('attendance_correction.info_provided', 'Informasi tambahan koreksi presensi', "{$c->tutor->name} melengkapi pengajuan.", 'attendance_correction', $c->id, '/admin/koreksi-presensi'));

        return $c;
    }

    /**
     * @return Builder<AttendanceCorrection>
     */
    public static function queue(?string $status = 'open', ?int $tutorId = null): Builder
    {
        return AttendanceCorrection::query()->with(['meeting.school:id,name', 'meeting.group:id,name', 'meeting.program:id,name', 'tutor:id,name', 'attendance'])
            ->when($status === 'open' || $status === null, fn ($q) => $q->whereIn('status', array_map(fn ($s) => $s->value, CorrectionStatus::open())))
            ->when($status !== 'open' && $status !== 'all' && $status !== null, fn ($q) => $q->where('status', $status))
            ->when($tutorId, fn ($q) => $q->where('tutor_id', $tutorId))
            ->orderBy('submitted_at')->orderBy('id');
    }

    /**
     * Keputusan Admin (AC-AD-21.2 sampai 21.4). `accepted` → sesi Sah, Dikoreksi; `rejected` → sesi Tidak Sah;
     * `info_requested` → menunggu tentor. Catatan wajib pada semua keputusan.
     */
    public static function decide(AttendanceCorrection $c, string $decision, string $note, ?string $correctedCheckOut = null): AttendanceCorrection
    {
        $note = trim($note);
        $errors = [];
        if (! in_array($decision, ['accepted', 'rejected', 'info_requested'], true)) {
            $errors['decision'] = ['Pilih Diterima, Ditolak, atau minta informasi tambahan.'];
        }
        if ($note === '') {
            $errors['note'] = ['Catatan wajib diisi.'];
        }
        if ($errors !== []) {
            throw ApiException::validation('Keputusan tidak lengkap.', $errors);
        }

        return DB::transaction(function () use ($c, $decision, $note, $correctedCheckOut) {
            $c = AttendanceCorrection::query()->with(['meeting.school:id,name', 'tutor.user', 'attendance'])->lockForUpdate()->findOrFail($c->id);
            if (! in_array($c->status, CorrectionStatus::open(), true)) {
                throw ApiException::conflict('Pengajuan sudah diputuskan oleh pengguna lain.', [], 'CORRECTION_STATE_CONFLICT');
            }

            PeriodRecap::assertEditable($c->meeting->date);
            $checkOut = null;
            if ($decision === 'accepted' && $c->kind === CorrectionKind::ForgotCheckOut) {
                $checkOut = self::parseCheckOut($c, $correctedCheckOut);
            }

            $c->forceFill(['status' => CorrectionStatus::from($decision === 'info_requested' ? 'info_requested' : $decision), 'decision_note' => $note, 'corrected_check_out_at' => $checkOut,
                'decided_by' => auth()->id(), 'decided_at' => now()])->save();

            if ($decision !== 'info_requested') {
                $a = $c->attendance ?? Attendance::query()->firstOrCreate(['meeting_id' => $c->meeting_id, 'tutor_id' => $c->tutor_id], ['status' => AttendanceStatus::Pending]);
                if ($c->attendance_id === null) {
                    $c->forceFill(['attendance_id' => $a->id])->save();
                }
                if ($decision === 'accepted') {
                    $a->forceFill(['status' => AttendanceStatus::Valid, 'corrected' => true, 'corrected_check_out_at' => $checkOut ?? $a->corrected_check_out_at])->save();
                } else {
                    $a->forceFill(['status' => AttendanceStatus::Invalid])->save();
                }
            }

            Audit::record('attendance_correction.'.$decision, $c, null, ['Pengajuan' => $c->kind->label(), 'Tentor' => $c->tutor->name], $note);
            if ($c->tutor->user) {
                $title = match ($decision) {
                    'accepted' => 'Koreksi presensi diterima', 'rejected' => 'Koreksi presensi ditolak', default => 'Koreksi presensi memerlukan informasi tambahan'
                };
                Notifier::send($c->tutor->user, new EdukomNotification('attendance_correction.'.$decision, $title, "{$c->meeting->school->name} · {$c->meeting->date->format('d/m/Y')}: {$note}", 'attendance_correction', $c->id));
            }

            return $c;
        });
    }

    private static function parseCheckOut(AttendanceCorrection $c, ?string $value): CarbonImmutable
    {
        if (blank($value)) {
            throw ApiException::validation('Jam pulang koreksi wajib diisi.', ['corrected_check_out' => ['Isi jam pulang koreksi.']]);
        }
        $time = CarbonImmutable::parse($c->meeting->date->toDateString().' '.str_replace('.', ':', $value), config('app.timezone'));
        $in = $c->attendance?->check_in_at;
        if ($in !== null && $time->lte($in)) {
            throw ApiException::validation('Jam pulang koreksi harus setelah jam masuk.', ['corrected_check_out' => ['Jam pulang harus setelah jam masuk '.$in->format('H:i').'.']]);
        }

        return $time;
    }

    /**
     * Pengajuan beberapa sesi pada hari yang sama dalam satu kiriman (AC-TN-15.1). Seluruhnya berhasil atau seluruhnya batal.
     *
     * @param  list<Meeting>  $meetings
     * @param  array{kind: CorrectionKind, reason: string, school_sheet_attached?: bool}  $data
     * @return list<AttendanceCorrection>
     */
    public static function submitMany(array $meetings, Tutor $tutor, array $data, ?UploadedFile $evidence = null): array
    {
        if ($meetings === []) {
            throw ApiException::validation('Pilih sedikitnya satu sesi.', ['meeting_ids' => ['Pilih sesi yang dikoreksi.']]);
        }
        if (collect($meetings)->map(fn (Meeting $m) => $m->date->toDateString())->unique()->count() > 1) {
            throw ApiException::validation('Satu pengajuan hanya untuk sesi pada hari yang sama.', ['meeting_ids' => ['Pilih sesi pada hari yang sama.']]);
        }
        if ($evidence !== null && ($msg = FileRules::reject($evidence)) !== null) {
            throw ApiException::validation($msg, ['evidence' => [$msg]]);
        }

        return DB::transaction(function () use ($meetings, $tutor, $data, $evidence) {
            $path = $evidence !== null ? Storage::putFile('attendance-evidence', $evidence) : null;
            $key = (string) Str::uuid();
            $out = [];
            foreach ($meetings as $m) {
                $out[] = self::submit($m, $tutor, $data + ['group_key' => $key, 'evidence_path' => $path, 'evidence_name' => $evidence !== null ? mb_substr($evidence->getClientOriginalName(), 0, 200) : null]);
            }

            return $out;
        });
    }

    /** Tentor menarik pengajuan yang belum diputuskan (AC-TN-15.3). */
    public static function withdraw(AttendanceCorrection $c): AttendanceCorrection
    {
        return DB::transaction(function () use ($c) {
            $c = AttendanceCorrection::query()->with('meeting.school:id,name', 'tutor')->lockForUpdate()->findOrFail($c->id);
            if (! in_array($c->status, CorrectionStatus::open(), true)) {
                throw ApiException::conflict('Pengajuan sudah diputuskan atau ditarik dan tidak dapat ditarik lagi.', [], 'CORRECTION_STATE_CONFLICT');
            }
            $c->forceFill(['status' => CorrectionStatus::Withdrawn, 'withdrawn_at' => now()])->save();
            Audit::record('attendance_correction.withdrawn', $c, null, ['Pengajuan' => $c->kind->label(), 'Tentor' => $c->tutor->name]);
            Notifier::send(Recipients::admins(), new EdukomNotification('attendance_correction.withdrawn', 'Pengajuan koreksi ditarik', "{$c->tutor->name} menarik pengajuan {$c->meeting->school->name} · {$c->meeting->date->format('d/m/Y')}.", 'attendance_correction', $c->id, '/admin/koreksi-presensi'));

            return $c;
        });
    }

    /**
     * Unggah ulang bukti saat melengkapi informasi, dibatasi `correction_reupload_limit` (kali dalam hari sejak unggahan pertama).
     */
    public static function reuploadEvidence(AttendanceCorrection $c, UploadedFile $file): AttendanceCorrection
    {
        if (($msg = FileRules::reject($file)) !== null) {
            throw ApiException::validation($msg, ['evidence' => [$msg]]);
        }
        $rule = app(PolicyParameters::class)->getOrNull('correction_reupload_limit');
        $max = (int) ($rule['max_times'] ?? 3);
        $days = (int) ($rule['within_days'] ?? 3);
        $first = $c->evidence_first_at ?? $c->submitted_at;
        if ($c->evidence_uploads > 0 && ($c->evidence_uploads - 1 >= $max || $first->addDays($days)->isPast())) {
            throw ApiException::conflict("Batas unggah ulang bukti terlewati ({$max} kali dalam {$days} hari).", [], 'CORRECTION_REUPLOAD_LIMIT');
        }
        $c->forceFill(['evidence_path' => Storage::putFile('attendance-evidence', $file), 'evidence_name' => mb_substr($file->getClientOriginalName(), 0, 200),
            'evidence_uploads' => $c->evidence_uploads + 1, 'evidence_first_at' => $c->evidence_first_at ?? now()])->save();

        return $c;
    }
}
