<x-layouts.tentor title="Pertemuan" active="jadwal">
    <a href="{{ route('tentor.jadwal') }}" class="inline-flex min-h-12 items-center underline">← Kembali ke jadwal</a>
    <div class="mt-2 rounded-card border border-line bg-white p-4">
        <p class="text-muted">{{ \Carbon\Carbon::parse($m['date'])->translatedFormat('l, d F Y') }}</p>
        <p class="text-[22px] leading-8 font-semibold">{{ $m['starts_at'] }}–{{ $m['ends_at'] }}</p>
        <p class="mt-1 font-medium">{{ $m['school']['name'] }}</p>
        <p class="text-muted">{{ $m['group'] }} · {{ $m['program'] }} · {{ $m['period'] }}</p>
    </div>
    <dl class="mt-4 divide-y divide-line rounded-card border border-line bg-white">
        <div class="px-4 py-3"><dt class="text-caption text-muted">Rekan mengajar</dt><dd class="font-medium">{{ collect($m['co_tutors'])->pluck('name')->join(', ') ?: '—' }}</dd></div>
        <div class="px-4 py-3"><dt class="text-caption text-muted">Materi rencana</dt><dd class="font-medium">{{ $m['material_status_label'] }}</dd></div>
        <div class="px-4 py-3"><dt class="text-caption text-muted">Laporan Pertemuan</dt><dd class="font-medium">{{ $m['report_status_label'] }}</dd></div>
        <div class="px-4 py-3"><dt class="text-caption text-muted">Kegiatan penilaian</dt>
            <dd class="font-medium">@forelse ($m['assessment_activities'] as $a){{ $a['name'] }}@if ($a['is_required']) (wajib)@endif @if (! $loop->last), @endif @empty — @endforelse</dd></div>
    </dl>
</x-layouts.tentor>
