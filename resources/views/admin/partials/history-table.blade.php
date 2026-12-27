{{-- Riwayat perubahan (desain v2): tabel Waktu, Kejadian, Oleh. Isi sama dengan admin.partials.history. --}}
@php
    $historyLogs = \App\Models\AuditLog::query()->with('actor:id,name')->where('subject_type', $type)->where('subject_id', $id)->orderByDesc('occurred_at')->orderByDesc('id')->limit(10)->get();
@endphp
<div class="flex flex-col gap-3">
    <x-admin.table title="Riwayat" :heads="['Waktu', 'Kejadian', 'Oleh']">
        @forelse ($historyLogs as $log)
            <tr class="align-top">
                <x-admin.td label="Waktu" class="whitespace-nowrap tabular-nums">{{ \App\Support\Format::dateTime($log->occurred_at) }}</x-admin.td>
                <x-admin.td label="Kejadian" class="max-md:flex-col max-md:items-start max-md:text-left">
                    <div>{{ \App\Domain\Audit\AuditLabels::action($log->action) }}</div>
                    @if ($log->before || $log->after)
                        <dl class="text-[13px] text-muted">
                            @foreach (array_keys(($log->before ?? []) + ($log->after ?? [])) as $key)
                                <div><dt class="inline">{{ \App\Domain\Audit\AuditLabels::field($key) }}:</dt>
                                    <dd class="inline">@if (array_key_exists($key, $log->before ?? []))<span class="line-through">{{ \App\Domain\Audit\AuditLabels::value($log->before[$key]) }}</span> @endif @if (array_key_exists($key, $log->after ?? []))<span class="font-medium text-ink">{{ \App\Domain\Audit\AuditLabels::value($log->after[$key]) }}</span>@endif</dd></div>
                            @endforeach
                        </dl>
                    @endif
                    @if ($log->reason)<div class="text-[13px] text-muted">Alasan: {{ $log->reason }}</div>@endif
                </x-admin.td>
                <x-admin.td label="Oleh">{{ $log->actor?->name ?? 'Sistem' }}</x-admin.td>
            </tr>
        @empty
            <tr><x-admin.td colspan="3">Belum ada perubahan tercatat.</x-admin.td></tr>
        @endforelse
    </x-admin.table>
    <a class="self-start text-[13px] font-medium text-royal hover:underline" href="{{ route('admin.pengaturan.riwayat', ['subject_type' => $type, 'subject_id' => $id]) }}">Lihat seluruh riwayat</a>
</div>
