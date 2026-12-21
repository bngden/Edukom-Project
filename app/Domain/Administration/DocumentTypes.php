<?php

namespace App\Domain\Administration;

use App\Domain\Audit\Audit;
use App\Enums\ObligationStatus;
use App\Models\DocumentObligation;
use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pengaturan jenis dokumen administrasi tentor (AD-11).
 */
class DocumentTypes
{
    /**
     * @return Collection<int, DocumentType>
     */
    public static function all(): Collection
    {
        return DocumentType::query()->orderBy('id')->get();
    }

    /**
     * Ubah pengaturan. Berlaku untuk kewajiban baru; `apply_to_existing` menerapkan tenggat baru juga pada kewajiban
     * aktif yang sudah ada (AC-AD-11.4).
     *
     * @param  array{name?: string, due_days?: int, criteria?: list<string>, accepted_extensions?: list<string>, is_bonus_requirement?: bool, is_active?: bool, apply_to_existing?: bool}  $data
     */
    public static function update(DocumentType $type, array $data): DocumentType
    {
        return DB::transaction(function () use ($type, $data) {
            $apply = (bool) ($data['apply_to_existing'] ?? false);
            $changes = collect($data)->only(['name', 'due_days', 'criteria', 'accepted_extensions', 'is_bonus_requirement', 'is_active'])->all();
            if (isset($changes['accepted_extensions'])) {
                $changes['accepted_extensions'] = array_values(array_unique(array_map(fn ($e) => strtolower(ltrim($e, '.')), $changes['accepted_extensions'])));
            }

            $before = $type->only(array_keys($changes));
            $type->forceFill($changes)->save();
            $affected = 0;

            if ($apply) {
                $obligations = DocumentObligation::query()->where('document_type_id', $type->id)->where('status', ObligationStatus::Active)->get();
                foreach ($obligations as $o) {
                    $o->forceFill(['due_date' => DocumentObligations::dueDate($type->fresh(), $o->academic_year, $o->semester, $o->assigned_on)])->save();
                }
                $affected = $obligations->count();
            }

            Audit::record('document_type.updated', $type, $before, $changes + ($apply ? ['Diterapkan ke kewajiban' => $affected] : []));

            return $type->fresh();
        });
    }
}
