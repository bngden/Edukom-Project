<x-layouts.admin title="Kegiatan Penilaian">
    @php
        $weekLabel = fn ($w) => 'Minggu '.$w->weekOfMonth.', '.\App\Domain\Students\StudentGrades::weekLabel($w);
        $self = ['group' => $group->id, 'modul' => $program->id, 'tentor' => $tutor->id];
    @endphp
    <div class="flex flex-wrap items-start justify-between gap-3 max-md:flex-col">
        <div class="flex flex-col gap-1">
            <x-admin.button variant="link" class="min-h-[44px] self-start" :href="route('admin.kegiatan-penilaian', ['minggu' => $week->toDateString()])">Kembali</x-admin.button>
            <h2 class="text-[20px] font-semibold">{{ $school->name }}, {{ $group->label() }}</h2>
            <p class="text-muted">{{ $program->name }}, {{ $tutor->name }}</p>
        </div>
        <div class="flex gap-3 max-md:w-full">
            <x-admin.button :href="route('admin.kegiatan-penilaian.kelompok.unduh', $self + ['minggu' => $week->toDateString()])">Unduh Excel</x-admin.button>
            <x-admin.button onclick="window.print()">Cetak</x-admin.button>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.kegiatan-penilaian.kelompok', $group) }}" class="mt-4 flex items-end gap-3 max-md:flex-col max-md:items-stretch">
        <input type="hidden" name="modul" value="{{ $program->id }}"><input type="hidden" name="tentor" value="{{ $tutor->id }}">
        <x-admin.field label="Minggu">
            <select name="minggu" class="admin-control" onchange="this.form.submit()">
                @foreach ($weeks as $w)<option value="{{ $w->toDateString() }}" @selected($w->isSameDay($week))>{{ $weekLabel($w) }}</option>@endforeach
            </select>
        </x-admin.field>
    </form>

    <x-admin.table :heads="['No', 'Nama', 'Teori', 'Praktik', 'Catatan', 'Portofolio']" class="mt-4">
        @foreach ($detail['students'] as $i => $s)
            <tr>
                <x-admin.td label="No" class="tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</x-admin.td>
                <x-admin.td label="Nama" strong>{{ $s['name'] }}</x-admin.td>
                <x-admin.td label="Teori" class="tabular-nums">{{ $s['theory'] ?? '—' }}</x-admin.td>
                <x-admin.td label="Praktik" class="tabular-nums">{{ $s['practical'] ?? '—' }}</x-admin.td>
                <x-admin.td label="Catatan">{{ $s['note'] ?: '—' }}</x-admin.td>
                <x-admin.td label="Portofolio">
                    @forelse ($s['portfolios'] as $p)
                        <a href="{{ route('admin.kegiatan-penilaian.portofolio-berkas', $p) }}" class="inline-flex min-h-[44px] items-center text-royal underline">{{ $p->title }}</a>@if (! $loop->last)<br>@endif
                    @empty
                        Belum ada
                    @endforelse
                </x-admin.td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>
