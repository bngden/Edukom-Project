<x-layouts.tentor title="Riwayat izin" active="izin">
    <a href="{{ route('tentor.izin') }}" class="inline-flex min-h-12 items-center underline">← Izin</a>
    <h1 class="text-[20px] leading-7 font-semibold">Riwayat izin dan penggantian</h1>

    <section class="mt-4" aria-labelledby="h-izin">
        <h2 id="h-izin" class="font-semibold">Izin saya</h2>
        <ul class="mt-2 divide-y divide-line rounded-card border border-line bg-white">
            @forelse ($history['leaves'] as $l)
                <li class="px-4 py-3">
                    <p class="font-medium">{{ $l['kind_label'] }} · <strong>{{ $l['status_label'] }}</strong> · {{ \Carbon\Carbon::parse($l['submitted_at'])->timezone('Asia/Jakarta')->format('d/m/Y H.i') }}</p>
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
            <h2 id="h-{{ $key }}" class="font-semibold">{{ $title }}</h2>
            <ul class="mt-2 divide-y divide-line rounded-card border border-line bg-white">
                @forelse ($history[$key] as $c)
                    <li class="px-4 py-3">
                        <p class="font-medium">{{ \Carbon\Carbon::parse($c['date'])->translatedFormat('D, d M Y') }} · {{ $c['time'] }}</p>
                        <p class="text-muted">{{ $c['school'] }} · {{ $label }} {{ $c['with'] }}@if ($c['kind']) · {{ $c['kind'] === 'permanent' ? 'Tetap' : 'Sementara' }}@endif</p>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-muted">Belum ada.</li>
                @endforelse
            </ul>
        </section>
    @endforeach
</x-layouts.tentor>
