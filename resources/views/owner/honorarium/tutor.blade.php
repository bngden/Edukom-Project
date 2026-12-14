@php use App\Support\Format; @endphp
<x-layouts.owner :title="'Rincian '.$tutor->name">
    <a href="{{ route('owner.honorarium.show', $month) }}" class="inline-flex items-center gap-1 text-muted hover:text-ink"><x-icon name="chevron_left" class="size-4" /> Kembali ke ringkasan</a>
    <h2 class="mt-4 text-[20px] leading-7 font-semibold">{{ $tutor->name }} · {{ $period->starts_on->translatedFormat('F Y') }}</h2>
    <p class="text-muted">Total <strong class="text-ink">{{ Format::rupiah($detail['total']) }}</strong></p>

    <div class="mt-4 overflow-x-auto rounded-card border border-line">
        <table class="w-full text-left">
            <thead class="bg-surface-2"><tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Komponen</th><th class="px-4 py-3">Sekolah</th><th class="px-4 py-3">Presensi</th><th class="px-4 py-3">Jarak</th><th class="px-4 py-3">Besaran</th></tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($detail['lines'] as $l)
                    @php($a = $attendance[$l['meeting_id']] ?? null)
                    <tr>
                        <td class="px-4 py-3">{{ $l['date'] }}</td>
                        <td class="px-4 py-3">{{ $l['component'] }}@if ($l['is_substitute']) <x-chip tone="info">Pengganti</x-chip>@endif</td>
                        <td class="px-4 py-3">{{ $l['school'] }}</td>
                        <td class="px-4 py-3">@if ($a){{ $a->status->label() }} · {{ $a->check_in_at?->timezone('Asia/Jakarta')->format('H.i') }}–{{ $a->check_out_at?->timezone('Asia/Jakarta')->format('H.i') ?? '…' }}@else — @endif</td>
                        <td class="px-4 py-3">{{ $l['distance_km'] !== null ? $l['distance_km'].' km' : '—' }}</td>
                        <td class="px-4 py-3">{{ Format::rupiah($l['amount']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-muted">Tidak ada baris.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if (count($detail['adjustments']))
        <h3 class="mt-6 font-semibold">Penyesuaian</h3>
        <ul class="mt-2 list-disc pl-6">@foreach ($detail['adjustments'] as $a)<li>{{ Format::rupiah($a['amount']) }} — {{ $a['reason'] }}</li>@endforeach</ul>
    @endif
</x-layouts.owner>
