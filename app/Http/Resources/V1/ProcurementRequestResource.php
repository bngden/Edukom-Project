<?php

namespace App\Http\Resources\V1;

use App\Domain\Procurement\ProcurementDecisions;
use App\Enums\ProcurementStatus;
use App\Models\ProcurementRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProcurementRequest
 */
class ProcurementRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'note' => $this->note,
            'copied_from_id' => $this->copied_from_id,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'decided_at' => $this->decided_at?->toIso8601String(),
            'decision_note' => $this->decision_note,
            'receipt' => $this->when($this->status === ProcurementStatus::Approved, function () {
                $receipt = ProcurementDecisions::receipt($this->resource);

                return ['status' => $receipt['status']->value, 'label' => $receipt['status']->label(), 'approved' => $receipt['approved'], 'received' => $receipt['received']];
            }),
            'items' => $this->items->map(fn ($i) => [
                'device_type' => ['id' => $i->device_type_id, 'name' => $i->type?->name], 'quantity' => $i->quantity, 'reason' => $i->reason, 'approved_quantity' => $i->approved_quantity,
                'id' => $i->id, 'specification' => $i->specification, 'estimated_budget' => $i->estimated_budget,
            ])->values(),
            'attachments' => $this->whenLoaded('attachments', fn () => $this->attachments->map(fn ($a) => ['id' => $a->id, 'name' => $a->original_name])->values()),
            'warnings' => $this->additional['warnings'] ?? [],
        ];
    }
}
