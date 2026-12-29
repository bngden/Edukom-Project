<x-layouts.admin title="Kegiatan Penilaian">
    @php
        $urls = [
            'pantau' => route('admin.kegiatan-penilaian', array_filter(['sekolah' => $school, 'minggu' => $week?->toDateString()])),
            'tambahan' => route('admin.kegiatan-penilaian', ['tab' => 'tambahan']),
        ];
        $weekLabel = fn ($w) => 'Minggu '.$w->weekOfMonth.', '.\App\Domain\Students\StudentGrades::weekLabel($w);
    @endphp
    <x-admin.tabs label="Kegiatan penilaian" :tabs="['pantau' => 'Pemantauan', 'tambahan' => 'Kegiatan tambahan']" :urls="$urls" active="pantau" />

    <form method="GET" action="{{ route('admin.kegiatan-penilaian') }}" class="mt-4 grid grid-cols-2 items-end gap-3 md:flex md:flex-wrap">
        <x-admin.field label="Sekolah" class="max-md:col-span-2">
            <select name="sekolah" class="admin-control"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected($school === $s->id)>{{ $s->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Minggu" class="max-md:col-span-2">
            <select name="minggu" class="admin-control">
                @foreach ($weeks as $w)<option value="{{ $w->toDateString() }}" @selected($week && $w->isSameDay($week))>{{ $weekLabel($w) }}</option>@endforeach
            </select>
        </x-admin.field>
        <x-admin.button type="submit" class="max-md:col-span-2">Terapkan</x-admin.button>
    </form>

    @if ($rows->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Belum ada pertemuan terbit pada minggu ini.</p>
    @else
        <x-admin.table :heads="['Sekolah', 'Kelompok', 'Modul siswa', 'Tentor', 'Nilai minggu ini', 'Portofolio bulan ini', '']" class="mt-4">
            @foreach ($rows as $r)
                <tr>
                    <x-admin.td label="Sekolah">{{ $r['school'] }}</x-admin.td>
                    <x-admin.td label="Kelompok" strong>{{ $r['group'] }}</x-admin.td>
                    <x-admin.td label="Modul siswa">{{ $r['program'] }}</x-admin.td>
                    <x-admin.td label="Tentor">{{ $r['tutor'] }}</x-admin.td>
                    <x-admin.td label="Nilai minggu ini" class="tabular-nums">{{ $r['scored'] === 0 ? 'Belum diisi' : $r['scored'].' dari '.$r['total'].' siswa' }}</x-admin.td>
                    <x-admin.td label="Portofolio bulan ini" class="tabular-nums">{{ $r['portfolio'].' dari '.$r['total'].' siswa' }}</x-admin.td>
                    <x-admin.td label="" :actions="true">
                        <x-admin.button variant="link" class="min-h-[44px]" :href="route('admin.kegiatan-penilaian.kelompok', ['group' => $r['group_id'], 'modul' => $r['program_id'], 'tentor' => $r['tutor_id'], 'minggu' => $week->toDateString()])">Lihat nilai</x-admin.button>
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-3"><x-admin.pager :paginator="$rows" /></div>
    @endif
</x-layouts.admin>
