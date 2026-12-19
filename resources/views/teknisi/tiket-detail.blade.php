@php
    $d = $t->device;
    $r = $t->report;
    $tone = match ($t->status->value) { 'repaired' => 'success', 'unrepairable' => 'danger', 'unrepairable_proposed' => 'warning', 'in_progress' => 'info', default => 'neutral' };
    $fmt = fn ($x) => $x?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i');
    $day = fn ($x) => $x?->translatedFormat('d M Y');
    $working = $t->status === \App\Enums\RepairTicketStatus::InProgress;
    $today = now()->toDateString();
@endphp
<x-layouts.lapangan :title="'Tiket '.$t->number" active="tiket" heading="Rincian tiket">
    <div class="flex flex-col gap-4">
        @if (session('status'))
            <p role="status" class="rounded-card border border-success bg-success-bg px-4 py-3 text-[14px] font-medium text-success">{{ session('status') }}</p>
        @endif
        @if ($errors->has('general'))
            <p role="alert" class="rounded-card border border-danger bg-danger-bg px-4 py-3 text-[14px] font-medium text-danger">{{ $errors->first('general') }}</p>
        @endif
        <a href="{{ route('teknisi.tiket') }}" class="inline-flex items-center gap-1 self-start text-[13px] font-medium text-royal hover:underline"><x-icon name="chevron_left" class="size-4" />Daftar tiket</a>

        <section class="rounded-card border border-line bg-white p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-extrabold tabular-nums">{{ $t->number }}</p>
                    <p class="text-caption text-muted">Dibuka {{ $fmt($t->created_at) }}</p>
                </div>
                <x-chip :tone="$tone">{{ $t->status->label() }}</x-chip>
            </div>
            @if ($awaitingPickup)
                <p role="status" class="mt-3 rounded-[8px] bg-warning-bg px-3 py-2 text-caption font-medium text-warning">Perangkat masih di {{ $d->locationLabel() }}, menunggu dijemput Kurir.</p>
            @endif
        </section>

        <section aria-labelledby="perangkat" class="rounded-card border border-line bg-white p-4">
            <h2 id="perangkat" class="text-[14px] font-extrabold">Perangkat</h2>
            <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-[14px]">
                <dt class="text-muted">Kode aset</dt><dd class="tabular-nums">{{ $d->asset_code }}</dd>
                <dt class="text-muted">Jenis</dt><dd>{{ $d->type?->name }}</dd>
                <dt class="text-muted">Merek / model</dt><dd>{{ $d->brand }} {{ $d->model_name }}</dd>
                <dt class="text-muted">No. seri</dt><dd class="break-all">{{ $d->serial_number }}</dd>
                <dt class="text-muted">Lokasi</dt><dd>{{ $d->locationLabel() }}</dd>
            </dl>
        </section>

        <section aria-labelledby="laporan" class="rounded-card border border-line bg-white p-4">
            <h2 id="laporan" class="text-[14px] font-extrabold">Laporan kerusakan</h2>
            @if ($r)
                <p class="mt-2 text-[14px] font-medium">{{ $r->category?->name }}</p>
                <p class="mt-1 whitespace-pre-line text-[14px]">{{ $r->description }}</p>
                <p class="mt-2 text-caption text-muted">{{ $r->number }} · dilaporkan {{ $fmt($r->reported_at) }}@if ($r->reporter) oleh {{ $r->reporter->name }} ({{ $r->reporter->role->label() }})@endif</p>
                @if ($hasPhoto)
                    <a href="{{ route('teknisi.tiket.foto', $t) }}" target="_blank" rel="noopener" class="mt-3 block"><img src="{{ route('teknisi.tiket.foto', $t) }}" alt="Foto kerusakan perangkat {{ $d->asset_code }}" loading="lazy" class="max-h-72 w-full rounded-[8px] border border-line object-contain"></a>
                @else
                    <p class="mt-2 text-caption text-muted">Tidak ada foto.</p>
                @endif
            @endif
            @if ($t->technician_note)
                <p class="mt-3 text-caption text-muted">Catatan Teknisi</p>
                <p class="whitespace-pre-line text-[14px]">{{ $t->technician_note }}</p>
            @endif
        </section>

        <section aria-labelledby="penanganan" class="flex flex-col gap-4 rounded-card border border-line bg-white p-4">
            <h2 id="penanganan" class="text-[14px] font-extrabold">Penanganan</h2>
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-[14px]">
                <dt class="text-muted">Tiba di kantor</dt><dd>{{ $t->arrived_at_office_at ? $fmt($t->arrived_at_office_at) : 'Belum tiba' }}</dd>
                <dt class="text-muted">Mulai</dt><dd>{{ $t->started_at ? $day($t->started_at) : '—' }}</dd>
                <dt class="text-muted">Selesai</dt><dd>{{ $t->finished_at ? $day($t->finished_at) : '—' }}</dd>
                <dt class="text-muted">Lama penanganan</dt><dd>{{ $handlingDays !== null ? $handlingDays.' hari' : 'Dihitung otomatis setelah tanggal selesai diisi' }}</dd>
                <dt class="text-muted">Biaya</dt><dd class="tabular-nums">{{ $t->cost !== null ? 'Rp '.number_format($t->cost, 0, ',', '.') : '—' }}</dd>
                <dt class="text-muted">Teknisi</dt><dd>{{ $t->handler?->name ?? '—' }}</dd>
            </dl>

            @if ($t->status === \App\Enums\RepairTicketStatus::Open)
                @if ($errors->mulai->any())<p role="alert" class="text-caption text-danger">{{ $errors->mulai->first() }}</p>@endif
                @if ($awaitingPickup)
                    <p class="rounded-[8px] bg-warning-bg px-3 py-2 text-caption font-medium text-warning">Belum bisa dikerjakan: perangkat masih di sekolah. Tombol aktif setelah Kurir menjemputnya ke kantor.</p>
                @endif
                <form method="POST" action="{{ route('teknisi.tiket.mulai', $t) }}" class="flex flex-col gap-3">
                    @csrf
                    <input type="hidden" name="_bag" value="mulai">
                    <label class="flex flex-col gap-1.5"><span class="font-medium">Tanggal mulai</span><input type="date" name="started_at" value="{{ old('started_at', $today) }}" max="{{ $today }}" class="field"></label>
                    <button class="btn btn-primary min-h-12 w-full justify-center" @disabled($awaitingPickup)>Mulai dikerjakan</button>
                </form>
            @endif

            @if ($working)
                <form method="POST" action="{{ route('teknisi.tiket.update', $t) }}" class="flex flex-col gap-3 border-t border-line pt-4">
                    @csrf @method('PUT')
                    <input type="hidden" name="_bag" value="ubah">
                    <h3 class="text-[14px] font-extrabold">Tanggal dan biaya</h3>
                    <label class="flex flex-col gap-1.5"><span class="font-medium">Tanggal mulai</span><input type="date" name="started_at" value="{{ old('started_at', $t->started_at?->toDateString()) }}" max="{{ $today }}" required class="field"></label>
                    <label class="flex flex-col gap-1.5"><span class="font-medium">Tanggal selesai</span><input type="date" name="finished_at" value="{{ old('finished_at', $t->finished_at?->toDateString()) }}" max="{{ $today }}" class="field"></label>
                    <label class="flex flex-col gap-1.5"><span class="font-medium">Biaya perbaikan (Rp)</span><input type="text" inputmode="numeric" name="cost" value="{{ old('cost', $t->cost) }}" placeholder="Kosongkan bila tidak ada" class="field"></label>
                    @foreach ($errors->ubah->all() as $m)<p role="alert" class="text-caption text-danger">{{ $m }}</p>@endforeach
                    <button class="btn btn-primary min-h-11 justify-center">Simpan</button>
                </form>
            @endif

            <div class="flex flex-col gap-2 border-t border-line pt-4">
                <h3 class="text-[14px] font-extrabold">Tindakan perbaikan</h3>
                <ul class="flex flex-col gap-2">
                    @forelse ($t->actions as $a)
                        <li class="flex items-start justify-between gap-2 text-[14px]">
                            <div class="min-w-0"><p class="whitespace-pre-line">{{ $a->description }}</p><p class="text-caption text-muted">{{ $day($a->performed_on) }} · {{ $a->technician?->name }}</p></div>
                            @if ($working)
                                <form method="POST" action="{{ route('teknisi.tiket.tindakan.hapus', [$t, $a]) }}">@csrf @method('DELETE')<button class="btn btn-secondary min-h-11" aria-label="Hapus tindakan {{ $day($a->performed_on) }}">Hapus</button></form>
                            @endif
                        </li>
                    @empty
                        <li class="text-muted">Belum ada tindakan dicatat.</li>
                    @endforelse
                </ul>
                @if ($working)
                    <form method="POST" action="{{ route('teknisi.tiket.tindakan', $t) }}" class="mt-2 flex flex-col gap-3">
                        @csrf
                        <input type="hidden" name="_bag" value="tindakan">
                        <label class="flex flex-col gap-1.5"><span class="font-medium">Tanggal</span><input type="date" name="performed_on" value="{{ old('performed_on', $today) }}" max="{{ $today }}" required class="field"></label>
                        <label class="flex flex-col gap-1.5"><span class="font-medium">Tindakan</span><textarea name="description" rows="3" maxlength="2000" required class="field">{{ old('description') }}</textarea></label>
                        @foreach ($errors->tindakan->all() as $m)<p role="alert" class="text-caption text-danger">{{ $m }}</p>@endforeach
                        <button class="btn btn-secondary min-h-11 justify-center">Tambah tindakan</button>
                    </form>
                @endif
            </div>

            <div class="flex flex-col gap-2 border-t border-line pt-4">
                <h3 class="text-[14px] font-extrabold">Suku cadang</h3>
                <ul class="flex flex-col gap-2">
                    @forelse ($t->parts as $p)
                        <li class="flex items-start justify-between gap-2 text-[14px]">
                            <div class="min-w-0"><p>{{ $p->name }} × {{ $p->quantity }}</p>@if ($p->note)<p class="text-caption text-muted">{{ $p->note }}</p>@endif</div>
                            @if ($working)
                                <form method="POST" action="{{ route('teknisi.tiket.suku.hapus', [$t, $p]) }}">@csrf @method('DELETE')<button class="btn btn-secondary min-h-11" aria-label="Hapus {{ $p->name }}">Hapus</button></form>
                            @endif
                        </li>
                    @empty
                        <li class="text-muted">Belum ada suku cadang dicatat.</li>
                    @endforelse
                </ul>
                @if ($working)
                    <form method="POST" action="{{ route('teknisi.tiket.suku', $t) }}" class="mt-2 grid grid-cols-[1fr_6rem] gap-3">
                        @csrf
                        <input type="hidden" name="_bag" value="suku">
                        <label class="flex flex-col gap-1.5"><span class="font-medium">Nama</span><input type="text" name="name" value="{{ old('name') }}" maxlength="120" required class="field"></label>
                        <label class="flex flex-col gap-1.5"><span class="font-medium">Jumlah</span><input type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" max="9999" required class="field"></label>
                        <label class="col-span-2 flex flex-col gap-1.5"><span class="font-medium">Catatan (opsional)</span><input type="text" name="note" value="{{ old('note') }}" maxlength="255" class="field"></label>
                        @foreach ($errors->suku->all() as $m)<p role="alert" class="col-span-2 text-caption text-danger">{{ $m }}</p>@endforeach
                        <button class="btn btn-secondary col-span-2 min-h-11 justify-center">Tambah suku cadang</button>
                    </form>
                @endif
            </div>

            @if ($working)
                <div class="flex flex-col gap-3 border-t border-line pt-4">
                    <h3 class="text-[14px] font-extrabold">Hasil perbaikan</h3>
                    @if ($awaitingPickup)
                        <p class="rounded-[8px] bg-warning-bg px-3 py-2 text-caption font-medium text-warning">Perangkat tidak berada di kantor, jadi perbaikan belum dapat diselesaikan.</p>
                    @endif
                    <button type="button" class="btn btn-primary min-h-12 w-full justify-center" data-dialog-open="selesai" commandfor="selesai" command="show-modal">Selesaikan perbaikan</button>
                    <button type="button" class="btn btn-secondary min-h-12 w-full justify-center" data-dialog-open="tidak" commandfor="tidak" command="show-modal">Ajukan Tidak Dapat Diperbaiki</button>
                </div>
            @elseif ($t->status === \App\Enums\RepairTicketStatus::UnrepairableProposed)
                <p role="status" class="rounded-[8px] bg-warning-bg px-3 py-2 text-caption font-medium text-warning">Pengajuan Tidak Dapat Diperbaiki menunggu konfirmasi Admin.</p>
            @elseif (in_array($t->status, [\App\Enums\RepairTicketStatus::Repaired, \App\Enums\RepairTicketStatus::Unrepairable], true))
                <p class="rounded-[8px] bg-surface px-3 py-2 text-caption text-muted">Tiket ini sudah ditutup dan tidak dapat diubah. Bila perangkat rusak lagi, Admin atau pelapor membuat laporan kendala baru.</p>
            @endif
        </section>

        <section aria-labelledby="riwayat" class="rounded-card border border-line bg-white p-4">
            <h2 id="riwayat" class="text-[14px] font-extrabold">Riwayat status</h2>
            <ol class="mt-2 flex flex-col gap-2">
                @foreach ($timeline as $row)
                    <li class="border-l-2 border-line pl-3 text-[14px]">
                        <p class="font-medium">{{ $row['title'] }}</p>
                        <p class="text-caption text-muted tabular-nums">{{ $fmt($row['at']) }}</p>
                        @if ($row['by'])<p class="text-caption text-muted">{{ $row['by'] }}</p>@endif
                        @if ($row['note'])<p class="text-caption">{{ $row['note'] }}</p>@endif
                    </li>
                @endforeach
            </ol>
        </section>

        <section aria-labelledby="sebelumnya" class="rounded-card border border-line bg-white p-4">
            <h2 id="sebelumnya" class="text-[14px] font-extrabold">Perbaikan sebelumnya pada perangkat ini</h2>
            <ul class="mt-2 flex flex-col gap-2">
                @forelse ($previous as $p)
                    <li class="text-[14px]">
                        <p class="font-medium tabular-nums">{{ $p->number }} · {{ $p->status->label() }}</p>
                        <p class="text-caption text-muted">{{ $p->report?->category?->name }} · {{ $fmt($p->created_at) }}</p>
                        @if ($p->technician_note)<p class="text-caption">{{ $p->technician_note }}</p>@endif
                    </li>
                @empty
                    <li class="text-muted">Belum ada perbaikan sebelumnya.</li>
                @endforelse
            </ul>
        </section>
    </div>
    @if ($working)
        <dialog id="selesai" aria-labelledby="judul-selesai" @if ($errors->selesai->any()) data-open-on-load @endif class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('teknisi.tiket.selesai', $t) }}" class="flex flex-col gap-4 p-6" novalidate>
                @csrf
                <input type="hidden" name="_bag" value="selesai">
                <h2 id="judul-selesai" class="text-[18px] leading-[26px] font-semibold">Selesaikan perbaikan?</h2>
                <p class="text-muted">Perangkat menjadi Tersedia, laporan kendala ditutup, dan tiket terkunci. Tiket yang selesai tidak dapat dibuka kembali.</p>
                <ul class="list-disc pl-5 text-[14px]">
                    <li>Minimal satu tindakan dicatat: {{ $t->actions->isNotEmpty() ? 'sudah' : 'belum' }}</li>
                    <li>Tanggal selesai terisi: {{ $t->finished_at ? 'sudah' : 'belum' }}</li>
                </ul>
                @foreach ($errors->selesai->all() as $m)<p role="alert" class="text-caption text-danger">{{ $m }}</p>@endforeach
                <div class="flex justify-end gap-3">
                    <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                    <button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…">Selesaikan</button>
                </div>
            </form>
        </dialog>
        <dialog id="tidak" aria-labelledby="judul-tidak" @if ($errors->tidak->any()) data-open-on-load @endif class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('teknisi.tiket.tidak', $t) }}" class="flex flex-col gap-4 p-6" novalidate>
                @csrf
                <input type="hidden" name="_bag" value="tidak">
                <h2 id="judul-tidak" class="text-[18px] leading-[26px] font-semibold">Ajukan Tidak Dapat Diperbaiki</h2>
                <p class="text-muted">Admin akan memutuskan. Perangkat baru dinonaktifkan setelah Admin mengonfirmasi.</p>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Alasan</span>
                    <textarea name="reason" required rows="4" maxlength="1000" class="field">{{ old('reason') }}</textarea></label>
                @foreach ($errors->tidak->all() as $m)<p role="alert" class="text-caption text-danger">{{ $m }}</p>@endforeach
                <div class="flex justify-end gap-3">
                    <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                    <button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…">Ajukan</button>
                </div>
            </form>
        </dialog>
    @endif
</x-layouts.lapangan>
