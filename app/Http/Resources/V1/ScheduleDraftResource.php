<?php

namespace App\Http\Resources\V1;

use App\Domain\Calendar\ClockTime;
use App\Domain\Scheduling\ScheduleChecks;
use App\Models\Meeting;
use App\Models\ScheduleDraft;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ScheduleDraft
 */
class ScheduleDraftResource extends JsonResource
{
    public bool $includeChecks = false;

    /**
     * Sertakan hasil pemeriksaan publikasi per Pertemuan dan ringkasannya (AC-ADM-08.9).
     */
    public function withChecks(): static
    {
        $this->includeChecks = true;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $results = $this->includeChecks ? ScheduleChecks::forDraft($this->resource) : [];

        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'academic_year' => $this->academic_year,
            'semester' => $this->semester->value,
            'semester_label' => $this->semester->label(),
            'program_assignment_id' => $this->program_assignment_id,
            'learning_group_id' => $this->learning_group_id,
            'tutor_id' => $this->tutor_id,
            'second_tutor_id' => $this->second_tutor_id,
            'starts_at' => ClockTime::format($this->starts_at),
            'weekday' => $this->weekday?->value,
            'weekday_label' => $this->weekday?->label(),
            'first_date' => $this->first_date->toDateString(),
            'last_date' => $this->last_date->toDateString(),
            'skipped_dates' => $this->skipped_dates ?? [],
            'status' => $this->status,
            'meetings' => $this->whenLoaded('meetings', fn () => $this->meetings->map(
                fn (Meeting $m) => (new MeetingResource($m->loadMissing('tutors.tutor')))->withChecks($results[$m->id] ?? [])->resolve($request)
            )->all()),
            'summary' => $this->when($this->includeChecks, fn () => ScheduleChecks::summary($results)),
        ];
    }
}
