<x-layouts.owner title="Pembelajaran">
    <p class="max-w-[72ch] text-muted">Laporan Pertemuan dari tentor. Laporan Terverifikasi yang keliru dapat dibuka kembali agar diperbaiki tentor; versi sebelumnya tetap tersimpan.</p>
    <p class="mt-2"><a href="{{ route('owner.pembelajaran.ringkasan') }}" class="link">Lihat ringkasan pembelajaran</a></p>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('owner.pembelajaran') }}" class="mt-4 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span>
            <select name="status" class="field">
                @foreach (['verified' => 'Terverifikasi', 'needs_revision' => 'Perlu Perbaikan', 'submitted' => 'Menunggu Verifikasi', 'all' => 'Semua'] as $v => $l)
                    <option value="{{ $v }}" @selected($filters['status'] === $v)>{{ $l }}</option>
                @endforeach
            </select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" class="field"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select></label>
        <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas">Saring</button>
    </form>

    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada laporan pada status ini.</p>
    @else
        <ul class="mt-4 divide-y divide-line rounded-card border border-line bg-white">
            @foreach ($items as $r)
                <li>
                    <a href="{{ route('owner.pembelajaran.show', $r) }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4 hover:bg-canvas">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $r->meeting->date->translatedFormat('j M Y') }} · {{ $r->meeting->school->name }} · {{ $r->tutor->name }}</p>
                            <p class="text-caption text-muted">{{ $r->meeting->program->name }} · {{ $r->meeting->group->label() }} · v{{ $r->version }}</p>
                        </div>
                        <x-chip :tone="$r->status->tone()">{{ $r->status->label() }}</x-chip>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $items->links() }}</div>
    @endif
</x-layouts.owner>
