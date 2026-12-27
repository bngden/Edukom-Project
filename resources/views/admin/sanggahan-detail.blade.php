<x-layouts.admin title="Tinjau Sanggahan">
    <a class="inline-flex min-h-[44px] items-center text-[14px] font-medium text-royal hover:underline" href="{{ route('admin.sanggahan') }}">← Kembali ke daftar</a>
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    <h2 class="text-[20px] leading-7 font-semibold">{{ $o->tutor->name }} · {{ $o->period->starts_on->translatedFormat('F Y') }}</h2>

    <div class="mt-5 grid gap-5 lg:grid-cols-[1fr_340px] lg:items-start">
        <div class="flex flex-col gap-5">
            <x-admin.card title="Sanggahan">
                <dl class="grid grid-cols-[180px_1fr] gap-x-4 gap-y-3 max-md:grid-cols-1 max-md:gap-y-1">
                    <dt class="text-muted">Pokok sanggahan</dt><dd>{{ $o->subject->label() }}</dd>
                    <dt class="text-muted">Status</dt><dd><x-admin.status :tone="$o->status->tone()">{{ $o->status->label() }}</x-admin.status>@if ($overdue)<span class="ml-2 text-danger">Lewat batas tanggapan</span>@endif</dd>
                    <dt class="text-muted">Batas tanggapan</dt><dd class="tabular-nums">{{ $o->due_at->format('d/m/Y') }}</dd>
                    <dt class="text-muted">Alasan</dt><dd>{{ $o->reason }}</dd>
                    <dt class="text-muted">Bukti</dt><dd>{{ $o->evidence_note ?? '—' }}</dd>
                    @if ($o->extra_info)<dt class="text-muted">Informasi tambahan dari tentor</dt><dd>{{ $o->extra_info }}</dd>@endif
                    @if ($o->decision_note)<dt class="text-muted">Catatan Admin</dt><dd>{{ $o->decision_note }}</dd>@endif
                    @if ($o->proposed_amount !== null)<dt class="text-muted">Usulan penyesuaian</dt><dd class="tabular-nums">Rp{{ number_format($o->proposed_amount, 0, ',', '.') }} pada periode {{ $o->targetPeriod->starts_on->translatedFormat('F Y') }}</dd>@endif
                </dl>
            </x-admin.card>
            <x-admin.card title="Slip yang disanggah">
                <p class="tabular-nums">Versi {{ $o->slip->version }} · Rp{{ number_format($o->slip->total, 0, ',', '.') }}</p>
            </x-admin.card>
        </div>

        @if (in_array($o->status->value, ['pending', 'info_requested'], true))
            <x-admin.card title="Tanggapan">
                <form method="POST" action="{{ route('admin.sanggahan.respond', $o) }}" class="flex flex-col gap-4">
                    @csrf
                    <x-admin.field label="Tanggapan">
                        <select name="decision" class="admin-control"><option value="request_info">Minta informasi tambahan</option><option value="reject">Tolak</option><option value="accept">Terima dan usulkan penyesuaian kepada Owner</option></select>
                    </x-admin.field>
                    <x-admin.field label="Nominal usulan (rupiah, hanya bila diterima)"><input type="number" name="amount" class="admin-control tabular-nums"></x-admin.field>
                    <x-admin.field label="Catatan"><textarea name="note" rows="3" class="admin-control h-auto py-2.5" required maxlength="2000"></textarea></x-admin.field>
                    <x-admin.button type="submit" variant="primary" class="w-full">Simpan tanggapan</x-admin.button>
                </form>
            </x-admin.card>
        @endif
    </div>
</x-layouts.admin>
