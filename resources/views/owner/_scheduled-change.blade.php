{{-- Banner versi terjadwal + batalkan. $scheduled: versi, $display: fn($versi): string, $cancelUrl, $bag: nama error bag (opsional) --}}
<div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-card bg-royal-50 px-5 py-4">
    <p>Mulai <span class="font-semibold">{{ \App\Support\Format::date($scheduled->effective_from, short: true) }}</span> menjadi <span class="font-semibold">{{ $display($scheduled) }}</span>.</p>
    <details>
        <summary class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas cursor-pointer list-none [&::-webkit-details-marker]:hidden">Batalkan</summary>
        <form method="POST" action="{{ $cancelUrl }}" class="mt-3 flex flex-wrap items-start gap-2">
            @csrf
            @isset($bag)
                <input type="hidden" name="_bag" value="{{ $bag }}">
            @endisset
            <label class="sr-only" for="batal-versi">Alasan pembatalan</label>
            <input id="batal-versi" name="reason" required maxlength="1000" placeholder="Alasan pembatalan" class="field w-64">
            <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-control bg-danger px-5 text-[14px] text-white hover:opacity-95" data-pending-label="Membatalkan…">Batalkan perubahan ini</button>
        </form>
    </details>
</div>
