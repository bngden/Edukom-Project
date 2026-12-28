@php
    use App\Domain\Audit\AuditLabels;
    use App\Support\Format;

    $filtered = collect($filters)->filter()->isNotEmpty();
@endphp
<x-layouts.admin title="Riwayat Perubahan">
    @include('admin.partials.settings-nav')
    <form method="GET" action="{{ route('admin.pengaturan.riwayat') }}" class="flex flex-wrap items-end gap-3">
        @foreach (['subject_id', 'action', 'actor_id'] as $hidden)
            @if (filled($filters[$hidden] ?? null))
                <input type="hidden" name="{{ $hidden }}" value="{{ $filters[$hidden] }}">
            @endif
        @endforeach

        <x-admin.field label="Jenis data">
            <select name="subject_type" class="admin-control min-w-48">
                <option value="">Semua</option>
                @foreach (AuditLabels::SUBJECT_TYPES as $value => $label)
                    @continue(in_array($value, ['policy_parameter', 'honor_component', 'transport_tier_set', 'leave_rejection_reason', 'retention_run', 'user']))
                    <option value="{{ $value }}" @selected(($filters['subject_type'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </x-admin.field>
        <x-admin.field label="Dari tanggal"><input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="admin-control tabular-nums"></x-admin.field>
        <x-admin.field label="Sampai tanggal"><input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="admin-control tabular-nums"></x-admin.field>
        <x-admin.button type="submit" variant="primary">Terapkan</x-admin.button>
        @if ($filtered)
            <x-admin.button variant="link" :href="route('admin.pengaturan.riwayat')">Hapus penyaring</x-admin.button>
        @endif
    </form>

    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    @if (filled($filters['subject_id'] ?? null) && $logs->isNotEmpty())
        <p class="mt-5 text-muted">Menampilkan riwayat <span class="font-medium text-ink">{{ $logs->first()->subject_label }}</span>.</p>
    @endif

    @if ($logs->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-12 text-center text-muted">{{ $filtered ? 'Tidak ada riwayat yang cocok dengan penyaring ini.' : 'Belum ada perubahan yang tercatat.' }}</p>
    @else
        <x-admin.table :heads="['Waktu', 'Pelaku', 'Aktivitas', 'Data', 'Perubahan']" class="mt-4">
            @foreach ($logs as $log)
                @php($keys = array_keys(($log->before ?? []) + ($log->after ?? [])))
                <tr class="align-top">
                    <x-admin.td label="Waktu" class="tabular-nums">
                        {{ Format::date($log->occurred_at, short: true) }}
                        <span class="block text-[13px] text-muted">{{ $log->occurred_at->format('H.i') }}</span>
                    </x-admin.td>
                    <x-admin.td label="Pelaku">
                        {{ $log->actor_type === 'system' ? 'Sistem' : ($log->actor?->name ?? 'Akun terhapus') }}
                        @if ($log->actor_role)<span class="block text-[13px] text-muted">{{ \App\Enums\Role::tryFrom($log->actor_role)?->label() }}</span>@endif
                    </x-admin.td>
                    <x-admin.td label="Aktivitas">
                        {{ AuditLabels::action($log->action) }}
                        @if ($log->reason)<span class="block text-[13px] text-muted">Alasan: {{ $log->reason }}</span>@endif
                    </x-admin.td>
                    <x-admin.td label="Data">
                        @if ($log->subject_id && isset(AuditLabels::SUBJECT_TYPES[$log->subject_type]))
                            <a href="{{ route('owner.riwayat', ['subject_type' => $log->subject_type, 'subject_id' => $log->subject_id]) }}" class="break-words hover:text-royal">{{ $log->subject_label ?? '—' }}</a>
                        @else
                            <span class="break-words">{{ $log->subject_label ?? '—' }}</span>
                        @endif
                        <span class="block text-[13px] text-muted">{{ AuditLabels::subjectType($log->subject_type) }}</span>
                    </x-admin.td>
                    <x-admin.td label="Perubahan">
                        @if ($keys)
                            <details class="group">
                                <summary class="flex min-h-[44px] cursor-pointer list-none items-center font-medium text-royal hover:underline [&::-webkit-details-marker]:hidden">
                                    <span class="group-open:hidden">Lihat</span><span class="hidden group-open:inline">Tutup</span>
                                </summary>
                                <dl class="flex min-w-48 flex-col gap-2 border-t border-line pt-2 text-[13px]">
                                    @foreach ($keys as $key)
                                        <div>
                                            <dt class="text-muted">{{ AuditLabels::field($key) }}</dt>
                                            <dd class="break-all">
                                                @if (array_key_exists($key, $log->before ?? []))<span class="text-muted line-through">{{ AuditLabels::value($log->before[$key]) }}</span>@endif
                                                @if (array_key_exists($key, $log->after ?? []))<span class="font-medium">{{ AuditLabels::value($log->after[$key]) }}</span>@endif
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </details>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
        <x-admin.pager :paginator="$logs" />
    @endif
</x-layouts.admin>
