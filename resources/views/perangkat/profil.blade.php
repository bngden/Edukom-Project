@php
    $d = $device;
    $field = in_array($user->role, [\App\Enums\Role::Kurir, \App\Enums\Role::Teknisi], true);
    $layout = $field ? 'layouts.lapangan' : 'layouts.perangkat';
    $p = $user->role->value;
    $statusTone = $d->status->tone();
    $reportUrl = match ($user->role) {
        \App\Enums\Role::Kurir => Route::has('kurir.laporan.baru') ? route('kurir.laporan.baru', ['kode' => $d->asset_code]) : null,
        \App\Enums\Role::Tentor => Route::has('tentor.kendala') ? route('tentor.kendala', ['kode' => $d->asset_code]) : null,
        default => null,
    };
@endphp
<x-dynamic-component :component="$layout" title="Profil Perangkat" active="pindai">
    <section class="flex flex-col gap-4">
        <article class="pixel-grid relative overflow-hidden rounded-card bg-royal p-4 text-white md:p-6">
            <p class="text-[11px] leading-[14px] font-medium tracking-widest uppercase opacity-80">{{ $d->type?->name ?? 'Perangkat' }}</p>
            <h2 class="mt-1 text-[22px] leading-7 font-extrabold tracking-tight tabular-nums">{{ $d->asset_code }}</h2>
            <p class="mt-1 text-[14px] leading-5 opacity-90">{{ $d->brand }} {{ $d->model_name }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="inline-flex h-6 items-center rounded-full bg-white px-2.5 text-caption font-semibold text-royal">{{ $d->status->label() }}</span>
                <span class="inline-flex h-6 items-center rounded-full bg-white/15 px-2.5 text-caption font-medium">{{ $location }}</span>
            </div>
        </article>

        @if ($reportUrl)
            <a href="{{ $reportUrl }}" class="btn btn-primary min-h-12 justify-center"><x-icon name="build" class="size-5" />Laporkan kerusakan perangkat ini</a>
        @endif

        <section aria-labelledby="ringkas">
            <h2 id="ringkas" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Data perangkat</h2>
            <dl class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
                @foreach ([
                    'Kode aset' => $d->asset_code,
                    'Jenis' => $d->type?->name,
                    'Merek dan model' => trim($d->brand.' '.$d->model_name),
                    'Nomor seri' => $level === 'brief' ? null : $d->serial_number,
                    'Kondisi' => $level === 'brief' ? null : $d->condition->label(),
                    'Status' => $d->status->label(),
                    'Lokasi' => $location,
                ] as $label => $value)
                    @continue($value === null)
                    <div class="flex flex-col px-4 py-2.5"><dt class="text-caption text-muted">{{ $label }}</dt><dd class="font-semibold">{{ $value ?: '—' }}</dd></div>
                @endforeach
            </dl>
        </section>

        <section aria-labelledby="terbuka">
            <h2 id="terbuka" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Kendala yang masih terbuka</h2>
            @forelse ($open_issues as $i)
                <article class="mt-3 rounded-card border border-line bg-white p-4">
                    <div class="flex flex-wrap items-center gap-2"><x-chip tone="warning">{{ $i['status'] }}</x-chip><span class="text-caption text-muted tabular-nums">{{ $i['number'] }} · {{ $i['at']?->translatedFormat('d M Y H:i') }}</span></div>
                    <p class="mt-2 font-semibold">{{ $i['category'] }}</p>
                    <p class="text-muted">{{ $i['description'] }}</p>
                    @if ($i['ticket'])<p class="mt-1 text-caption text-muted">Tiket {{ $i['ticket']['number'] }} · {{ $i['ticket']['status'] }}</p>@endif
                </article>
            @empty
                <p class="mt-3 rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Tidak ada kendala terbuka.</p>
            @endforelse
        </section>

        @if ($level !== 'brief')
            <section aria-labelledby="riwayat">
                <h2 id="riwayat" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Riwayat transaksi</h2>
                <ol class="mt-3 flex flex-col gap-0 rounded-card border border-line bg-white" data-history>
                    @foreach ($history as $h)
                        <li class="flex gap-3 border-b border-line px-4 py-3 last:border-b-0">
                            <span class="mt-1.5 size-2.5 shrink-0 rounded-full {{ ['success' => 'bg-success', 'danger' => 'bg-danger', 'warning' => 'bg-warning', 'info' => 'bg-royal', 'neutral' => 'bg-muted'][$h['tone']] }}" aria-hidden="true"></span>
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $h['title'] }}</p>
                                <p class="text-caption text-muted tabular-nums">{{ $h['at']?->translatedFormat('d M Y H:i') ?? '—' }}</p>
                                <p class="mt-0.5 text-muted">{{ $h['detail'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </section>
</x-dynamic-component>
