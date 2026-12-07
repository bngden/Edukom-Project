<?php

namespace App\Http\Resources\V1;

use App\Domain\Calendar\ClockTime;
use App\Domain\Calendar\ScheduleAgreements;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleAgreementRow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ScheduleAgreement
 */
class ScheduleAgreementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = ScheduleAgreements::statusOf($this->resource);

        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'academic_year' => $this->academic_year,
            'semester' => $this->semester->value,
            'semester_label' => $this->semester->label(),
            'starts_on' => $this->starts_on?->toDateString(),
            'ends_on' => $this->ends_on?->toDateString(),
            'agreed_on' => $this->agreed_on?->toDateString(),
            'school_representative' => $this->school_representative,
            'edukom_representative' => $this->edukom_representative,
            'blanko_name' => $this->blanko_name,
            'note' => $this->note,
            // Lengkap / Belum Lengkap beserta data yang masih kosong (AC-AD-06.8).
            'status' => $status['status'],
            'status_label' => $status['label'],
            'missing' => $status['missing'],
            'supersedes_id' => $this->supersedes_id,
            // Berlaku = versi terbaru; Diganti = sudah ada versi baru yang merujuknya (AC-AD-06.9).
            // when(), bukan whenLoaded(): whenLoaded mengembalikan null tanpa memanggil closure bila relasinya null.
            'is_current' => $this->when($this->relationLoaded('supersededBy'), fn () => $this->supersededBy === null),
            'rows' => $this->whenLoaded('rows', fn () => $this->rows->map(fn (ScheduleAgreementRow $r) => [
                'id' => $r->id,
                'program' => ['id' => $r->program_id, 'code' => $r->program->code, 'name' => $r->program->name],
                'learning_group' => ['id' => $r->learning_group_id, 'name' => $r->group->name],
                'weekday' => $r->weekday->value,
                'weekday_label' => $r->weekday->label(),
                'starts_at' => ClockTime::format($r->starts_at),
            ])->all()),
        ];
    }
}
