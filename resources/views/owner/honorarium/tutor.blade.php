@php use App\Support\Format; @endphp
<x-layouts.owner :title="'Rincian '.$tutor->name">
    <a href="{{ route('owner.honorarium.show', $month) }}" class="inline-flex items-center gap-1 text-muted hover:text-ink"><x-icon name="chevron_left" class="size-4" /> Kembali ke ringkasan</a>
    <h2 class="mt-4 text-[20px] leading-7 font-semibold">{{ $tutor->name }} · {{ $period->starts_on->translatedFormat('F Y') }}</h2>
    <p class="text-muted">Total <strong class="text-ink">{{ Format::rupiah($detail['total']) }}</strong></p>

    <x-admin.table class="mt-4" :heads="['Tanggal', 'Komponen', 'Sekolah', 'Presensi', 'Jarak', 'Besaran']" :right="[5]">
                @forelse ($detail['lines'] as $l)
                    @php($a = $attendance[$l['meeting_id']] ?? null)
                    <tr>
                        <x-admin.td label="Tanggal" >{{ $l['date'] }}</x-admin.td>
                        <x-admin.td label="Komponen" >{{ $l['component'] }}@if ($l['is_substitute']) <x-chip tone="info">Pengganti</x-chip>@endif</x-admin.td>
                        <x-admin.td label="Sekolah" >{{ $l['school'] }}</x-admin.td>
                        <x-admin.td label="Presensi" >@if ($a){{ $a->status->label() }} · {{ $a->check_in_at?->timezone('Asia/Jakarta')->format('H.i') }}–{{ $a->check_out_at?->timezone('Asia/Jakarta')->format('H.i') ?? '…' }}@else — @endif</x-admin.td>
                        <x-admin.td label="Jarak" >{{ $l['distance_km'] !== null ? $l['distance_km'].' km' : '—' }}</x-admin.td>
                        <x-admin.td label="Besaran" class="md:text-right" >{{ Format::rupiah($l['amount']) }}</x-admin.td>
                    </tr>
                @empty
                    <tr><x-admin.td label="Tanggal" colspan="6">Tidak ada baris.</x-admin.td></tr>
                @endforelse
            </x-admin.table>
    @if (count($detail['adjustments']))
        <h3 class="mt-6 font-semibold">Penyesuaian</h3>
        <ul class="mt-2 list-disc pl-6">@foreach ($detail['adjustments'] as $a)<li>{{ Format::rupiah($a['amount']) }} — {{ $a['reason'] }}</li>@endforeach</ul>
    @endif
</x-layouts.owner>
