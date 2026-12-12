<?php

namespace App\Http\Resources\V1;

use App\Models\NonDeviceIssue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin NonDeviceIssue
 */
class NonDeviceIssueResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school' => ['id' => $this->school_id, 'name' => $this->school?->name],
            'category' => $this->category->value,
            'category_label' => $this->category->label(),
            'description' => $this->description,
            'party' => $this->party,
            'action' => $this->action,
            'final_action' => $this->final_action,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'meetings' => $this->whenLoaded('meetings', fn () => $this->meetings->map(fn ($m) => [
                'id' => $m->id,
                'date' => $m->date->toDateString(),
                'time' => $m->timeLabel(),
                'status' => $m->status->value,
                'group' => $m->group?->name,
                // Penyesuaian jadwal akibat kendala dilakukan lewat AD-09 (AC-AD-10.5).
                'schedule_url' => $m->schedule === null ? null : route('admin.jadwal', ['sekolah' => $m->school_id, 'tahun' => $m->schedule->academic_year, 'semester' => $m->schedule->semester->value]),
            ])->values()),
            'updates' => $this->whenLoaded('updates', fn () => $this->updates->map(fn ($u) => [
                'status' => $u->status->value, 'status_label' => $u->status->label(), 'note' => $u->note,
                'by' => $u->author?->name, 'at' => $u->created_at->toIso8601String(),
            ])->values()),
        ];
    }
}
