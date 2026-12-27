@php
    use App\Domain\FollowUp\FollowUpLinks;
    use App\Enums\FollowUpType;
    use App\Support\Format;

    $resolveBag = $errors->getBag('resolve');
    $failedId = (int) old('follow_up_id');
    $statusTabs = ['terbuka' => 'Terbuka', 'selesai' => 'Selesai', 'semua' => 'Semua'];
    $query = fn (array $extra = []) => array_filter([
        'status' => $status, 'jenis' => $filters['type'], 'sekolah' => $filters['school_id'],
        'dari' => $filters['date_from'], 'sampai' => $filters['date_to'], ...$extra,
    ]);
    $tabUrls = collect($statusTabs)->map(fn ($label, $key) => route('admin.tindak-lanjut', $query(['status' => $key])))->all();
    $tabLabels = $statusTabs;
    $tabLabels['terbuka'] .= ' ('.$openCount.')';
    // Tab Terbuka dipecah Mendesak / Berikutnya; tab lain satu tabel tanpa judul.
    $all = $items->getCollection();
    $groups = $status === 'terbuka'
        ? array_filter(['Mendesak' => $all->filter(fn ($i) => $i->isUrgent($urgentDays)), 'Berikutnya' => $all->reject(fn ($i) => $i->isUrgent($urgentDays))], fn ($g) => $g->isNotEmpty())
        : ['' => $all];
    $heads = ['Pertemuan', 'Masalah', 'Sekolah', 'Penyebab', ''];
    $hasFilter = $filters['type'] || $filters['school_id'] || $filters['date_from'] || $filters['date_to'];
@endphp
<x-layouts.admin title="Tindak Lanjut">
    <div class="flex flex-col gap-6">
        <p class="max-w-[72ch] text-[14px] text-muted">
            Pertemuan Terbit yang data dasarnya berubah dan pemeriksaan yang belum dapat dilakukan. Daftar ini tidak mengubah jadwal:
            buka data asalnya, sesuaikan bila perlu, lalu tandai selesai dengan catatan.
        </p>

        <x-admin.tabs label="Status butir" :tabs="$tabLabels" :urls="$tabUrls" :active="$status" />

        <form method="GET" class="flex flex-col gap-3 md:flex-row md:items-end">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="grid grid-cols-2 gap-3 md:contents">
                <x-admin.field label="Jenis" class="md:min-w-0 md:flex-1">
                    <select name="jenis" class="admin-control">
                        <option value="">Semua</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
                <x-admin.field label="Sekolah" class="md:min-w-0 md:flex-1">
                    <select name="sekolah" class="admin-control">
                        <option value="">Semua</option>
                        @foreach ($schools as $school)
                            <option value="{{ $school->id }}" @selected($filters['school_id'] === $school->id)>{{ $school->name }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
            </div>
            <div class="grid grid-cols-2 gap-3 md:contents">
                <x-admin.field label="Pertemuan dari" class="md:w-[180px] md:shrink-0">
                    <input type="date" name="dari" value="{{ $filters['date_from'] }}" class="admin-control min-w-0 tabular-nums">
                </x-admin.field>
                <x-admin.field label="Sampai" class="md:w-[180px] md:shrink-0">
                    <input type="date" name="sampai" value="{{ $filters['date_to'] }}" class="admin-control min-w-0 tabular-nums">
                </x-admin.field>
            </div>
            <x-admin.button type="submit" class="max-md:w-full md:shrink-0">Terapkan</x-admin.button>
            @if ($hasFilter)
                <x-admin.button variant="link" :href="route('admin.tindak-lanjut', ['status' => $status])" class="max-md:w-full md:shrink-0">Hapus saringan</x-admin.button>
            @endif
        </form>

        @if ($resolveBag->has('general'))<x-admin.alert>{{ $resolveBag->first('general') }}</x-admin.alert>@endif

        @if ($items->isEmpty())
            <p class="rounded-card border border-line bg-white px-5 py-8 text-center text-muted">
                @if ($status === 'terbuka')
                    Tidak ada yang perlu ditindaklanjuti. Butir baru muncul saat data dasar Pertemuan Terbit berubah.
                @else
                    Tidak ada butir yang cocok dengan saringan ini.
                @endif
            </p>
        @else
            @foreach ($groups as $groupTitle => $rows)
                <x-admin.table :heads="$heads" :title="$groupTitle ?: null" :title-note="$groupTitle === 'Mendesak' ? ': Pertemuan dalam '.$urgentDays.' hari ke depan' : null">
                    @foreach ($rows as $item)
                        @php
                            $urgent = $item->isUrgent($urgentDays);
                            $links = FollowUpLinks::for($item);
                            $meeting = $item->meeting;
                        @endphp
                        <tr class="align-top">
                            <x-admin.td label="Pertemuan" class="whitespace-nowrap align-top tabular-nums">
                                <div class="max-md:text-right">
                                    @if ($item->meeting_date)
                                        <div class="font-medium">{{ $item->meeting_date->locale('id')->translatedFormat('D, j M Y') }}</div>
                                        <div class="text-[13px] text-muted">{{ $meeting?->timeLabel() ?? ($item->type === FollowUpType::LaptopUnchecked ? 'Pertemuan terdekat' : '') }}</div>
                                    @else
                                        <div class="text-muted">Tanpa tanggal</div>
                                    @endif
                                </div>
                            </x-admin.td>
                            <x-admin.td label="Masalah" lead class="align-top">
                                <div @class(['leading-snug', 'text-danger' => $urgent])>{{ $item->type->label() }}</div>
                                <div class="text-[13px] font-normal leading-snug text-muted">{{ $item->reason }}</div>
                                @unless ($item->isOpen())
                                    <div class="mt-1 text-[13px] font-normal leading-snug text-muted">
                                        @if ($item->resolved_automatically)
                                            Selesai otomatis {{ Format::dateTime($item->resolved_at) }}. {{ $item->resolution_note }}
                                        @else
                                            Selesai {{ Format::dateTime($item->resolved_at) }} oleh {{ $item->resolver?->name ?? 'pengguna' }}: {{ $item->resolution_note }}
                                        @endif
                                    </div>
                                @endunless
                            </x-admin.td>
                            <x-admin.td label="Sekolah" class="align-top">
                                <div class="max-md:text-right">
                                    <div class="whitespace-nowrap">{{ $item->school?->name }}</div>
                                    <div class="whitespace-nowrap text-[13px] text-muted">{{ $item->group?->name }}</div>
                                </div>
                            </x-admin.td>
                            <x-admin.td label="Penyebab" class="align-top">
                                <div class="max-md:text-right">
                                    <div>{{ $item->cause->label() }}@if ($item->source_label) <span class="text-muted">({{ $item->source_label }})</span>@endif</div>
                                    <div class="text-[13px] text-muted">timbul {{ Format::dateTime($item->raised_at) }}</div>
                                </div>
                            </x-admin.td>
                            <x-admin.td label="Aksi" actions class="align-top">
                                @if ($links['schedule'])<x-admin.button variant="link" :href="$links['schedule']">Buka jadwal</x-admin.button>@endif
                                @if ($links['source'] && $links['source'] !== $links['schedule'])<x-admin.button variant="link" :href="$links['source']">{{ $links['schedule'] ? 'Buka data yang berubah' : 'Buka data' }}</x-admin.button>@endif
                                @if ($item->isOpen())
                                    <x-admin.button variant="link" data-dialog-open="selesai-{{ $item->id }}" commandfor="selesai-{{ $item->id }}" command="show-modal">Tandai selesai</x-admin.button>
                                @else
                                    <x-admin.status tone="neutral" class="text-[13px]">Selesai</x-admin.status>
                                @endif
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>
            @endforeach

            <div class="flex items-center justify-end gap-5 pt-1 text-[13px]">
                <span class="tabular-nums text-muted">{{ $items->firstItem() }}-{{ $items->lastItem() }} dari {{ $items->total() }}</span>
                @if ($items->previousPageUrl())
                    <a href="{{ $items->previousPageUrl() }}" rel="prev" class="inline-flex min-h-[44px] items-center font-medium text-muted hover:text-royal">Sebelumnya</a>
                @else
                    <span class="inline-flex min-h-[44px] items-center text-muted/50">Sebelumnya</span>
                @endif
                @if ($items->nextPageUrl())
                    <a href="{{ $items->nextPageUrl() }}" rel="next" class="inline-flex min-h-[44px] items-center font-medium text-muted hover:text-royal">Berikutnya</a>
                @else
                    <span class="inline-flex min-h-[44px] items-center text-muted/50">Berikutnya</span>
                @endif
            </div>
        @endif
    </div>

    @foreach ($items->getCollection()->filter->isOpen() as $item)
        @php $mine = $failedId === $item->id && $resolveBag->has('note'); @endphp
        <x-admin.dialog :id="'selesai-'.$item->id" title="Tandai selesai" :sheet="false" :open-on-load="$mine">
            <form method="POST" action="{{ route('admin.tindak-lanjut.resolve', $item) }}" class="flex flex-col gap-5" novalidate>
                @csrf
                <input type="hidden" name="follow_up_id" value="{{ $item->id }}">
                <p class="-mt-3.5 text-[14px] leading-snug tabular-nums text-muted max-md:text-[13px]">
                    {{ collect([$item->school?->name, $item->group?->name, $item->meeting_date?->locale('id')->translatedFormat('D j M Y')])->filter()->join(', ') }}
                </p>
                <x-admin.field label="Catatan tindakan" :error="$mine ? $resolveBag->first('note') : null">
                    <textarea name="note" rows="3" maxlength="1000" required class="admin-control h-auto py-2.5" placeholder="Misalnya: dikonfirmasi ke sekolah, Pertemuan tetap berjalan">{{ $mine ? old('note') : '' }}</textarea>
                </x-admin.field>
                <p class="-mt-2 text-[13px] text-muted">Jadwal tidak diubah. Butir tetap tersimpan sebagai riwayat.</p>
                <div class="flex items-center justify-end gap-3 pt-1">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary" data-pending-label="Menyimpan…">Tandai selesai</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>
    @endforeach
</x-layouts.admin>
