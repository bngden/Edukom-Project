<x-layouts.admin title="Kelengkapan Administrasi">
    <p class="max-w-[72ch] text-muted">
        Rekap tentor yang dokumen administrasinya sudah lengkap atau belum, per sekolah dan semester. Lengkap bila semua dokumen syarat bonus sudah terverifikasi; Admin dapat mengoreksi dengan alasan.
    </p>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <h2 class="mt-8 text-lg font-semibold">Kelengkapan administrasi — {{ $year }} {{ $semester->label() }}</h2>
    <form method="GET" action="{{ route('admin.kelengkapan-administrasi') }}" class="mt-3 flex flex-wrap items-end gap-3">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Tahun ajaran</span><input type="text" name="academic_year" value="{{ $year }}" class="field" pattern="\d{4}/\d{4}"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Semester</span>
            <select name="semester" class="field">
                @foreach (\App\Enums\Semester::cases() as $s)<option value="{{ $s->value }}" @selected($semester === $s)>{{ $s->label() }}</option>@endforeach
            </select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" class="field"><option value="">Semua</option>
                @foreach ($schools as $s)<option value="{{ $s->id }}" @selected($schoolId === $s->id)>{{ $s->name }}</option>@endforeach
            </select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Tentor</span>
            <select name="tutor_id" class="field"><option value="">Semua</option>
                @foreach ($tutors as $t)<option value="{{ $t->id }}" @selected($tutorId === $t->id)>{{ $t->name }}</option>@endforeach
            </select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span>
            <select name="status" class="field"><option value="">Semua</option>
                <option value="complete" @selected($status === 'complete')>Lengkap</option>
                <option value="incomplete" @selected($status === 'incomplete')>Belum Lengkap</option>
            </select></label>
        <button type="submit" class="btn btn-secondary">Tampilkan</button>
    </form>

    @if (count($completeness) === 0)
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Belum ada data kelengkapan yang cocok pada periode ini.</p>
    @else
        <p class="mt-4 text-caption text-muted">{{ count($completeness) }} tentor × sekolah</p>
        <ul class="mt-2 divide-y divide-line rounded-card border border-line">
            @foreach ($completeness as $c)
                <li class="flex flex-col gap-2 px-5 py-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <strong>{{ $c['tutor']['name'] }}</strong> · {{ $c['school']['name'] }}
                        <x-chip :tone="$c['status'] === 'complete' ? 'success' : 'warning'">{{ $c['label'] }}</x-chip>
                        <span class="text-muted">{{ $c['verified'] }}/{{ $c['required'] }} dokumen syarat bonus terverifikasi{{ $c['source'] === 'correction' ? ' · dikoreksi Admin' : '' }}</span>
                    </div>
                    <form method="POST" action="{{ route('admin.kewajiban-dokumen.correct') }}" class="flex flex-wrap gap-2">
                        @csrf
                        <input type="hidden" name="tutor_id" value="{{ $c['tutor']['id'] }}">
                        <input type="hidden" name="school_id" value="{{ $c['school']['id'] }}">
                        <input type="hidden" name="academic_year" value="{{ $year }}">
                        <input type="hidden" name="semester" value="{{ $semester->value }}">
                        {{-- Pilihan awal = status saat ini, bukan selalu "Lengkap". --}}
                        <select name="status" class="field" aria-label="Status koreksi">
                            <option value="complete" @selected($c['status'] === 'complete')>Lengkap</option>
                            <option value="incomplete" @selected($c['status'] !== 'complete')>Belum Lengkap</option>
                        </select>
                        <input type="text" name="reason" placeholder="Alasan koreksi" class="field" required maxlength="1000">
                        <button class="btn btn-secondary" type="submit">Koreksi</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
