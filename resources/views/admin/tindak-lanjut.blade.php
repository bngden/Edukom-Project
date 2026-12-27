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
    $urgentSeen = false;
    $otherSeen = false;
@endphp
<x-layouts.admin title="Tindak Lanjut">
    <p class="max-w-[72ch] text-muted">
        Pertemuan Terbit yang data dasarnya berubah dan pemeriksaan yang belum dapat dilakukan. Daftar ini tidak mengubah jadwal:
        buka data asalnya, sesuaikan bila perlu, lalu tandai selesai dengan catatan.
    </p>

    <nav aria-label="Status butir" class="mt-5 flex gap-1 border-b border-line">
        @foreach ($statusTabs as $key => $label)
            <a href="{{ route('admin.tindak-lanjut', $query(['status' => $key])) }}"
               @if ($status === $key) aria-current="page" @endif
               @class(['-mb-px border-b-2 px-3 py-2 font-medium', 'border-royal text-royal' => $status === $key, 'border-transparent text-muted hover:text-ink' => $status !== $key])>
                {{ $label }}@if ($key === 'terbuka') <span class="text-caption">({{ $openCount }})</span>@endif
            </a>
        @endforeach
    </nav>

    <form method="GET" class="mt-4 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <input type="hidden" name="status" value="{{ $status }}">
        <label class="col-span-2 flex flex-col gap-1.5">
            <span class="font-medium">Jenis</span>
            <select name="jenis" class="field">
                <option value="">Semua jenis</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-span-2 flex flex-col gap-1.5">
            <span class="font-medium">Sekolah</span>
            <select name="sekolah" class="field sm:min-w-[200px]">
                <option value="">Semua sekolah</option>
                @foreach ($schools as $school)
                    <option value="{{ $school->id }}" @selected($filters['school_id'] === $school->id)>{{ $school->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Pertemuan dari</span>
            <input type="date" name="dari" value="{{ $filters['date_from'] }}" class="field min-w-0">
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">sampai</span>
            <input type="date" name="sampai" value="{{ $filters['date_to'] }}" class="field min-w-0">
        </label>
        <button type="submit" class="btn btn-secondary max-sm:col-span-2">Saring</button>
        @if ($filters['type'] || $filters['school_id'] || $filters['date_from'] || $filters['date_to'])
            <a href="{{ route('admin.tindak-lanjut', ['status' => $status]) }}" class="link py-2.5 max-sm:col-span-2 sm:self-end">Hapus saringan</a>
        @endif
    </form>

    @if ($resolveBag->has('general'))<x-admin.alert class="mt-4">{{ $resolveBag->first('general') }}</x-admin.alert>@endif

    @if ($items->isEmpty())
        <p class="mt-6 rounded-card border border-line px-5 py-8 text-center text-muted">
            @if ($status === 'terbuka')
                Tidak ada yang perlu ditindaklanjuti. Butir baru muncul saat data dasar Pertemuan Terbit berubah.
            @else
                Tidak ada butir yang cocok dengan saringan ini.
            @endif
        </p>
    @else
        <ol class="mt-6 overflow-hidden rounded-card border border-line">
            @foreach ($items as $item)
                @php
                    $urgent = $item->isUrgent($urgentDays);
                    $links = FollowUpLinks::for($item);
                    $meeting = $item->meeting;
                @endphp
                @if ($status === 'terbuka' && $urgent && ! $urgentSeen)
                    @php $urgentSeen = true; @endphp
                    <li class="bg-quiet px-5 py-2 text-caption font-medium text-danger">Mendesak: Pertemuan dalam {{ $urgentDays }} hari ke depan</li>
                @elseif ($status === 'terbuka' && ! $urgent && $urgentSeen && ! $otherSeen)
                    @php $otherSeen = true; @endphp
                    <li class="border-t border-line bg-quiet px-5 py-2 text-caption font-medium text-muted">Berikutnya</li>
                @endif
                <li @class(['grid gap-x-6 gap-y-2 px-5 py-4 sm:grid-cols-[9rem_minmax(0,1fr)_auto]', 'border-t border-line' => ! $loop->first || $urgentSeen])>
                    <div class="whitespace-nowrap">
                        @if ($item->meeting_date)
                            <p @class(['font-medium', 'text-danger' => $urgent])>{{ $item->meeting_date->locale('id')->translatedFormat('D, j M Y') }}</p>
                            <p class="text-caption text-muted">
                                {{ $meeting?->timeLabel() ?? ($item->type === FollowUpType::LaptopUnchecked ? 'Pertemuan terdekat' : '') }}
                            </p>
                        @else
                            <p class="text-muted">Tanpa tanggal</p>
                        @endif
                    </div>

                    <div class="min-w-0">
                        <p class="font-medium">{{ $item->type->label() }}: {{ collect([$item->group?->name, $item->school?->name])->filter()->join(', ') }}</p>
                        <p class="mt-0.5">{{ $item->reason }}</p>
                        <p class="mt-1 text-caption text-muted">
                            {{ $item->cause->label() }}@if ($item->source_label) ({{ $item->source_label }})@endif, timbul {{ Format::dateTime($item->raised_at) }}.
                        </p>
                        <p class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-caption">
                            @if ($links['schedule'])<a href="{{ $links['schedule'] }}" class="link">Buka jadwal</a>@endif
                            @if ($links['source'] && $links['source'] !== $links['schedule'])<a href="{{ $links['source'] }}" class="link">Buka data yang berubah</a>@endif
                        </p>
                        @unless ($item->isOpen())
                            <p class="mt-2 rounded-control bg-quiet px-3 py-2 text-caption">
                                @if ($item->resolved_automatically)
                                    Selesai otomatis {{ Format::dateTime($item->resolved_at) }}. {{ $item->resolution_note }}
                                @else
                                    Selesai {{ Format::dateTime($item->resolved_at) }} oleh {{ $item->resolver?->name ?? 'pengguna' }}: {{ $item->resolution_note }}
                                @endif
                            </p>
                        @endunless
                    </div>

                    <div class="sm:text-right">
                        @if ($item->isOpen())
                            <button type="button" class="btn btn-secondary" data-dialog-open="selesai-{{ $item->id }}" commandfor="selesai-{{ $item->id }}" command="show-modal">Tandai selesai</button>
                        @else
                            <span class="text-caption text-muted">Selesai</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
        <div class="mt-4">{{ $items->links() }}</div>

        @foreach ($items->getCollection()->filter->isOpen() as $item)
            @php $mine = $failedId === $item->id && $resolveBag->has('note'); @endphp
            <dialog id="selesai-{{ $item->id }}" aria-labelledby="judul-selesai-{{ $item->id }}" @if ($mine) data-open-on-load @endif
                    class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                <form method="POST" action="{{ route('admin.tindak-lanjut.resolve', $item) }}" class="flex flex-col gap-5 p-6" novalidate>
                    @csrf
                    <input type="hidden" name="follow_up_id" value="{{ $item->id }}">
                    <div>
                        <h2 id="judul-selesai-{{ $item->id }}" class="text-[18px] leading-[26px] font-semibold">Tandai selesai</h2>
                        <p class="text-muted">{{ $item->reason }}</p>
                        <p class="mt-1 text-caption text-muted">Jadwal tidak diubah. Butir tetap tersimpan sebagai riwayat.</p>
                    </div>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Catatan tindakan</span>
                        <textarea name="note" rows="3" maxlength="1000" required class="field h-auto py-2.5" placeholder="Misalnya: dikonfirmasi ke sekolah, Pertemuan tetap berjalan">{{ $mine ? old('note') : '' }}</textarea>
                        @if ($mine)<span class="text-caption text-danger">{{ $resolveBag->first('note') }}</span>@endif
                    </label>
                    <div class="flex justify-end gap-3">
                        <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                        <button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…">Tandai selesai</button>
                    </div>
                </form>
            </dialog>
        @endforeach
    @endif
</x-layouts.admin>
