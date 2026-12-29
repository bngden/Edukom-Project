<?php

namespace App\Domain\Readiness;

use App\Models\MeetingReadinessCorrection;

/**
 * Bentuk JSON satu baris kesiapan, dipakai API.
 */
class ReadinessPresenter
{
    /**
     * @param  array<string, mixed>  $row  hasil Readiness::forMeetings()
     * @return array<string, mixed>
     */
    public static function row(array $row): array
    {
        $m = $row['meeting'];
        /** @var MeetingReadinessCorrection|null $c */
        $c = $row['correction'];

        return [
            'meeting_id' => $m->id,
            'date' => $m->date->toDateString(),
            'time' => $m->timeLabel(),
            'school' => ['id' => $m->school_id, 'name' => $m->school?->name],
            'group' => $m->group?->label(),
            'program' => $m->program?->name,
            'laptop_need' => $row['need'],
            'allocated' => $row['allocated'],
            'distributed' => $row['distributed'],
            'automatic' => ['status' => $row['automatic']->value, 'label' => $row['automatic']->label()],
            'correction' => $c === null ? null : [
                'status' => $c->status->value, 'label' => $c->status->label(), 'reason' => $c->reason,
                'by' => $c->author?->name, 'at' => $c->created_at->toIso8601String(),
            ],
            'effective' => ['status' => $row['effective']->value, 'label' => $row['effective']->label()],
        ];
    }
}
