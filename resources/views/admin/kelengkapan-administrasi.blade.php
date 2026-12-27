<x-layouts.admin title="Kelengkapan Administrasi">
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.kelengkapan-administrasi') }}" class="grid grid-cols-2 items-end gap-3 md:flex md:flex-wrap">
        <x-admin.field label="Tahun ajaran"><input type="text" name="academic_year" value="{{ $year }}" class="admin-control tabular-nums" pattern="\d{4}/\d{4}"></x-admin.field>
        <x-admin.field label="Semester">
            <select name="semester" class="admin-control">
                @foreach (\App\Enums\Semester::cases() as $s)<option value="{{ $s->value }}" @selected($semester === $s)>{{ $s->label() }}</option>@endforeach
            </select>
        </x-admin.field>
        <x-admin.field label="Sekolah" class="max-md:col-span-2">
            <select name="school_id" class="admin-control"><option value="">Semua</option>
                @foreach ($schools as $s)<option value="{{ $s->id }}" @selected($schoolId === $s->id)>{{ $s->name }}</option>@endforeach
            </select>
        </x-admin.field>
        <x-admin.field label="Tentor" class="max-md:col-span-2">
            <select name="tutor_id" class="admin-control"><option value="">Semua</option>
                @foreach ($tutors as $t)<option value="{{ $t->id }}" @selected($tutorId === $t->id)>{{ $t->name }}</option>@endforeach
            </select>
        </x-admin.field>
        <x-admin.field label="Status" class="max-md:col-span-2">
            <select name="status" class="admin-control"><option value="">Semua</option>
                <option value="complete" @selected($status === 'complete')>Lengkap</option>
                <option value="incomplete" @selected($status === 'incomplete')>Belum Lengkap</option>
            </select>
        </x-admin.field>
        <x-admin.button type="submit" class="max-md:col-span-2">Terapkan</x-admin.button>
    </form>

    @if (count($completeness) === 0)
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Belum ada data kelengkapan yang cocok pada periode ini.</p>
    @else
        <x-admin.table :heads="['Tentor', 'Sekolah', 'Dokumen terverifikasi', 'Status', '']" class="mt-4">
            @foreach ($completeness as $c)
                <tr class="align-top">
                    <x-admin.td label="Tentor"><strong>{{ $c['tutor']['name'] }}</strong></x-admin.td>
                    <x-admin.td label="Sekolah">{{ $c['school']['name'] }}</x-admin.td>
                    <x-admin.td label="Dokumen terverifikasi" class="tabular-nums">{{ $c['verified'] }} dari {{ $c['required'] }}</x-admin.td>
                    <x-admin.td label="Status">
                        <x-admin.status :tone="$c['status'] === 'complete' ? 'success' : 'warning'">{{ $c['label'] }}</x-admin.status>
                        @if ($c['source'] === 'correction')<span class="block text-[13px] text-muted">Dikoreksi Admin</span>@endif
                    </x-admin.td>
                    <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                        <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="koreksi-{{ $c['tutor']['id'] }}-{{ $c['school']['id'] }}" commandfor="koreksi-{{ $c['tutor']['id'] }}-{{ $c['school']['id'] }}" command="show-modal">Koreksi</x-admin.button>
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>

        @foreach ($completeness as $c)
            <x-admin.dialog :id="'koreksi-'.$c['tutor']['id'].'-'.$c['school']['id']" title="Koreksi kelengkapan">
                <form method="POST" action="{{ route('admin.kewajiban-dokumen.correct') }}" class="flex flex-col gap-5">
                    @csrf
                    <input type="hidden" name="tutor_id" value="{{ $c['tutor']['id'] }}">
                    <input type="hidden" name="school_id" value="{{ $c['school']['id'] }}">
                    <input type="hidden" name="academic_year" value="{{ $year }}">
                    <input type="hidden" name="semester" value="{{ $semester->value }}">
                    <p class="-mt-3 text-muted tabular-nums">{{ $c['tutor']['name'] }}, {{ $c['school']['name'] }}, {{ $year }} {{ $semester->label() }}. {{ $c['verified'] }}/{{ $c['required'] }} dokumen syarat bonus terverifikasi.</p>
                    {{-- Pilihan awal = status saat ini, bukan selalu "Lengkap". --}}
                    <x-admin.field label="Status koreksi">
                        <select name="status" class="admin-control" aria-label="Status koreksi">
                            <option value="complete" @selected($c['status'] === 'complete')>Lengkap</option>
                            <option value="incomplete" @selected($c['status'] !== 'complete')>Belum Lengkap</option>
                        </select>
                    </x-admin.field>
                    <x-admin.field label="Alasan koreksi">
                        <textarea name="reason" rows="3" class="admin-control h-auto py-2.5" required maxlength="1000"></textarea>
                    </x-admin.field>
                    <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="primary">Simpan koreksi</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>
        @endforeach
    @endif
</x-layouts.admin>
