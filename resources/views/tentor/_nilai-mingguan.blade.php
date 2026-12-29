{{-- Nilai mingguan siswa (data StudentGrades), sama dengan menu Siswa → Nilai; disimpan lewat rute yang sama. --}}
@php $lab = 'text-[12px] leading-4 font-semibold text-muted'; @endphp
<section id="nilai-mingguan" class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 md:p-5" aria-label="Nilai mingguan siswa">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-[16px] leading-[22px] font-semibold">Nilai Mingguan</h3>
        <span class="text-[11px] font-medium text-muted">Minggu {{ $gw['week']->weekOfMonth }}, {{ \App\Domain\Students\StudentGrades::weekLabel($gw['week']) }} · nilai 0–100</span>
    </div>
    <p class="-mt-1 text-[11px] leading-[14px] text-muted">Kosong berarti belum dinilai. Data sama dengan menu Siswa → Nilai.</p>
    @if ($gw['locked'])<p class="rounded-card border border-line bg-surface p-3">Laporan sudah terverifikasi. Nilai hanya dapat diubah setelah Owner membuka kembali laporan.</p>@endif
    @if ($errors->any())<p class="rounded-card border border-danger p-3 text-danger" role="alert">{{ $errors->first() }}</p>@endif
    @if (session('status'))<p class="text-[13px] font-medium" role="status">{{ session('status') }}</p>@endif
    @if ($gw['students']->isEmpty())
        <p class="text-muted">Kelompok belum memiliki anggota aktif pada pekan ini.</p>
    @else
        <form method="POST" action="{{ route('tentor.siswa.nilai.simpan') }}" class="flex flex-col gap-3">
            @csrf
            <input type="hidden" name="kelompok" value="{{ $m->learning_group_id }}"><input type="hidden" name="modul" value="{{ $m->program_id }}">
            <input type="hidden" name="jenis" value="weekly"><input type="hidden" name="minggu" value="{{ $gw['week']->toDateString() }}">
            <input type="hidden" name="kembali" value="{{ route('tentor.jadwal.laporan', $m->id) }}">
            <ul class="divide-y divide-line rounded-[12px] border border-line">
                @foreach ($gw['students'] as $i => $s)
                    @php $sc = $gw['scores'][$s->id] ?? null @endphp
                    <li class="grid grid-cols-2 gap-3 p-3">
                        <span class="col-span-2 text-[14px] leading-5 font-semibold">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }} · {{ $s->name }}<input type="hidden" name="rows[{{ $i }}][student_id]" value="{{ $s->id }}"></span>
                        <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Teori</span><input type="number" inputmode="numeric" min="0" max="100" step="1" name="rows[{{ $i }}][theory]" value="{{ old("rows.$i.theory", $sc?->theory_score) }}" aria-label="Teori {{ $s->name }}" class="field block min-h-11" @disabled($gw['locked'])></label>
                        <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Praktik</span><input type="number" inputmode="numeric" min="0" max="100" step="1" name="rows[{{ $i }}][practical]" value="{{ old("rows.$i.practical", $sc?->practical_score) }}" aria-label="Praktik {{ $s->name }}" class="field block min-h-11" @disabled($gw['locked'])></label>
                        <label class="col-span-2 flex flex-col gap-1.5"><span class="{{ $lab }}">Catatan</span><input name="rows[{{ $i }}][note]" value="{{ old("rows.$i.note", $sc?->note) }}" maxlength="1000" aria-label="Catatan {{ $s->name }}" class="field block min-h-11" @disabled($gw['locked'])></label>
                    </li>
                @endforeach
            </ul>
            <div class="flex items-center justify-between gap-3">
                <p class="text-[13px] text-muted tabular-nums">{{ $gw['scored'] }} dari {{ $gw['students']->count() }} siswa sudah dinilai</p>
                @unless ($gw['locked'])<button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full bg-royal px-8 text-[14px] font-semibold text-white">Simpan Nilai</button>@endunless
            </div>
        </form>
    @endif
</section>
