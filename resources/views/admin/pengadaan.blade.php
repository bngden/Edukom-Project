@php
    use App\Enums\ProcurementStatus;
@endphp
<x-layouts.admin title="Pengadaan">
    <p class="max-w-[72ch] text-muted">
        Ajukan kebutuhan perangkat atau aksesoris baru ke Owner. Merek, tipe, dan spesifikasi akhir ditetapkan Owner. Pengajuan dapat diubah atau dibatalkan selama belum diputuskan.
    </p>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @foreach (session('warnings', []) as $warning)
        <x-admin.alert tone="warning" class="mt-3">{{ $warning }}</x-admin.alert>
    @endforeach
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.pengadaan') }}" class="mt-5 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Status</span>
            <select name="status" class="field">
                <option value="">Semua</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Jenis</span>
            <select name="device_type_id" class="field">
                <option value="">Semua</option>
                @foreach ($allTypes as $t)
                    <option value="{{ $t->id }}" @selected((int) $filters['device_type_id'] === $t->id)>{{ $t->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Dari tanggal</span>
            <input type="date" name="from" value="{{ $filters['from'] }}" class="field">
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Sampai tanggal</span>
            <input type="date" name="to" value="{{ $filters['to'] }}" class="field">
        </label>
        <button type="submit" class="btn btn-secondary max-sm:col-span-2">Saring</button>
    </form>

    <div class="mt-4">
        <button type="button" class="btn btn-primary" commandfor="buat-pengajuan" command="show-modal" data-dialog-open="buat-pengajuan">Buat pengajuan</button>
    </div>

    @if ($requests->isEmpty())
        <p class="mt-6 rounded-card border border-line px-6 py-12 text-center text-muted">{{ array_filter($filters) ? 'Tidak ada pengajuan yang cocok.' : 'Belum ada pengajuan pengadaan.' }}</p>
    @else
        <ul class="mt-6 divide-y divide-line rounded-card border border-line">
            @foreach ($requests as $r)
                <li class="flex flex-col gap-3 px-5 py-4">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $r->number }} · {{ $r->submitted_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</p>
                            <p class="text-caption text-muted">{{ $r->items->map(fn ($i) => $i->quantity.' '.$i->type->name)->implode(', ') }}</p>
                        </div>
                        <x-chip :tone="$r->status->tone()">{{ $r->status->label() }}</x-chip>
                        <div class="flex items-center gap-1">
                            @if ($r->isOpen())
                                <button type="button" commandfor="ubah-{{ $r->id }}" command="show-modal" data-dialog-open="ubah-{{ $r->id }}" class="btn h-9 px-3 text-muted hover:bg-quiet hover:text-ink">Ubah</button>
                                <form method="POST" action="{{ route('admin.pengadaan.cancel', $r) }}">
                                    @csrf
                                    <button type="submit" class="btn h-9 px-3 text-muted hover:bg-quiet hover:text-ink">Batalkan</button>
                                </form>
                            @elseif ($r->status === ProcurementStatus::Rejected)
                                <form method="POST" action="{{ route('admin.pengadaan.copy', $r) }}">
                                    @csrf
                                    <button type="submit" class="btn h-9 px-3 text-muted hover:bg-quiet hover:text-ink">Salin jadi pengajuan baru</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    <ul class="list-disc pl-5 text-caption text-muted">
                        @foreach ($r->items as $i)
                            <li>{{ $i->quantity }} {{ $i->type->name }}: {{ $i->reason }}</li>
                        @endforeach
                    </ul>
                    @if ($r->attachments_count)
                        <p class="text-caption">
                            @foreach ($r->attachments as $a)
                                <a class="underline" href="{{ route('admin.pengadaan.attachment', [$r, $a->id]) }}">{{ $a->original_name }}</a>{{ $loop->last ? '' : ' · ' }}
                            @endforeach
                        </p>
                    @endif
                    @if ($r->status === ProcurementStatus::Approved)
                        @php($receipt = \App\Domain\Procurement\ProcurementDecisions::receipt($r))
                        <div class="rounded-control bg-quiet px-4 py-3 text-caption">
                            <p class="flex flex-wrap items-center gap-2 font-medium">
                                Disetujui Owner {{ $r->decided_at?->timezone('Asia/Jakarta')->format('d/m/Y') }}
                                <x-chip :tone="$receipt['status']->tone()">{{ $receipt['status']->label() }}</x-chip>
                                <span class="text-muted">{{ $receipt['received'] }} dari {{ $receipt['approved'] }} perangkat diterima</span>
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
                        <p class="text-caption">Catatan Owner: {{ $r->decision_note }}</p>
                    @endif

                    @if ($r->isOpen())
                        <dialog id="ubah-{{ $r->id }}" aria-labelledby="judul-ubah-{{ $r->id }}" class="m-auto w-[min(560px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                            <form method="POST" action="{{ route('admin.pengadaan.update', $r) }}" enctype="multipart/form-data" class="flex flex-col gap-4 p-6" novalidate>
                                @csrf
                                @method('PATCH')
                                <h2 id="judul-ubah-{{ $r->id }}" class="text-[18px] leading-[26px] font-semibold">Ubah {{ $r->number }}</h2>
                                @include('admin.partials.procurement-fields', ['request' => $r])
                                <div class="flex justify-end gap-3">
                                    <button type="button" class="btn btn-secondary" data-dialog-close>Tutup</button>
                                    <button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…">Simpan</button>
                                </div>
                            </form>
                        </dialog>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $requests->links() }}</div>
    @endif

    <dialog id="buat-pengajuan" aria-labelledby="judul-buat" class="m-auto w-[min(560px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.pengadaan.store') }}" enctype="multipart/form-data" class="flex flex-col gap-4 p-6" novalidate>
            @csrf
            <h2 id="judul-buat" class="text-[18px] leading-[26px] font-semibold">Buat pengajuan pengadaan</h2>
            @include('admin.partials.procurement-fields', ['request' => null])
            <div class="flex justify-end gap-3">
                <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                <button type="submit" class="btn btn-primary" data-pending-label="Mengirim…">Kirim ke Owner</button>
            </div>
        </form>
    </dialog>
</x-layouts.admin>
