@php use App\Support\Format; @endphp
<x-layouts.owner title="Izin & Penggantian">
    <p class="text-muted">Data diambil {{ Format::dateTime($fetched_at) }}. @if ($threshold !== null)Penanda muncul bila izin lebih dari {{ $threshold }} per periode; penanda tidak menimbulkan sanksi.@else Ambang frekuensi izin belum ditetapkan, sehingga penanda tidak tampil.@endif</p>

    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('owner.izin') }}" class="mt-4 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Dari</span><input type="date" name="from" value="{{ $filters['from'] }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sampai</span><input type="date" name="to" value="{{ $filters['to'] }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Tentor</span>
            <select name="tutor_id" class="field"><option value="">Semua</option>@foreach ($tutors as $t)<option value="{{ $t->id }}" @selected((int) $filters['tutor_id'] === $t->id)>{{ $t->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span>
            <select name="status" class="field"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</select></label>
        <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas">Saring</button>
        <a href="{{ route('owner.izin.export', array_filter($filters)) }}" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas">Ekspor CSV</a>
    </form>

    @if ($rows->isEmpty())
        <p class="mt-6 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada izin pada penyaring ini.</p>
    @else
        <x-admin.table class="mt-4" :heads="['Tentor', 'Jumlah izin', 'Sesi digantikan', 'Sesi menggantikan', 'Penanda']" :right="[1,2,3]">
                    @foreach ($rows as $r)
                        <tr><x-admin.td label="Tentor"  strong>{{ $r['tutor'] }}</x-admin.td><x-admin.td label="Jumlah izin" class="md:text-right" >{{ $r['leaves'] }}</x-admin.td><x-admin.td label="Sesi digantikan" class="md:text-right" >{{ $r['replaced_sessions'] }}</x-admin.td><x-admin.td label="Sesi menggantikan" class="md:text-right" >{{ $r['replacing_sessions'] }}</x-admin.td>
                            <x-admin.td label="Penanda" >@if ($r['over_threshold'])<x-chip tone="warning">Melampaui ambang</x-chip>@else — @endif</x-admin.td></tr>
                    @endforeach
                </x-admin.table>
    @endif
</x-layouts.owner>
