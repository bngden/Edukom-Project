@php
    $historyLogs = \App\Models\AuditLog::query()->with('actor:id,name')->where('subject_type', $type)->where('subject_id', $id)->orderByDesc('occurred_at')->orderByDesc('id')->limit(10)->get();
@endphp
<section aria-labelledby="riwayat-{{ $type }}" class="mt-8">
    <h3 id="riwayat-{{ $type }}" class="text-[16px] leading-6 font-semibold">Riwayat perubahan</h3>
    @if ($historyLogs->isEmpty())
        <p class="mt-2 text-muted">Belum ada perubahan tercatat.</p>
    @else
        <ul class="mt-2 divide-y divide-line rounded-card border border-line">
            @foreach ($historyLogs as $log)
                <li class="px-5 py-3">
                    <span class="font-medium">{{ \App\Domain\Audit\AuditLabels::action($log->action) }}</span>
                    <span class="text-muted"> · {{ $log->actor?->name ?? 'Sistem' }} · {{ $log->occurred_at->format('d/m/Y H:i') }}</span>
                    @if ($log->before || $log->after)
                        <dl class="mt-1 text-caption">
                            @foreach (array_keys(($log->before ?? []) + ($log->after ?? [])) as $key)
                                <div><dt class="inline text-muted">{{ \App\Domain\Audit\AuditLabels::field($key) }}:</dt>
                                    <dd class="inline">@if (array_key_exists($key, $log->before ?? []))<span class="text-muted line-through">{{ \App\Domain\Audit\AuditLabels::value($log->before[$key]) }}</span> @endif @if (array_key_exists($key, $log->after ?? []))<span class="font-medium">{{ \App\Domain\Audit\AuditLabels::value($log->after[$key]) }}</span>@endif</dd></div>
                            @endforeach
                        </dl>
                    @endif
                    @if ($log->reason)<p class="text-caption text-muted">Alasan: {{ $log->reason }}</p>@endif
                </li>
            @endforeach
        </ul>
    @endif
    <a class="mt-2 inline-block underline" href="{{ route('admin.pengaturan.riwayat', ['subject_type' => $type, 'subject_id' => $id]) }}">Lihat seluruh riwayat</a>
</section>
