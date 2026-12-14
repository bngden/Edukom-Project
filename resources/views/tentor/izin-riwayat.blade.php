<x-layouts.tentor title="Riwayat izin" active="izin" heading="Riwayat Izin & Penggantian" :eyebrow="now()->translatedFormat('l, j M Y')">
    <span class="sr-only">Riwayat izin dan penggantian</span>
    <a href="{{ route('tentor.izin') }}" class="group mb-3 inline-flex items-center gap-1 text-[12px] leading-4 font-medium text-royal"><x-icon name="chevron_left" class="size-4 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Izin</a>
    @php $chip = 'inline-flex shrink-0 items-center rounded-[2px] px-2 py-0.5 text-[11px] leading-[14px] font-medium'; @endphp
    <div class="grid items-start gap-4 lg:grid-cols-12 lg:gap-6">
    <section class="flex min-w-0 flex-col gap-3 lg:col-span-7" aria-labelledby="h-izin">
        <h2 id="h-izin" class="flex items-center gap-2 text-[18px] leading-6 font-extrabold tracking-tight"><span class="size-2 shrink-0 rounded-[2px] bg-royal" aria-hidden="true"></span>Izin saya</h2>
        <ul class="stagger flex flex-col gap-3">
            @forelse ($history['leaves'] as $l)
                @php($ls = strtolower($l['status_label']))
                <li class="flex flex-col gap-2 rounded-card border border-line bg-white p-4">
                    <div class="flex items-center justify-between gap-2"><span class="{{ $chip }} bg-royal-50 text-royal">{{ $l['kind_label'] }}</span>
                        <strong class="{{ $chip }} {{ str_contains($ls, 'tolak') ? 'bg-[#fee2e2]' : (str_contains($ls, 'setuju') || str_contains($ls, 'disetujui') ? 'bg-[#e8f7f0] text-[#156e44]' : 'bg-jingga-50 text-[#b45309]') }}">{{ $l['status_label'] }}</strong></div>
                    <p class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">Diajukan {{ \Carbon\Carbon::parse($l['submitted_at'])->timezone('Asia/Jakarta')->format('d/m/Y H.i') }}</p>
                    <p class="text-[14px] leading-5 text-pretty">{{ $l['reason'] }}</p>
                    @foreach ($l['cases'] as $k => $c)
                        <p class="rounded-[12px] bg-surface px-3 py-2 text-[12px] leading-4 tabular-nums">{{ \Carbon\Carbon::parse($c['date'])->format('d/m/Y') }} {{ $c['time'] }} · {{ $c['school'] }} — {{ $c['status_label'] }}@if ($l['cases_detail'][$k]['replacement']) · diganti {{ $l['cases_detail'][$k]['replacement'] }}@endif</p>
                    @endforeach
                    @if ($l['decision_note'])<p class="text-[12px] leading-4 whitespace-pre-line">Catatan Admin: {{ $l['decision_note'] }}</p>@endif
                </li>
            @empty
                <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Belum ada izin.</li>
            @endforelse
        </ul>
    </section>
    <div class="flex min-w-0 flex-col gap-4 lg:col-span-5">
    @foreach ([['replaced', 'Pertemuan saya yang digantikan', 'Digantikan oleh'], ['substituting', 'Pertemuan yang saya gantikan', 'Menggantikan']] as [$key, $title, $label])
        <section class="flex flex-col gap-2" aria-labelledby="h-{{ $key }}">
            <h2 id="h-{{ $key }}" class="flex items-center gap-2 text-[16px] leading-[22px] font-semibold"><span class="size-2 shrink-0 rounded-[2px] bg-jingga" aria-hidden="true"></span>{{ $title }}</h2>
            <ul class="stagger divide-y divide-line overflow-hidden rounded-card border border-line bg-white">
                @forelse ($history[$key] as $c)
                    <li class="flex items-start justify-between gap-2 px-4 py-3">
                        <div class="flex min-w-0 flex-col gap-0.5"><span class="text-[14px] leading-5 font-semibold">{{ \Carbon\Carbon::parse($c['date'])->translatedFormat('D, d M Y') }} · {{ $c['time'] }}</span>
                            <span class="text-[12px] leading-4 text-muted">{{ $c['school'] }} · {{ $label }} {{ $c['with'] }}</span></div>
                        @if ($c['kind'])<span class="{{ $chip }} bg-royal-50 text-royal">{{ $c['kind'] === 'permanent' ? 'Tetap' : 'Sementara' }}</span>@endif
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-muted">Belum ada.</li>
                @endforelse
            </ul>
        </section>
    @endforeach
    </div>
    </div>
</x-layouts.tentor>
