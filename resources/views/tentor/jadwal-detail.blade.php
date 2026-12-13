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
        <div class="px-4 py-3"><dt class="text-caption text-muted">Laporan Pertemuan</dt><dd class="font-medium">{{ $m['report_status_label'] }}</dd>
            <a href="{{ route('tentor.jadwal.laporan', $m['id']) }}" class="mt-2 inline-flex min-h-12 items-center underline">Buka laporan Pertemuan</a></div>
        <div class="px-4 py-3"><dt class="text-caption text-muted">Kegiatan penilaian</dt>
            <dd class="font-medium">@forelse ($m['assessment_activities'] as $a){{ $a['name'] }}@if ($a['is_required']) (wajib)@endif @if (! $loop->last), @endif @empty — @endforelse</dd></div>
    </dl>

    <section class="mt-4 rounded-card border border-line bg-white p-4" aria-labelledby="materi-h">
        <h2 id="materi-h" class="text-[16px] leading-6 font-semibold">Materi rencana saya</h2>
        <p class="text-muted">@if ($plan['deadline_at'])Tenggat {{ \Carbon\Carbon::parse($plan['deadline_at'])->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i') }} WIB. @endif{{ $plan['status_label'] }}@if ($plan['version']) · versi {{ $plan['version'] }}@endif</p>
        @if (session('status'))<p role="status" class="mt-2 text-success">{{ session('status') }}</p>@endif
        @if ($plan['locked'])
            <p class="mt-2 whitespace-pre-line">{{ $plan['content'] ?? 'Tidak ada materi yang diisi.' }}</p>
            <p class="mt-2 text-caption text-muted">Laporan sudah dikirim, materi terkunci.</p>
        @else
            <form method="POST" action="{{ route('tentor.jadwal.materi', $m['id']) }}" class="mt-3">
                @csrf @method('PUT')
                <label for="content" class="text-caption text-muted">Materi yang akan diajarkan</label>
                <textarea id="content" name="content" rows="6" maxlength="5000" required class="mt-1 block w-full rounded-card border border-line p-3 text-[16px]">{{ old('content', $plan['content']) }}</textarea>
                @error('content')<p class="mt-1 text-danger">{{ $message }}</p>@enderror
                <button type="submit" class="btn btn-primary mt-3 min-h-12 w-full">Simpan materi</button>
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
</x-layouts.tentor>
