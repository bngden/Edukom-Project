<x-layouts.tentor title="Administrasi Siswa" active="siswa" heading="Administrasi Siswa">
    @php
        $tab = 'nilai';
        $weekLabel = fn ($w) => 'Minggu '.$w->weekOfMonth.', '.\App\Domain\Students\StudentGrades::weekLabel($w);
        $lab = 'text-[12px] leading-4 font-semibold text-muted';
        $isExam = $kind !== 'weekly';
    @endphp
    @if ($errors->any())<p class="mb-3 rounded-card border border-danger bg-white p-3 text-danger" role="alert">{{ $errors->first() }}</p>@endif
    @if (session('status'))<p class="mb-3 text-[13px] font-medium" role="status">{{ session('status') }}</p>@endif

    @include('tentor.siswa._filter', ['extra' => view('tentor.siswa._nilai-extra', compact('weeks', 'week', 'kind', 'weekLabel', 'lab'))->render()])
    @if (! $group || ! $week)
        <p class="rounded-card border border-line bg-white p-6 text-center text-muted">Belum ada kelompok pada penugasan Anda.</p>
    @else
        <form method="POST" action="{{ route('tentor.siswa.nilai.simpan') }}" class="flex flex-col gap-4">
            @csrf
            <input type="hidden" name="kelompok" value="{{ $groupId }}"><input type="hidden" name="modul" value="{{ $group['program_id'] }}">
            <input type="hidden" name="jenis" value="{{ $kind }}"><input type="hidden" name="minggu" value="{{ $week->toDateString() }}">
            <input type="hidden" name="kembali" value="{{ request()->fullUrl() }}">

            @if ($isExam)
                <div class="grid gap-3 rounded-card border border-line bg-white p-4 md:grid-cols-2">
                    <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Materi ujian teori</span><input name="theory_material" value="{{ old('theory_material', $materials['theory']) }}" maxlength="200" class="field block min-h-11 w-full"></label>
                    <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Materi ujian praktik</span><input name="practical_material" value="{{ old('practical_material', $materials['practical']) }}" maxlength="200" class="field block min-h-11 w-full"></label>
                </div>
            @endif

            <div class="flex justify-end">
                <a class="inline-flex min-h-11 items-center rounded-full border border-royal px-5 text-[14px] font-semibold text-royal" href="{{ route('tentor.siswa.nilai.rekap', ['sekolah' => $schoolId, 'kelas' => $grade, 'kelompok' => $groupId, 'semester' => $term]) }}">Lihat rekap</a>
            </div>

            @if ($locked)<p class="rounded-card border border-line bg-white p-3">Laporan sudah terverifikasi. Nilai hanya dapat diubah setelah Owner membuka kembali laporan.</p>@endif

            {{-- Satu set isian: tabel di desktop, kartu per siswa di HP. --}}
            <div class="rounded-card border border-line bg-white max-md:border-0 max-md:bg-transparent md:overflow-x-auto">
                <table class="w-full border-collapse text-[14px] max-md:block">
                    <thead class="bg-quiet text-left text-muted max-md:hidden"><tr><th class="px-3 py-2">No</th><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Teori</th><th class="px-3 py-2">Praktik</th><th class="px-3 py-2">Catatan</th></tr></thead>
                    <tbody class="divide-y divide-line max-md:flex max-md:flex-col max-md:gap-3 max-md:divide-y-0">
                        @foreach ($students as $i => $s)
                            @php $sc = $scores[$s->id] ?? null @endphp
                            <tr class="max-md:grid max-md:grid-cols-2 max-md:gap-3 max-md:rounded-card max-md:border max-md:border-line max-md:bg-white max-md:p-4">
                                <td class="px-3 py-2 tabular-nums max-md:col-span-2 max-md:p-0 max-md:font-semibold"><span class="md:hidden">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }} · {{ $s->name }}</span><span class="max-md:hidden">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span><input type="hidden" name="rows[{{ $i }}][student_id]" value="{{ $s->id }}"></td>
                                <td class="px-3 py-2 font-medium max-md:hidden">{{ $s->name }}</td>
                                <td class="px-3 py-2 max-md:p-0"><label class="flex flex-col gap-1.5"><span class="{{ $lab }} md:hidden">Teori</span><input type="number" inputmode="numeric" min="0" max="100" step="1" name="rows[{{ $i }}][theory]" value="{{ old("rows.$i.theory", $sc?->theory_score) }}" aria-label="Teori {{ $s->name }}" class="field block min-h-11 w-full tabular-nums md:w-24" @disabled($locked)></label></td>
                                <td class="px-3 py-2 max-md:p-0"><label class="flex flex-col gap-1.5"><span class="{{ $lab }} md:hidden">Praktik</span><input type="number" inputmode="numeric" min="0" max="100" step="1" name="rows[{{ $i }}][practical]" value="{{ old("rows.$i.practical", $sc?->practical_score) }}" aria-label="Praktik {{ $s->name }}" class="field block min-h-11 w-full tabular-nums md:w-24" @disabled($locked)></label></td>
                                <td class="px-3 py-2 max-md:col-span-2 max-md:p-0"><label class="flex flex-col gap-1.5"><span class="{{ $lab }} md:hidden">Catatan</span><input name="rows[{{ $i }}][note]" value="{{ old("rows.$i.note", $sc?->note) }}" maxlength="1000" aria-label="Catatan {{ $s->name }}" class="field block min-h-11 w-full" @disabled($locked)></label></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between gap-3 max-md:flex-col max-md:items-stretch">
                <p class="text-[13px] text-muted tabular-nums">{{ $scored }} dari {{ $students->count() }} siswa sudah dinilai</p>
                @unless ($locked)<button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full bg-royal px-8 text-[14px] font-semibold text-white">Simpan Nilai</button>@endunless
            </div>
        </form>
    @endif
</x-layouts.tentor>
