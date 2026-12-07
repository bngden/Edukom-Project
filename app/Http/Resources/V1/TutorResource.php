<?php

namespace App\Http\Resources\V1;

use App\Domain\Tutor\TutorAccounts;
use App\Enums\Role;
use App\Models\Tutor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Koordinat domisili hanya untuk Admin; rekening untuk Admin dan Owner (AC-ADM-05.3, 05.9).
 *
 * @mixin Tutor
 */
class TutorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $role = $request->user()?->role;
        $status = $this->statusOn($request->date('on') ?? today());

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'status' => $status->value,
            'status_label' => $status->label(),
            'can_be_assigned' => $status->canBeAssigned(),
            // Alamat dan koordinat domisili tidak dibuka ke peran lain.
            'address' => $this->when($role === Role::Admin, fn () => $this->address),
            'latitude' => $this->when($role === Role::Admin, fn () => $this->latitude),
            'longitude' => $this->when($role === Role::Admin, fn () => $this->longitude),
            'bank' => $this->when(
                in_array($role, [Role::Admin, Role::Owner], true),
                fn () => [
                    'name' => $this->bank_name,
                    'account_number' => $this->bank_account_number,
                    'account_holder' => $this->bank_account_holder,
                ],
            ),
            'account' => $this->when(
                in_array($role, [Role::Admin, Role::Owner], true),
                fn () => [
                    ...TutorAccounts::status($this->resource),
                    'invited_at' => $this->invited_at?->toIso8601String(),
                    'activated_at' => $this->activated_at?->toIso8601String(),
                ],
            ),
            'status_changes' => TutorStatusChangeResource::collection($this->whenLoaded('statusChanges')),
        ];
    }
}
