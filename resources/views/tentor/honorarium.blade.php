<x-layouts.tentor title="Honorarium" active="akun">
    <a href="{{ route('tentor.akun') }}" class="inline-flex min-h-12 items-center underline">← Akun</a>
    <h1 class="text-[20px] leading-7 font-semibold">Slip honorarium</h1>
    <ul class="mt-4 space-y-3">
        @forelse ($slips as $s)
            <li><a href="{{ route('tentor.honorarium.show', $s['id']) }}" class="block min-h-12 rounded-card border border-line bg-white p-4">
                <p class="font-semibold">Periode {{ \Carbon\Carbon::createFromFormat('Y-m', $s['period'])->format('m/Y') }} · Rp {{ number_format($s['total'], 0, ',', '.') }}</p>
                <p class="text-muted">{{ $s['payment']['status_label'] }}@if ($s['is_revision']) · Slip direvisi (v{{ $s['version'] }})@endif</p>
            </a></li>
        @empty
            <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Belum ada slip honorarium.</li>
        @endforelse
    </ul>
</x-layouts.tentor>
