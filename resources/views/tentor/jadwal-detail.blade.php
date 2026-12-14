<x-layouts.tentor title="Pertemuan" active="jadwal">
    <a href="{{ route('tentor.jadwal') }}" class="group inline-flex min-h-12 items-center gap-1 font-medium text-royal"><x-icon name="chevron_left" class="size-5 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke jadwal</a>

    <div class="md:grid md:grid-cols-12 md:items-start md:gap-6">
        <div class="flex flex-col gap-4 md:col-span-5">
            <article class="pixel-grid relative overflow-hidden rounded-card bg-royal p-4 text-white md:p-6">
                <div class="absolute top-3 right-3 grid grid-cols-2 gap-1" aria-hidden="true">
                    <span class="pixel-float size-1.5 rounded-[2px] bg-jingga"></span><span class="size-1.5 rounded-[2px] bg-white/25"></span>
                    <span class="size-1.5 rounded-[2px] bg-white/25"></span><span class="pixel-pulse size-1.5 rounded-[2px] bg-jingga"></span>
                </div>
                <p class="relative pr-10 text-[12px] font-medium text-white/90">{{ \Carbon\Carbon::parse($m['date'])->translatedFormat('l, d F Y') }}</p>
                <p class="relative mt-2 text-[18px] leading-6 font-extrabold tracking-tight">{{ $m['school']['name'] }}</p>
                <p class="relative text-[12px] text-white/90">{{ $m['group'] }} · {{ $m['program'] }} · {{ $m['period'] }}</p>
                <div class="relative mt-4 flex items-center justify-between gap-3 rounded-[12px] border border-white/15 bg-white/10 p-3">
                    <span class="text-[18px] font-extrabold tabular-nums">{{ $m['starts_at'] }}</span>
                    <span class="flex flex-1 items-center gap-2" aria-hidden="true"><span class="h-px flex-1 bg-white/25"></span><span class="flex size-7 items-center justify-center rounded-full bg-jingga text-ink"><x-icon name="chevron_right" class="size-4" /></span><span class="h-px flex-1 bg-white/25"></span></span>
                    <span class="text-[18px] font-extrabold tabular-nums">{{ $m['ends_at'] }}</span>
                </div>
            </article>

            <a href="{{ route('tentor.jadwal.laporan', $m['id']) }}" class="card-lift group flex items-center justify-between gap-3 rounded-card bg-jingga px-4 py-3.5 text-ink">
                <span class="flex items-center gap-2 font-semibold"><x-icon name="description" class="size-5" />Buka laporan Pertemuan</span>
                <span class="flex items-center gap-1"><span class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold">{{ $m['report_status_label'] }}</span><x-icon name="chevron_right" class="chev size-5" /></span>
            </a>

            <dl class="divide-y divide-line rounded-card border border-line bg-white">
                <div class="flex items-start gap-3 p-4"><span class="flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="group" class="size-5" /></span>
                    <div class="min-w-0"><dt class="text-[11px] font-medium tracking-wide text-muted uppercase">Rekan mengajar</dt><dd class="font-semibold">{{ collect($m['co_tutors'])->pluck('name')->join(', ') ?: '—' }}</dd></div></div>
                <div class="flex items-start gap-3 p-4"><span class="flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-[#e6f4f1] text-[#0f766e]"><x-icon name="menu_book" class="size-5" /></span>
                    <div class="min-w-0"><dt class="text-[11px] font-medium tracking-wide text-muted uppercase">Materi rencana</dt><dd class="font-semibold">{{ $m['material_status_label'] }}</dd></div></div>
                <div class="flex items-start gap-3 p-4"><span class="flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-jingga-50 text-jingga-700"><x-icon name="assignment" class="size-5" /></span>
                    <div class="min-w-0"><dt class="text-[11px] font-medium tracking-wide text-muted uppercase">Laporan Pertemuan</dt><dd class="font-semibold">{{ $m['report_status_label'] }}</dd></div></div>
                <div class="flex items-start gap-3 p-4"><span class="flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-[#f3eeff] text-[#6d28d9]"><x-icon name="check_circle" class="size-5" /></span>
                    <div class="min-w-0"><dt class="text-[11px] font-medium tracking-wide text-muted uppercase">Kegiatan penilaian</dt>
                        <dd class="font-semibold">@forelse ($m['assessment_activities'] as $a){{ $a['name'] }}@if ($a['is_required']) (wajib)@endif @if (! $loop->last), @endif @empty — @endforelse</dd></div></div>
            </dl>
        </div>

        <section class="mt-4 rounded-card border border-line bg-white p-4 md:col-span-7 md:mt-0" aria-labelledby="materi-h">
            <h2 id="materi-h" class="text-[16px] leading-6 font-extrabold tracking-tight">Materi rencana saya</h2>
            <p class="text-muted">@if ($plan['deadline_at'])Tenggat {{ \Carbon\Carbon::parse($plan['deadline_at'])->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i') }} WIB. @endif{{ $plan['status_label'] }}@if ($plan['version']) · versi {{ $plan['version'] }}@endif</p>
            @if (session('status'))<p role="status" class="anim-down mt-2 text-success">{{ session('status') }}</p>@endif
            @if ($plan['locked'])
                <p class="mt-2 whitespace-pre-line">{{ $plan['content'] ?? 'Tidak ada materi yang diisi.' }}</p>
                <p class="mt-2 text-caption text-muted">Laporan sudah dikirim, materi terkunci.</p>
            @else
                <form method="POST" action="{{ route('tentor.jadwal.materi', $m['id']) }}" class="mt-3">
                    @csrf @method('PUT')
                    <label for="content" class="text-caption text-muted">Materi yang akan diajarkan</label>
                    <textarea id="content" name="content" rows="6" maxlength="5000" required class="field mt-1 block text-base">{{ old('content', $plan['content']) }}</textarea>
                    @error('content')<p class="mt-1 text-danger">{{ $message }}</p>@enderror
                    <button type="submit" data-pending-label="Menyimpan…" class="btn btn-primary mt-3 min-h-12 w-full">Simpan materi</button>
                </form>
            @endif
            @if ($plan['peers'])
                <h3 class="mt-4 font-semibold">Materi rekan mengajar</h3>
                @foreach ($plan['peers'] as $p)
                    <div class="mt-2 rounded-card border border-line bg-surface p-3"><p class="font-medium">{{ $p['name'] }}</p>
                        <p class="whitespace-pre-line text-muted">{{ $p['content'] ?? 'Belum diisi.' }}</p></div>
                @endforeach
            @endif
        </section>
    </div>
</x-layouts.tentor>
