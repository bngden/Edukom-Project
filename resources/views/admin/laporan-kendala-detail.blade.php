@php
    use App\Enums\IssueReportStatus;
    use App\Enums\RepairTicketStatus;
@endphp
<x-layouts.admin :title="'Laporan '.$r->number">
    <a href="{{ route('admin.laporan-kendala') }}" class="inline-flex min-h-[44px] items-center text-[14px] font-medium text-royal hover:underline">&larr; Semua laporan</a>

    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <h2 class="text-[20px] leading-7 font-semibold">{{ $r->number }}</h2>
    <p class="text-muted">{{ $r->device->asset_code }}, {{ $r->device->type?->name }}</p>

    <div class="mt-5 grid gap-5 lg:grid-cols-[1fr_340px] lg:items-start">
        <div class="flex flex-col gap-5">
            <x-admin.card title="Laporan">
                <dl class="grid grid-cols-[160px_1fr] gap-x-4 gap-y-3 max-md:grid-cols-1 max-md:gap-y-1">
                    <dt class="text-muted">Status</dt><dd><x-admin.status :tone="$r->status->tone()">{{ $r->status->label() }}</x-admin.status></dd>
                    <dt class="text-muted">Perangkat</dt><dd>{{ $r->device->asset_code }} ({{ $r->device->type?->name }}) — status {{ $r->device->status->label() }}</dd>
                    <dt class="text-muted">Sekolah</dt><dd>{{ $r->school?->name ?? 'Kantor Edukom' }}</dd>
                    <dt class="text-muted">Pelapor</dt><dd>{{ $r->reporter->name }} ({{ $r->reporter_role }})</dd>
                    <dt class="text-muted">Kategori</dt><dd>{{ $r->category->name }}</dd>
                    <dt class="text-muted">Uraian</dt><dd>{{ $r->description }}</dd>
                    <dt class="text-muted">Dilaporkan</dt><dd class="tabular-nums">{{ $r->reported_at->translatedFormat('j M Y H:i') }}</dd>
                    @if ($r->photo_path)<dt class="text-muted">Foto</dt><dd><a class="text-royal hover:underline" href="{{ route('admin.laporan-kendala.photo', $r) }}">Unduh foto</a></dd>@endif
                    @if ($r->decision_note)<dt class="text-muted">Catatan keputusan</dt><dd>{{ $r->decision_note }}</dd>@endif
                    @if ($r->ticket)<dt class="text-muted">Tiket perbaikan</dt><dd>{{ $r->ticket->number }} — {{ $r->ticket->status->label() }}{{ $r->ticket->technician_note ? ': '.$r->ticket->technician_note : '' }}</dd>@endif
                </dl>
            </x-admin.card>

            @if ($r->ticket && $r->ticket->status === RepairTicketStatus::UnrepairableProposed)
                <form method="POST" action="{{ route('admin.laporan-kendala.unrepairable', $r->ticket) }}">
                    @csrf
                    <x-admin.button type="submit" variant="primary" class="max-md:w-full">Konfirmasi tidak dapat diperbaiki (nonaktifkan perangkat)</x-admin.button>
                </form>
            @endif

            @if ($r->status === IssueReportStatus::Confirmed)
                <p class="text-muted">Unit pengganti atau penjemputan unit rusak dibuat di <a class="text-royal hover:underline" href="{{ route('admin.distribusi.create') }}">Distribusi</a> dengan memilih laporan ini.</p>
            @endif

            @if ($r->assignments->isNotEmpty())
                <x-admin.card title="Penugasan terkait">
                    <ul class="divide-y divide-line">
                        @foreach ($r->assignments as $a)
                            <li class="py-2"><a class="text-royal hover:underline" href="{{ route('admin.distribusi.show', $a) }}">{{ $a->number }}</a> — {{ $a->kind->label() }}, {{ $a->status->label() }}</li>
                        @endforeach
                    </ul>
                </x-admin.card>
            @endif

            <x-admin.card title="Riwayat status">
                <ul class="divide-y divide-line">
                    @foreach ($r->events as $e)
                        <li class="py-2">{{ $e->occurred_at->translatedFormat('j M Y H:i') }} — {{ $e->event }}{{ $e->device_status ? ' (perangkat: '.$e->device_status.')' : '' }}{{ $e->note ? ' — '.$e->note : '' }}</li>
                    @endforeach
                </ul>
            </x-admin.card>
        </div>

        @if ($r->status === IssueReportStatus::Submitted)
            <x-admin.card title="Keputusan">
                <div class="flex flex-col gap-6">
                    <form method="POST" action="{{ route('admin.laporan-kendala.confirm', $r) }}" class="flex flex-col gap-3">
                        @csrf
                        <x-admin.field label="Konfirmasi kerusakan (catatan opsional)"><input type="text" name="note" class="admin-control" maxlength="1000"></x-admin.field>
                        <x-admin.button type="submit" variant="primary" class="w-full">Konfirmasi kerusakan</x-admin.button>
                    </form>
                    <form method="POST" action="{{ route('admin.laporan-kendala.close', $r) }}" class="flex flex-col gap-3 border-t border-line pt-5">
                        @csrf
                        <x-admin.field label="Bukan kerusakan — catatan tindak lanjut"><input type="text" name="reason" class="admin-control" required maxlength="1000"></x-admin.field>
                        <x-admin.button type="submit" class="w-full">Tutup laporan</x-admin.button>
                    </form>
                    <form method="POST" action="{{ route('admin.laporan-kendala.reject', $r) }}" class="flex flex-col gap-3 border-t border-line pt-5">
                        @csrf
                        <x-admin.field label="Tolak laporan — alasan"><input type="text" name="reason" class="admin-control" required maxlength="1000"></x-admin.field>
                        <x-admin.button type="submit" class="w-full">Tolak laporan</x-admin.button>
                    </form>
                </div>
            </x-admin.card>
        @endif
    </div>
</x-layouts.admin>
