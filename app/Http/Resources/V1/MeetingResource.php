<?php

namespace App\Http\Resources\V1;

use App\Domain\Calendar\ClockTime;
use App\Domain\Scheduling\ScheduleChecks;
use App\Enums\ScheduleCheckResult;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Meeting
 */
class MeetingResource extends JsonResource
{
    /** @var array<string, array{result: ScheduleCheckResult, messages: list<string>}>|null */
    public ?array $checks = null;

    /**
     * @param  array<string, array{result: ScheduleCheckResult, messages: list<string>}>  $checks
     */
    public function withChecks(array $checks): static
    {
        $this->checks = $checks;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'schedule_id' => $this->schedule_id,
            'schedule_row_id' => $this->schedule_row_id,
            'school_id' => $this->school_id,
            'learning_group_id' => $this->learning_group_id,
            'program_id' => $this->program_id,
            'date' => $this->date->toDateString(),
            'starts_at' => ClockTime::format($this->starts_at),
            'ends_at' => ClockTime::format($this->ends_at),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'cancel_category' => $this->cancel_category?->value,
            'cancel_category_label' => $this->cancel_category?->label(),
            'cancel_reason' => $this->cancel_reason,
            'coordination_result' => $this->coordination_result,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'replaces_meeting_id' => $this->replaces_meeting_id,
            'reschedules' => $this->whenLoaded('reschedules', fn () => $this->reschedules->map(fn ($r) => [
                'old_date' => $r->old_date->toDateString(),
                'old_starts_at' => ClockTime::format($r->old_starts_at),
                'new_date' => $r->new_date->toDateString(),
                'new_starts_at' => ClockTime::format($r->new_starts_at),
                'reason' => $r->reason,
                'rescheduled_at' => $r->rescheduled_at->toIso8601String(),
            ])->all()),
            'tutors' => $this->whenLoaded('tutors', fn () => $this->tutors->map(fn (MeetingTutor $t) => [
                'tutor_id' => $t->tutor_id,
                'name' => $t->tutor?->name,
                'position' => $t->position,
                'coordination_note' => $t->coordination_note,
                'availability_unconfirmed' => $t->availability_unconfirmed,
            ])->all()),
            'checks' => $this->when($this->checks !== null, fn () => collect($this->checks)->map(fn (array $c, string $key) => [
                'key' => $key,
                'title' => ScheduleChecks::TITLES[$key] ?? $key,
                'result' => $c['result']->value,
                'result_label' => $c['result']->label(),
                'messages' => $c['messages'],
            ])->values()->all()),
        ];
    }
}
