<x-layouts.tentor title="Honorarium" active="akun" heading="Slip honorarium">
    <a href="{{ route('tentor.akun') }}" class="group inline-flex min-h-12 items-center gap-1 font-medium text-royal"><x-icon name="chevron_left" class="size-5 transition-transform duration-200 group-hover:-translate-x-1" />Akun</a>
    <ul class="stagger mt-4 space-y-3 md:grid md:grid-cols-2 md:gap-3 md:space-y-0">
        @forelse ($slips as $s)
            <li><a href="{{ route('tentor.honorarium.show', $s['id']) }}" class="card-lift group flex min-h-12 items-center gap-3 rounded-card border border-line bg-white p-4"><span class="tile flex size-10 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="account_balance_wallet" class="size-5" /></span><span class="min-w-0 flex-1">
                <p class="font-semibold">Periode {{ \Carbon\Carbon::createFromFormat('Y-m', $s['period'])->format('m/Y') }} · Rp {{ number_format($s['total'], 0, ',', '.') }}</p>
                <p class="text-muted">{{ $s['payment']['status_label'] }}@if ($s['is_revision']) · Slip direvisi (v{{ $s['version'] }})@endif</p>
            </span><x-icon name="chevron_right" class="chev size-5 text-muted" /></a></li>
        @empty
            <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Belum ada slip honorarium.</li>
        @endforelse
    </ul>
</x-layouts.tentor>
