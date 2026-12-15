<?php

namespace App\Domain\Inventory;

use App\Domain\Tutor\CurrentTutor;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\DeviceReferenceItem;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Pelaporan kendala perangkat oleh Tentor (TN-18). Memakai `DeviceIssues::report` yang sama dengan Admin dan Kurir.
 * Tentor hanya dapat melihat dan melaporkan perangkat yang berada di sekolah tempat ia memiliki Penugasan Sah;
 * perangkat lain dijawab 404 agar keberadaannya tidak terungkap.
 */
class TutorDevices
{
    /**
     * @return array<string, mixed>
     */
    public static function lookup(Tutor $tutor, string $code): array
    {
        $device = Device::query()->with(['type:id,name', 'school:id,name'])
            ->whereRaw('lower(asset_code) = ?', [mb_strtolower(trim($code))])
            ->whereIn('school_id', self::schoolIds($tutor))
            ->firstOrFail();

        return [
            'id' => $device->id, 'asset_code' => $device->asset_code, 'type' => $device->type?->name,
            'brand' => $device->brand, 'model' => $device->model_name, 'school' => $device->school?->name,
            'status' => $device->status->value, 'status_label' => $device->status->label(),
            'reportable' => in_array($device->status, [DeviceStatus::Available, DeviceStatus::Distributed], true),
            'categories' => DeviceReferenceItem::query()->where('kind', DeviceReferenceKind::IssueCategory->value)->where('is_active', true)
                ->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'is_damage'])->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'is_damage' => $c->is_damage])->all(),
        ];
    }

    /**
     * @param  array{device_id: int, category_id: int, description: string}  $data
     * @return array<string, mixed>
     */
    public static function report(Tutor $tutor, User $user, array $data, UploadedFile $photo): array
    {
        $device = Device::query()->whereIn('school_id', self::schoolIds($tutor))->findOrFail($data['device_id']);

        return self::resource(DeviceIssues::report(['device_id' => $device->id] + $data, $photo, $user));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function mine(User $user): array
    {
        return DeviceIssueReport::query()->with(['device:id,asset_code', 'school:id,name', 'category:id,name,is_damage'])
            ->where('reporter_id', $user->id)->orderByDesc('reported_at')->orderByDesc('id')->get()->map(fn ($r) => self::resource($r))->all();
    }

    /**
     * @return array<string, mixed>
     */
    private static function resource(DeviceIssueReport $r): array
    {
        $r->loadMissing(['device:id,asset_code', 'school:id,name', 'category:id,name,is_damage']);

        return [
            'id' => $r->id, 'number' => $r->number, 'asset_code' => $r->device->asset_code, 'school' => $r->school?->name,
            'category' => $r->category->name, 'is_damage' => (bool) $r->category->is_damage, 'description' => $r->description,
            'status' => $r->status->value, 'status_label' => $r->status->label(), 'decision_note' => $r->decision_note,
            'reported_at' => $r->reported_at->toIso8601String(), 'verified_at' => $r->verified_at?->toIso8601String(),
        ];
    }

    /**
     * @return list<int>
     */
    /** Sekolah tempat pengguna Tentor memiliki Penugasan Sah (kosong bila tanpa profil tentor). */
    public static function schoolIdsFor(User $user): array
    {
        $tutor = Tutor::query()->where('user_id', $user->id)->first();

        return $tutor ? self::schoolIds($tutor) : [];
    }

    private static function schoolIds(Tutor $tutor): array
    {
        return CurrentTutor::meetings($tutor)->whereNotNull('school_id')->distinct()->pluck('school_id')->map(fn ($i) => (int) $i)->all();
    }
}
