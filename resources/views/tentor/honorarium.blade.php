<x-layouts.tentor title="Honorarium" active="akun" heading="Slip honorarium">
    <a href="{{ route('tentor.akun') }}" class="group mb-3 inline-flex items-center gap-1 self-start text-[12px] leading-4 font-medium text-royal"><x-icon name="chevron_left" class="size-4 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Akun</a>
    <ul class="stagger flex flex-col gap-3 md:grid md:grid-cols-2">
        @forelse ($slips as $s)
            @php($per = \Carbon\Carbon::createFromFormat('Y-m', $s['period']))
            <li class="flex"><a href="{{ route('tentor.honorarium.show', $s['id']) }}" class="card-lift group flex w-full flex-col gap-3 rounded-card border border-line bg-white p-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex min-w-0 flex-wrap items-center gap-2">
                        <h2 class="text-[18px] leading-6 font-extrabold tracking-tight">{{ $per->translatedFormat('F Y') }}<span class="sr-only"> · Periode {{ $per->format('m/Y') }}</span></h2>
                        @if ($s['is_revision'])<span class="rounded-full bg-jingga-50 px-2 py-0.5 text-[11px] leading-[14px] font-medium text-[#a93705]">Slip direvisi (v{{ $s['version'] }})</span>@endif
                    </div>
                    <span class="flex shrink-0 items-center gap-1"><span class="rounded-full bg-royal-50 px-2 py-0.5 text-[11px] leading-[14px] font-medium text-royal">{{ $s['payment']['status_label'] }}</span><x-icon name="chevron_right" class="chev size-[18px] text-muted" /></span>
                </div>
                <div class="flex items-end justify-between gap-2 rounded-[12px] bg-surface p-3">
                    <div class="flex min-w-0 flex-col gap-0.5"><span class="text-[11px] leading-[14px] font-medium text-muted uppercase">Total honorarium</span><span class="text-[18px] leading-6 font-extrabold tracking-tight text-royal tabular-nums">Rp {{ number_format($s['total'], 0, ',', '.') }}</span></div>
                    <span class="inline-flex shrink-0 items-center gap-1 text-[14px] leading-5 font-semibold text-royal"><x-icon name="receipt_long" class="size-4" />Lihat rincian →</span>
                </div>
            </a></li>
        @empty
            <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted md:col-span-2">Belum ada slip honorarium.</li>
        @endforelse
    </ul>
</x-layouts.tentor>
