<?php

namespace App\Domain\Readiness;

use App\Domain\Audit\Audit;
use App\Enums\MeetingStatus;
use App\Enums\ReadinessStatus;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\MeetingReadinessCorrection;
use Illuminate\Support\Facades\DB;

/**
 * Koreksi status kesiapan oleh Admin (AC-AD-10.3): riwayat yang bertambah, tanpa menimpa status otomatis.
 */
class ReadinessCorrections
{
    public static function record(Meeting $meeting, ReadinessStatus $status, string $reason): MeetingReadinessCorrection
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ApiException::validation('Alasan koreksi wajib diisi.', ['reason' => ['Tulis alasan koreksi status kesiapan.']]);
        }

        if (! in_array($status, ReadinessStatus::correctable(), true)) {
            throw ApiException::validation('Status koreksi tidak dikenal.', ['status' => ['Pilih Belum Siap, Sebagian Siap, atau Siap.']]);
        }

        return DB::transaction(function () use ($meeting, $status, $reason) {
            $meeting = Meeting::query()->with('schedule:id,academic_year,semester')->lockForUpdate()->findOrFail($meeting->id);

            if ($meeting->status !== MeetingStatus::Published) {
                throw ApiException::conflict('Status kesiapan hanya dapat dikoreksi pada Pertemuan Terbit.', [], 'MEETING_NOT_PUBLISHED');
            }

            $row = Readiness::forMeetings(collect([$meeting]))[$meeting->id];

            if ($row['automatic'] === ReadinessStatus::SchoolDevice) {
                throw ApiException::conflict('Sekolah ini memakai komputer sendiri, jadi tidak ada kesiapan perangkat untuk dikoreksi.', [], 'SCHOOL_DEVICES');
            }

            $correction = MeetingReadinessCorrection::query()->create([
                'meeting_id' => $meeting->id,
                'status' => $status,
                'automatic_status' => $row['automatic'],
                'reason' => $reason,
                'created_by' => auth()->id(),
                'created_at' => now(),
            ]);

            Audit::record(
                'meeting.readiness_corrected', $meeting,
                ['readiness' => $row['effective']->label()], ['readiness' => $status->label()], $reason,
            );
            ReadinessMonitor::sync($meeting);

            return $correction->load('author:id,name');
        });
    }
}
