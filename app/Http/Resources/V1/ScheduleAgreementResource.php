<?php

namespace App\Http\Resources\V1;

use App\Domain\Calendar\ClockTime;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleAgreementSlot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ScheduleAgreement
 */
class ScheduleAgreementResource extends JsonResource
{
    /** @var list<string>|null peringatan jam sekolah dari ScheduleAgreements (hanya saat dibuat/direvisi) */
    public ?array $warnings = null;

    /**
     * @param  list<string>  $warnings
     */
    public function withWarnings(array $warnings): static
    {
        $this->warnings = $warnings;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'academic_year' => $this->academic_year,
            'semester' => $this->semester->value,
            'semester_label' => $this->semester->label(),
            'agreed_on' => $this->agreed_on->toDateString(),
            'school_representative' => $this->school_representative,
            'edukom_representative' => $this->edukom_representative,
            'note' => $this->note,
            'supersedes_id' => $this->supersedes_id,
            // Berlaku = versi terbaru; Diganti = sudah ada kesepakatan baru yang merujuknya (AC-AD-06.2).
            // when(), bukan whenLoaded(): whenLoaded mengembalikan null tanpa memanggil closure bila relasinya null.
            'is_current' => $this->when($this->relationLoaded('supersededBy'), fn () => $this->supersededBy === null),
            'slots' => $this->whenLoaded('slots', fn () => $this->slots->map(fn (ScheduleAgreementSlot $s) => [
                'weekday' => $s->weekday->value,
                'weekday_label' => $s->weekday->label(),
                'starts_at' => ClockTime::format($s->starts_at),
            ])->all()),
            'classes' => SchoolClassResource::collection($this->whenLoaded('classes')),
            'warnings' => $this->when($this->warnings !== null, fn () => $this->warnings),
        ];
    }
}
