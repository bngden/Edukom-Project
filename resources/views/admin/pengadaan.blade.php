@php
    use App\Enums\ProcurementStatus;
@endphp
<x-layouts.admin title="Pengadaan">
    <div class="mb-4 flex">
        <x-admin.button variant="primary" commandfor="buat-pengajuan" command="show-modal" data-dialog-open="buat-pengajuan" class="max-md:w-full">Buat pengajuan</x-admin.button>
    </div>

    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @foreach (session('warnings', []) as $warning)
        <x-admin.alert tone="warning" class="mb-3">{{ $warning }}</x-admin.alert>
    @endforeach
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.pengadaan') }}" class="grid grid-cols-2 items-end gap-3 lg:flex lg:flex-wrap">
        <x-admin.field label="Status">
            <select name="status" class="admin-control"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Jenis">
            <select name="device_type_id" class="admin-control"><option value="">Semua</option>@foreach ($allTypes as $t)<option value="{{ $t->id }}" @selected((int) $filters['device_type_id'] === $t->id)>{{ $t->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Dari tanggal"><input type="date" name="from" value="{{ $filters['from'] }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
        <x-admin.field label="Sampai tanggal"><input type="date" name="to" value="{{ $filters['to'] }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
        <x-admin.button type="submit" variant="primary" class="max-lg:col-span-2">Terapkan</x-admin.button>
    </form>

    @if ($requests->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-12 text-center text-muted">{{ array_filter($filters) ? 'Tidak ada pengajuan yang cocok.' : 'Belum ada pengajuan pengadaan.' }}</p>
    @else
        <ul class="mt-4 flex flex-col gap-4">
            @foreach ($requests as $r)
                <li class="flex flex-col gap-3 rounded-card border border-line bg-white px-5 py-4">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium tabular-nums">{{ $r->number }} · {{ $r->submitted_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</p>
                            <p class="text-[13px] text-muted">{{ $r->items->map(fn ($i) => $i->quantity.' '.$i->type->name)->implode(', ') }}</p>
                        </div>
                        <x-admin.status :tone="$r->status->tone()">{{ $r->status->label() }}</x-admin.status>
                        <div class="flex flex-wrap items-center gap-x-4">
                            @if ($r->isOpen())
                                <x-admin.button variant="link" class="min-h-[44px]" commandfor="ubah-{{ $r->id }}" command="show-modal" data-dialog-open="ubah-{{ $r->id }}">Ubah</x-admin.button>
                                <form method="POST" action="{{ route('admin.pengadaan.cancel', $r) }}">@csrf<x-admin.button type="submit" variant="link-danger" class="min-h-[44px]">Batalkan</x-admin.button></form>
                            @elseif ($r->status === ProcurementStatus::Rejected)
                                <form method="POST" action="{{ route('admin.pengadaan.copy', $r) }}">@csrf<x-admin.button type="submit" variant="link" class="min-h-[44px]">Salin jadi pengajuan baru</x-admin.button></form>
                            @endif
                        </div>
                    </div>
                    <ul class="list-disc pl-5 text-[13px] text-muted">
                        @foreach ($r->items as $i)
                            <li>{{ $i->quantity }} {{ $i->type->name }}: {{ $i->reason }}</li>
                        @endforeach
                    </ul>
                    @if ($r->attachments_count)
                        <p class="text-[13px]">
                            @foreach ($r->attachments as $a)
                                <a class="text-royal hover:underline" href="{{ route('admin.pengadaan.attachment', [$r, $a->id]) }}">{{ $a->original_name }}</a>{{ $loop->last ? '' : ' · ' }}
                            @endforeach
                        </p>
                    @endif
                    @if ($r->status === ProcurementStatus::Approved)
                        @php($receipt = \App\Domain\Procurement\ProcurementDecisions::receipt($r))
                        <div class="border-t border-line pt-3 text-[13px]">
                            <p class="flex flex-wrap items-center gap-2 font-medium">
                                Disetujui Owner {{ $r->decided_at?->timezone('Asia/Jakarta')->format('d/m/Y') }}
                                <x-admin.status :tone="$receipt['status']->tone()">{{ $receipt['status']->label() }}</x-admin.status>
                                <span class="font-normal text-muted tabular-nums">{{ $receipt['received'] }} dari {{ $receipt['approved'] }} perangkat diterima</span>
                            </p>
                            <ul class="mt-1 list-disc pl-5">
                                @foreach ($r->items->where('approved_quantity', '>', 0) as $i)
                                    <li>{{ $i->approved_quantity }} {{ $i->type->name }}: {{ $i->specification }}</li>
                                @endforeach
                            </ul>
                            <p class="mt-1 text-muted">Daftarkan perangkat yang datang di Inventaris dan pilih pengajuan asalnya agar penerimaan tercatat.</p>
                        </div>
                    @endif
                    @if ($r->decision_note)
                        <p class="text-[13px]">Catatan Owner: {{ $r->decision_note }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $requests->links() }}</div>

        @foreach ($requests as $r)
            @if ($r->isOpen())
                <x-admin.dialog :id="'ubah-'.$r->id" :title="'Ubah '.$r->number" :width="560">
                    <form method="POST" action="{{ route('admin.pengadaan.update', $r) }}" enctype="multipart/form-data" class="flex flex-col gap-4" novalidate>
                        @csrf
                        @method('PATCH')
                        @include('admin.partials.procurement-fields', ['request' => $r])
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Tutup</x-admin.button>
                            <x-admin.button type="submit" variant="primary" data-pending-label="Menyimpan…">Simpan</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @endif
        @endforeach
    @endif

    <x-admin.dialog id="buat-pengajuan" title="Buat pengajuan pengadaan" :width="560">
        <form method="POST" action="{{ route('admin.pengadaan.store') }}" enctype="multipart/form-data" class="flex flex-col gap-4" novalidate>
            @csrf
            @include('admin.partials.procurement-fields', ['request' => null])
            <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary" data-pending-label="Mengirim…">Kirim ke Owner</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>
</x-layouts.admin>
