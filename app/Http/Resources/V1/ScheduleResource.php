<?php

namespace App\Http\Resources\V1;

use App\Domain\Scheduling\ScheduleBoard;
use App\Models\Meeting;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Schedule
 */
class ScheduleResource extends JsonResource
{
    public bool $withBoard = false;

    /**
     * Sertakan baris, Pertemuan dengan hasil sepuluh pemeriksaan, ringkasan, dan kelompok tanpa Pertemuan.
     */
    public function withBoard(): static
    {
        $this->withBoard = true;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $board = $this->withBoard ? ScheduleBoard::for($this->resource) : null;

        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'schedule_agreement_id' => $this->schedule_agreement_id,
            'academic_year' => $this->academic_year,
            'semester' => $this->semester->value,
            'semester_label' => $this->semester->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'laptop_check_confirmed_at' => $this->laptop_check_confirmed_at?->toIso8601String(),
            'return_note' => $this->return_note,
            'returned_at' => $this->returned_at?->toIso8601String(),
            'published_at' => $this->published_at?->toIso8601String(),
            $this->mergeWhen($board !== null, fn () => [
                'rows' => $board['rows'],
                'unassigned' => $board['unassigned'],
                'summary' => $board['summary'],
                'meetings' => $board['meetings']->map(
                    fn (Meeting $m) => (new MeetingResource($m))->withChecks($board['results'][$m->id] ?? [])->resolve($request)
                )->all(),
            ]),
        ];
    }
}
