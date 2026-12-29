@php
    $pending = $overview['needs_configuration'];
    $scheduled = [
        'Parameter kebijakan' => [$overview['scheduled_changes']['policy_parameters'], 'owner.parameter'],
        'Tarif komponen honor' => [$overview['scheduled_changes']['honor_rates'], 'owner.komponen-honor'],
        'Tingkatan jarak' => [$overview['scheduled_changes']['transport_tiers'], 'owner.komponen-honor'],
        'Masa simpan data' => [$overview['scheduled_changes']['retention'], 'owner.masa-simpan'],
    ];
    $run = $overview['last_retention_run'];
@endphp
<x-layouts.owner title="Beranda">
    <div class="grid gap-x-8 gap-y-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="flex min-w-0 flex-col gap-6">
            <x-admin.card title="Perlu dikonfigurasi" id="perlu-dikonfigurasi">
                <x-slot:actions>
                    @if ($pending->isNotEmpty())
                        <span class="inline-flex h-6 items-center rounded-full bg-jingga-50 px-2.5 text-caption font-medium whitespace-nowrap text-jingga-700">{{ $pending->count() }} parameter belum punya nilai</span>
                    @endif
                </x-slot:actions>

                @if ($pending->isEmpty())
                    <p class="text-muted">Semua parameter kebijakan sudah punya nilai.</p>
                @else
                    <ul class="-my-2 divide-y divide-line">
                        @foreach ($pending as $item)
                            <li class="flex items-center justify-between gap-4 py-3.5">
                                <span class="min-w-0">
                                    <span class="block font-medium">{{ $item['label'] }}</span>
                                    <span class="block text-caption text-muted">{{ $item['group_label'] }}</span>
                                </span>
                                <x-admin.button :href="route('owner.parameter.show', $item['key'])" class="min-h-[36px] !rounded-full !border-royal !px-4 !text-royal">Tetapkan &rarr;</x-admin.button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-admin.card>

            <section aria-labelledby="akses-persetujuan">
                <h2 id="akses-persetujuan" class="text-[15px] font-semibold">Akses persetujuan</h2>
                <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        ['owner.honorarium', 'Honorarium', 'Persetujuan rekap bulanan tentor'],
                        ['owner.penyesuaian', 'Penyesuaian Honor', 'Keputusan atas usulan penyesuaian'],
                        ['owner.pengadaan', 'Pengadaan Aset', 'Permintaan pengadaan perangkat'],
                        ['owner.eskalasi', 'Eskalasi & Izin Mendesak', 'Izin mendesak tanpa pengganti'],
                    ] as [$route, $label, $desc])
                        <li>
                            <a href="{{ route($route) }}" class="group flex min-h-[72px] items-center justify-between gap-3 rounded-card border border-line bg-white px-5 py-3 transition-colors duration-150 ease-out hover:border-royal hover:bg-canvas">
                                <span class="min-w-0">
                                    <span class="block font-semibold">{{ $label }}</span>
                                    <span class="block text-caption text-muted">{{ $desc }}</span>
                                </span>
                                <x-icon name="chevron_right" class="size-5 shrink-0 text-muted transition-transform duration-150 ease-out group-hover:translate-x-0.5 group-hover:text-royal motion-reduce:transition-none" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-4 text-caption text-muted">Antrean persetujuan dan ringkasan pemantauan akan tampil di sini setelah modulnya aktif.</p>
            </section>
        </div>

        <div class="flex min-w-0 flex-col gap-6">
            <x-admin.card title="Perubahan terjadwal" id="terjadwal">
                <dl class="-my-2 divide-y divide-line">
                    @foreach ($scheduled as $label => [$count, $route])
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt @class(['text-muted' => $count === 0])>
                                @if ($count)
                                    <a href="{{ route($route) }}" class="transition-colors hover:text-royal">{{ $label }}</a>
                                @else
                                    {{ $label }}
                                @endif
                            </dt>
                            <dd @class(['inline-flex h-6 min-w-6 items-center justify-center rounded-full px-2 text-caption font-semibold tabular-nums', 'bg-jingga text-white' => $count > 0, 'bg-quiet text-muted' => $count === 0])>{{ $count }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-admin.card>

            <x-admin.card title="Kebijakan" id="kebijakan">
                <dl class="-my-2 divide-y divide-line">
                    @foreach (['Komponen honor' => $overview['honor_components'], 'Alasan penolakan' => $overview['leave_rejection_reasons']] as $label => $counts)
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt>{{ $label }}</dt>
                            <dd class="text-right">
                                <span class="font-semibold tabular-nums">{{ $counts['active'] }}</span> aktif
                                @if ($counts['inactive'])
                                    <span class="block text-caption text-muted tabular-nums">{{ $counts['inactive'] }} nonaktif</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-admin.card>

            <section aria-labelledby="pembersihan" class="rounded-card bg-royal p-5 text-white">
                <h2 id="pembersihan" class="font-mono text-[11px] leading-4 font-medium tracking-[0.12em] text-white/80 uppercase">Pembersihan data terakhir</h2>
                @if ($run)
                    <p class="mt-3 text-[18px] leading-6 font-semibold tabular-nums">{{ \App\Support\Format::date($run->started_at, short: true) }}
                        <span class="block text-[13px] leading-5 font-normal text-white/80">pukul {{ $run->started_at->format('H.i') }} WIB</span>
                    </p>
                    <div class="mt-4 flex items-center justify-between gap-3">
                        <x-chip :tone="$run->tone()">{{ $run->statusLabel() }}</x-chip>
                        <p class="text-[13px] text-white/80 tabular-nums">{{ collect($run->summary)->sum('count') }} data dibersihkan</p>
                    </div>
                @else
                    <p class="mt-3 text-white/80">Belum pernah dijalankan.</p>
                @endif
            </section>
        </div>
    </div>
</x-layouts.owner>
