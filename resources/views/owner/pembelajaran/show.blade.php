@php
    use App\Enums\ReportStatus;
    use App\Support\Format;

    $s = $r->snapshot;
    $attendance = collect($s['attendance'] ?? []);
    $labels = \App\Domain\Reporting\TutorReports::ATTENDANCE;
@endphp
<x-layouts.owner :title="'Laporan '.$r->meeting->date->translatedFormat('j M Y')">
    <a href="{{ route('owner.pembelajaran') }}" class="inline-flex items-center gap-1 text-muted hover:text-ink"><x-icon name="chevron_left" class="size-4" /> Kembali ke daftar</a>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <h2 class="text-[20px] leading-7 font-semibold">{{ $r->tutor->name }} · {{ $r->meeting->school->name }}</h2>
        <x-chip :tone="$r->status->tone()">{{ $r->status->label() }}</x-chip>
        <span class="text-muted">v{{ $r->version }}</span>
    </div>
    <p class="text-muted">{{ $r->meeting->date->translatedFormat('j M Y') }} · {{ $r->meeting->program->name }} · {{ $r->meeting->group->label() }} · dikirim {{ $r->submitted_at->translatedFormat('j M Y H.i') }}</p>

    @if ($r->reopen_reason)
        <p class="mt-2 rounded-control bg-quiet px-4 py-3">Dibuka kembali {{ $r->reopened_at?->timezone('Asia/Jakarta')->translatedFormat('j M Y H.i') }} oleh {{ $r->reopener?->name }}. Alasan: {{ $r->reopen_reason }}</p>
    @endif

    <h3 class="mt-6 font-semibold">Isi laporan saat dikirim</h3>
    <dl class="mt-2 grid gap-3 rounded-card border border-line bg-white px-5 py-4 sm:grid-cols-[180px_1fr]">
        <dt class="text-muted">Hasil</dt><dd>{{ ($s['result'] ?? null) === 'not_held' ? 'Tidak Terlaksana' : 'Terlaksana' }}</dd>
        @if (($s['result'] ?? null) === 'not_held')
            <dt class="text-muted">Penyebab</dt><dd>{{ $s['not_held_reason'] ?? '-' }}</dd>
        @else
            <dt class="text-muted">Materi</dt><dd>{{ $s['material'] ?? '-' }}</dd>
            <dt class="text-muted">Jurnal</dt><dd>{{ $s['journal'] ?? '-' }}</dd>
            <dt class="text-muted">Kehadiran siswa</dt>
            <dd>{{ $attendance->countBy()->map(fn ($n, $k) => ($labels[$k] ?? $k).' '.$n)->implode(' · ') ?: '-' }}</dd>
        @endif
    </dl>

    @if ($r->review)
        <p class="mt-3 text-muted">Diperiksa {{ $r->review->reviewer?->name }} · {{ $r->review->reviewed_at->translatedFormat('j M Y H.i') }}{{ $r->review->note ? ' · '.$r->review->note : '' }}</p>
    @endif

    @if ($r->status === ReportStatus::Verified && $isLatest)
        <button type="button" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-control bg-royal px-5 text-[14px] text-white hover:bg-royal-700 mt-5" commandfor="buka-kembali" command="show-modal">Buka kembali laporan</button>
        <dialog id="buka-kembali" aria-labelledby="judul-buka" class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-card border border-line bg-white p-0 backdrop:bg-ink/50 max-md:mb-0 max-md:w-full max-md:max-w-none max-md:rounded-b-none">
            <form method="POST" action="{{ route('owner.pembelajaran.reopen', $r) }}" class="flex flex-col gap-4 p-6" novalidate>
                @csrf
                <h2 id="judul-buka" class="text-[18px] leading-[26px] font-semibold">Buka kembali laporan</h2>
                <p class="text-muted">Dibuat versi baru berstatus Perlu Perbaikan. Versi terverifikasi tetap tersimpan. Tentor dan Admin menerima alasannya.</p>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Alasan</span>
                    <textarea name="reason" required rows="3" maxlength="1000" class="field"></textarea></label>
                <div class="flex justify-end gap-3">
                    <button type="button" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas" data-dialog-close>Batal</button>
                    <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-control bg-royal px-5 text-[14px] text-white hover:bg-royal-700" data-pending-label="Menyimpan…">Buka kembali</button>
                </div>
            </form>
        </dialog>
    @elseif (! $isLatest)
        <p class="mt-5 text-muted">Ini bukan versi terbaru. Buka versi terbaru untuk melihat statusnya.</p>
    @endif

    <h3 class="mt-8 font-semibold">Riwayat versi</h3>
    <ul class="mt-2 divide-y divide-line rounded-card border border-line bg-white">
        @foreach ($versions as $v)
            <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-3">
                <a class="font-medium underline" href="{{ route('owner.pembelajaran.show', $v) }}">v{{ $v->version }}</a>
                <x-chip :tone="$v->status->tone()">{{ $v->status->label() }}</x-chip>
                <span class="text-muted">{{ $v->submitted_at->translatedFormat('j M Y H.i') }}@if ($v->reopen_reason) · dibuka kembali oleh {{ $v->reopener?->name }}: {{ $v->reopen_reason }}@elseif ($v->review?->note) · {{ $v->review->note }}@endif</span>
            </li>
        @endforeach
    </ul>
</x-layouts.owner>
