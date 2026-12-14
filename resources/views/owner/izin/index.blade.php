@php use App\Support\Format; @endphp
<x-layouts.owner title="Izin & Penggantian">
    <p class="text-muted">Data diambil {{ Format::dateTime($fetched_at) }}. @if ($threshold !== null)Penanda muncul bila izin lebih dari {{ $threshold }} per periode; penanda tidak menimbulkan sanksi.@else Ambang frekuensi izin belum ditetapkan, sehingga penanda tidak tampil.@endif</p>

    @if ($errors->any())
        <x-alert class="mt-4">{{ $errors->first() }}</x-alert>
    @endif

    <form method="GET" action="{{ route('owner.izin') }}" class="mt-4 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Dari</span><input type="date" name="from" value="{{ $filters['from'] }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sampai</span><input type="date" name="to" value="{{ $filters['to'] }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Tentor</span>
            <select name="tutor_id" class="field"><option value="">Semua</option>@foreach ($tutors as $t)<option value="{{ $t->id }}" @selected((int) $filters['tutor_id'] === $t->id)>{{ $t->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span>
            <select name="status" class="field"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</select></label>
        <button type="submit" class="btn btn-secondary">Saring</button>
        <a href="{{ route('owner.izin.export', array_filter($filters)) }}" class="btn btn-secondary">Ekspor CSV</a>
    </form>

    @if ($rows->isEmpty())
        <p class="mt-6 rounded-card border border-line px-6 py-10 text-center text-muted">Tidak ada izin pada penyaring ini.</p>
    @else
        <div class="mt-6 overflow-x-auto rounded-card border border-line">
            <table class="w-full text-left">
                <thead class="bg-surface-2"><tr><th class="px-4 py-3">Tentor</th><th class="px-4 py-3">Jumlah izin</th><th class="px-4 py-3">Sesi digantikan</th><th class="px-4 py-3">Sesi menggantikan</th><th class="px-4 py-3">Penanda</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($rows as $r)
                        <tr><td class="px-4 py-3 font-medium">{{ $r['tutor'] }}</td><td class="px-4 py-3">{{ $r['leaves'] }}</td><td class="px-4 py-3">{{ $r['replaced_sessions'] }}</td><td class="px-4 py-3">{{ $r['replacing_sessions'] }}</td>
                            <td class="px-4 py-3">@if ($r['over_threshold'])<x-chip tone="warning">Melampaui ambang</x-chip>@else — @endif</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.owner>
