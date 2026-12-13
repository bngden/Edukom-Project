<?php

namespace App\Domain\Audit;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Daftar riwayat perubahan terfilter, terbaru dulu (dipakai API dan halaman Riwayat Perubahan).
 */
class AuditLogQuery
{
    /**
     * @param  array{subject_type?: string|null, subject_id?: string|null, actor_id?: int|null, action?: string|null, date_from?: string|null, date_to?: string|null}  $filters
     */
    public static function paginate(array $filters, int $perPage = 25, ?User $viewer = null): LengthAwarePaginator
    {
        return AuditLog::query()
            ->with('actor:id,name')
            ->when($viewer !== null && $viewer->role !== Role::Owner, fn ($q) => self::operationalOnly($q))
            ->where(array_filter(Arr::only($filters, ['subject_type', 'subject_id', 'actor_id', 'action'])))
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->where('occurred_at', '>=', Carbon::parse($v)))
            ->when($filters['date_to'] ?? null, fn ($q, $v) => $q->where('occurred_at', '<', Carbon::parse($v)->addDay()))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /** Awalan aksi yang hanya boleh dilihat Owner: kebijakan, akun, keamanan, dan pembersihan data (AC-AD-39.3, OW-14). */
    public const OWNER_ONLY_PREFIXES = ['policy_parameter.', 'honor_component.', 'transport_tier_set.', 'leave_rejection_reason.', 'retention.', 'audit.', 'auth.', 'access.', 'user.'];

    /** Riwayat yang dapat dilihat Admin: data operasional saja. */
    public static function operationalOnly(Builder $query): Builder
    {
        foreach (self::OWNER_ONLY_PREFIXES as $prefix) {
            $query->where('action', 'not like', $prefix.'%');
        }

        return $query->whereNotIn('subject_type', ['policy_parameter', 'honor_component', 'transport_tier_set', 'leave_rejection_reason', 'retention_run', 'user', 'route']);
    }
}
