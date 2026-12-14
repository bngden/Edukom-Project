<x-layouts.tentor title="Riwayat izin" active="izin" heading="Riwayat izin dan penggantian">
    <a href="{{ route('tentor.izin') }}" class="group inline-flex min-h-12 items-center gap-1 font-medium text-royal"><x-icon name="chevron_left" class="size-5 transition-transform duration-200 group-hover:-translate-x-1" />Izin</a>

    <section class="mt-4" aria-labelledby="h-izin">
        <h2 id="h-izin" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Izin saya</h2>
        <ul class="stagger mt-2 divide-y divide-line rounded-card border border-line bg-white">
            @forelse ($history['leaves'] as $l)
                <li class="px-4 py-3">
                    <p class="font-semibold">{{ $l['kind_label'] }} · <strong>{{ $l['status_label'] }}</strong> · {{ \Carbon\Carbon::parse($l['submitted_at'])->timezone('Asia/Jakarta')->format('d/m/Y H.i') }}</p>
                    <p class="text-muted">{{ $l['reason'] }}</p>
                    @foreach ($l['cases'] as $k => $c)
                        <p>{{ \Carbon\Carbon::parse($c['date'])->format('d/m/Y') }} {{ $c['time'] }} · {{ $c['school'] }} — {{ $c['status_label'] }}@if ($l['cases_detail'][$k]['replacement']) · diganti {{ $l['cases_detail'][$k]['replacement'] }}@endif</p>
                    @endforeach
                    @if ($l['decision_note'])<p class="whitespace-pre-line">Catatan Admin: {{ $l['decision_note'] }}</p>@endif
                </li>
            @empty
                <li class="px-4 py-6 text-center text-muted">Belum ada izin.</li>
            @endforelse
        </ul>
    </section>

    @foreach ([['replaced', 'Pertemuan saya yang digantikan', 'Digantikan oleh'], ['substituting', 'Pertemuan yang saya gantikan', 'Menggantikan']] as [$key, $title, $label])
        <section class="mt-6" aria-labelledby="h-{{ $key }}">
            <h2 id="h-{{ $key }}" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>{{ $title }}</h2>
            <ul class="stagger mt-2 divide-y divide-line rounded-card border border-line bg-white">
                @forelse ($history[$key] as $c)
                    <li class="px-4 py-3">
                        <p class="font-semibold">{{ \Carbon\Carbon::parse($c['date'])->translatedFormat('D, d M Y') }} · {{ $c['time'] }}</p>
                        <p class="text-muted">{{ $c['school'] }} · {{ $label }} {{ $c['with'] }}@if ($c['kind']) · {{ $c['kind'] === 'permanent' ? 'Tetap' : 'Sementara' }}@endif</p>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-muted">Belum ada.</li>
                @endforelse
            </ul>
        </section>
    @endforeach
</x-layouts.tentor>
