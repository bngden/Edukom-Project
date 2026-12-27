@php
    use App\Enums\IssueReportStatus;
    use App\Enums\RepairTicketStatus;
@endphp
<x-layouts.admin :title="'Laporan '.$r->number">
    <a href="{{ route('admin.laporan-kendala') }}" class="text-primary">&larr; Semua laporan</a>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <h2 class="text-xl font-semibold">{{ $r->number }}</h2>
        <x-chip :tone="$r->status->tone()">{{ $r->status->label() }}</x-chip>
    </div>

    <dl class="mt-4 grid max-w-2xl grid-cols-[auto_1fr] gap-x-6 gap-y-2">
        <dt class="text-muted">Perangkat</dt><dd>{{ $r->device->asset_code }} ({{ $r->device->type?->name }}) — status {{ $r->device->status->label() }}</dd>
        <dt class="text-muted">Sekolah</dt><dd>{{ $r->school?->name ?? 'Kantor Edukom' }}</dd>
        <dt class="text-muted">Pelapor</dt><dd>{{ $r->reporter->name }} ({{ $r->reporter_role }})</dd>
        <dt class="text-muted">Kategori</dt><dd>{{ $r->category->name }}</dd>
        <dt class="text-muted">Uraian</dt><dd>{{ $r->description }}</dd>
        <dt class="text-muted">Dilaporkan</dt><dd>{{ $r->reported_at->translatedFormat('j M Y H:i') }}</dd>
        @if ($r->photo_path)
            <dt class="text-muted">Foto</dt><dd><a class="text-primary" href="{{ route('admin.laporan-kendala.photo', $r) }}">Unduh foto</a></dd>
        @endif
        @if ($r->decision_note)
            <dt class="text-muted">Catatan keputusan</dt><dd>{{ $r->decision_note }}</dd>
        @endif
        @if ($r->ticket)
            <dt class="text-muted">Tiket perbaikan</dt><dd>{{ $r->ticket->number }} — {{ $r->ticket->status->label() }}{{ $r->ticket->technician_note ? ': '.$r->ticket->technician_note : '' }}</dd>
        @endif
    </dl>

    @if ($r->status === IssueReportStatus::Submitted)
        <div class="mt-6 grid max-w-xl gap-6">
            <form method="POST" action="{{ route('admin.laporan-kendala.confirm', $r) }}" class="grid gap-2">
                @csrf
                <label class="flex flex-col gap-1.5"><span class="font-medium">Konfirmasi kerusakan (catatan opsional)</span><input type="text" name="note" class="field" maxlength="1000"></label>
                <div><button class="btn btn-primary" type="submit">Konfirmasi kerusakan</button></div>
            </form>
            <form method="POST" action="{{ route('admin.laporan-kendala.close', $r) }}" class="grid gap-2">
                @csrf
                <label class="flex flex-col gap-1.5"><span class="font-medium">Bukan kerusakan — catatan tindak lanjut</span><input type="text" name="reason" class="field" required maxlength="1000"></label>
                <div><button class="btn btn-secondary" type="submit">Tutup laporan</button></div>
            </form>
            <form method="POST" action="{{ route('admin.laporan-kendala.reject', $r) }}" class="grid gap-2">
                @csrf
                <label class="flex flex-col gap-1.5"><span class="font-medium">Tolak laporan — alasan</span><input type="text" name="reason" class="field" required maxlength="1000"></label>
                <div><button class="btn btn-secondary" type="submit">Tolak laporan</button></div>
            </form>
        </div>
    @endif

    @if ($r->ticket && $r->ticket->status === RepairTicketStatus::UnrepairableProposed)
        <form method="POST" action="{{ route('admin.laporan-kendala.unrepairable', $r->ticket) }}" class="mt-6">
            @csrf
            <button class="btn btn-primary" type="submit">Konfirmasi tidak dapat diperbaiki (nonaktifkan perangkat)</button>
        </form>
    @endif

    @if ($r->status === IssueReportStatus::Confirmed)
        <p class="mt-6 text-muted">Unit pengganti atau penjemputan unit rusak dibuat di <a class="text-primary" href="{{ route('admin.distribusi.create') }}">Distribusi</a> dengan memilih laporan ini.</p>
    @endif

    @if ($r->assignments->isNotEmpty())
        <h3 class="mt-6 font-semibold">Penugasan terkait</h3>
        <ul class="mt-2">
            @foreach ($r->assignments as $a)
                <li><a class="text-primary" href="{{ route('admin.distribusi.show', $a) }}">{{ $a->number }}</a> — {{ $a->kind->label() }}, {{ $a->status->label() }}</li>
            @endforeach
        </ul>
    @endif

    <h3 class="mt-6 font-semibold">Riwayat status</h3>
    <ul class="mt-2 divide-y divide-line rounded-card border border-line">
        @foreach ($r->events as $e)
            <li class="px-4 py-2">{{ $e->occurred_at->translatedFormat('j M Y H:i') }} — {{ $e->event }}{{ $e->device_status ? ' (perangkat: '.$e->device_status.')' : '' }}{{ $e->note ? ' — '.$e->note : '' }}</li>
        @endforeach
    </ul>
</x-layouts.admin>
