@php($tz = 'Asia/Jakarta')
<x-layouts.lapangan title="Rincian Tugas" active="tugas" heading="Rincian tugas">
    <div class="flex flex-col gap-4">
        <a href="{{ route('kurir.tugas') }}" class="inline-flex items-center gap-1 self-start text-[13px] font-medium text-royal hover:underline"><x-icon name="chevron_left" class="size-4" />Semua tugas</a>

        <article class="pixel-grid relative overflow-hidden rounded-card bg-royal p-4 text-white md:p-6">
            <p class="text-[11px] leading-[14px] font-medium tracking-widest uppercase opacity-80 tabular-nums">{{ $a->number }}</p>
            <h2 class="mt-1 text-[20px] leading-7 font-extrabold tracking-tight">{{ $a->kind->label() }}</h2>
            <p class="mt-1 text-[14px] leading-5 opacity-90">{{ $a->school->name }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="inline-flex h-6 items-center rounded-full bg-white px-2.5 text-caption font-semibold text-royal">{{ $a->status->label() }}</span>
                <span class="inline-flex h-6 items-center rounded-full bg-white/15 px-2.5 text-caption font-medium tabular-nums">{{ $a->scheduled_at->timezone($tz)->translatedFormat('D, d M Y · H:i') }}</span>
            </div>
        </article>

        @if ($a->status === \App\Enums\DistributionStatus::Cancelled)
            <p role="status" class="flex items-start gap-2.5 rounded-control bg-danger-bg px-3.5 py-3 text-body font-medium text-danger"><x-icon name="error" class="mt-px size-5" /><span><strong>Tugas dibatalkan.</strong> Alasan Admin: {{ $a->cancel_reason ?: '—' }}. Tugas ini hanya dapat dibaca.</span></p>
        @endif

        @if ($a->schedule_changed_at && $a->status->isActive())
            <section aria-labelledby="jadwal-berubah" class="rounded-card border border-warning bg-warning-bg p-4">
                <h2 id="jadwal-berubah" class="flex items-center gap-2 text-[14px] leading-5 font-extrabold text-warning"><x-icon name="warning" class="size-5" />Jadwal berubah</h2>
                <p class="mt-1 text-[14px] leading-5">{{ $a->schedule_change_note }}</p>
                <p class="mt-1 text-[12px] leading-4 text-muted tabular-nums">Diketahui {{ $a->schedule_changed_at->timezone($tz)->translatedFormat('d M Y · H:i') }}. Admin sedang menyesuaikan tugas; periksa lagi sebelum berangkat.</p>
            </section>
        @endif

        <section aria-labelledby="sekolah">
            <h2 id="sekolah" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Sekolah tujuan</h2>
            <dl class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
                <div class="flex flex-col px-4 py-2.5"><dt class="text-caption text-muted">Nama</dt><dd class="font-semibold">{{ $a->school->name }}</dd></div>
                <div class="flex flex-col px-4 py-2.5"><dt class="text-caption text-muted">Alamat</dt><dd>{{ collect([$a->school->address, $a->school->regency])->filter()->implode(', ') ?: '—' }}</dd></div>
                @if ($a->school->contact_phone)
                    <div class="flex flex-col px-4 py-2.5"><dt class="text-caption text-muted">Kontak sekolah</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $a->school->contact_phone) }}" class="font-semibold text-royal tabular-nums">{{ $a->school->contact_phone }}</a></dd></div>
                @endif
                <div class="flex flex-col px-4 py-2.5"><dt class="text-caption text-muted">Waktu pelaksanaan</dt><dd class="tabular-nums">{{ $a->scheduled_at->timezone($tz)->translatedFormat('l, d F Y · H:i') }} WIB</dd></div>
                @if ($a->note)
                    <div class="flex flex-col px-4 py-2.5"><dt class="text-caption text-muted">Catatan Admin</dt><dd>{{ $a->note }}</dd></div>
                @endif
            </dl>
            @if ($mapUrl)
                <a href="{{ $mapUrl }}" target="_blank" rel="noopener" class="btn btn-secondary mt-3 min-h-12 w-full justify-center"><x-icon name="pin_drop" class="size-5" />Buka lokasi di peta</a>
            @endif
        </section>

        <section aria-labelledby="pertemuan">
            <h2 id="pertemuan" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Pertemuan terkait</h2>
            @if ($a->meetings->isEmpty())
                <p class="mt-3 rounded-card border border-line bg-white px-4 py-4 text-muted">Tidak ada pertemuan terkait yang berlaku.</p>
            @else
                <ul class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
                    @foreach ($a->meetings as $m)
                        <li class="flex items-center justify-between gap-2 px-4 py-2.5">
                            <span class="min-w-0"><span class="block font-semibold tabular-nums">{{ $m->date->translatedFormat('D, d M Y') }} · {{ substr((string) $m->starts_at, 0, 5) }}–{{ substr((string) $m->ends_at, 0, 5) }}</span><span class="block text-caption text-muted">{{ $m->group?->label() }}</span></span>
                            @if ($m->status === \App\Enums\MeetingStatus::Cancelled)<x-chip tone="danger">Dibatalkan</x-chip>@endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if (\App\Domain\Distribution\Handovers::canHandOver($a))
            <a href="{{ route('kurir.serah-terima', $a) }}" class="btn btn-primary min-h-12 w-full justify-center"><x-icon name="qr_code_scanner" class="size-5" />Mulai serah terima</a>
        @endif

        @if (\App\Domain\Distribution\Handovers::canPickUp($a))
            <a href="{{ route('kurir.penjemputan', $a) }}" class="btn btn-primary min-h-12 w-full justify-center"><x-icon name="qr_code_scanner" class="size-5" />Mulai penjemputan</a>
        @endif

        <section aria-labelledby="unit">
            <h2 id="unit" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Unit ({{ $a->units->count() }})</h2>
            @if ($a->units->isEmpty())
                <p class="mt-3 rounded-card border border-line bg-white px-4 py-4 text-muted">Belum ada unit pada tugas ini.</p>
            @else
                <ul class="mt-3 divide-y divide-line overflow-hidden rounded-card border border-line bg-white">
                    @foreach ($a->units as $u)
                        <li class="flex items-center justify-between gap-2 px-4 py-2.5">
                            <span class="min-w-0"><span class="block font-semibold tabular-nums">{{ $u->device->asset_code }}</span><span class="block truncate text-caption text-muted">{{ $u->device->type?->name }}@if ($u->scanned_at) · dipindai {{ $u->scanned_at->timezone($tz)->format('d/m H:i') }}@endif</span></span>
                            <x-chip :tone="match ($u->status) { \App\Enums\DistributionUnitStatus::Scanned => 'success', \App\Enums\DistributionUnitStatus::Pending => 'neutral', default => 'danger' }">{{ $u->status->label() }}</x-chip>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="halangan" class="rounded-card border border-line bg-white p-4">
            <h2 id="halangan" class="flex items-center gap-2 text-[14px] leading-5 font-extrabold"><x-icon name="info" class="size-5 text-royal" />Berhalangan?</h2>
            <p class="mt-1 text-[14px] leading-5 text-muted">Tugas tidak dapat ditolak lewat sistem. Hubungi Admin agar tugas dialihkan ke Kurir lain.</p>
            @if ($admins->isNotEmpty())
                <ul class="mt-2 flex flex-col gap-1">
                    @foreach ($admins as $ad)
                        <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $ad->phone) }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-royal tabular-nums">{{ $ad->name }} · {{ $ad->phone }}</a></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.lapangan>
