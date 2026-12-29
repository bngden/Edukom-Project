{{-- Filter bersama menu Siswa: Sekolah, Kelas, Kelompok, Semester. $extra = field tambahan (HTML). --}}
@php
    $tabs = ['absen' => ['Absen', 'tentor.siswa.absen'], 'nilai' => ['Nilai', 'tentor.siswa.nilai'], 'portofolio' => ['Portofolio', 'tentor.siswa.portofolio']];
    $base = ['sekolah' => $schoolId, 'kelas' => $grade, 'kelompok' => $groupId, 'semester' => $term];
    $fieldCls = 'field block min-h-11 w-full';
    $lab = 'text-[12px] leading-4 font-semibold text-muted';
@endphp
<nav role="tablist" aria-label="Administrasi Siswa" class="mb-4 flex items-center gap-6 overflow-x-auto overflow-y-hidden border-b border-line [scrollbar-width:none]">
    @foreach ($tabs as $key => [$text, $route])
        <a role="tab" href="{{ route($route, $base) }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" class="inline-flex min-h-11 shrink-0 items-center border-b-2 border-transparent text-[14px] font-medium whitespace-nowrap text-muted aria-selected:border-royal aria-selected:font-semibold aria-selected:text-royal">{{ $text }}</a>
    @endforeach
</nav>

<form method="GET" action="{{ url()->current() }}" class="mb-4 grid grid-cols-2 gap-3 rounded-card border border-line bg-white p-4 md:grid-cols-4">
    <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Sekolah</span>
        <select name="sekolah" class="{{ $fieldCls }}" onchange="this.form.submit()">@foreach ($schools as $s)<option value="{{ $s['school_id'] }}" @selected($s['school_id'] === $schoolId)>{{ $s['school'] }}</option>@endforeach</select></label>
    <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Kelas</span>
        <select name="kelas" class="{{ $fieldCls }}" onchange="this.form.submit()">@foreach ($grades as $g)<option value="{{ $g }}" @selected((int) $g === (int) $grade)>Kelas {{ $g }}</option>@endforeach</select></label>
    <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Kelompok</span>
        <select name="kelompok" class="{{ $fieldCls }}" onchange="this.form.submit()">@foreach ($groups as $g)<option value="{{ $g['id'] }}" @selected($g['id'] === $groupId)>{{ $g['label'] }}</option>@endforeach</select></label>
    <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Semester</span>
        <select name="semester" class="{{ $fieldCls }}" onchange="this.form.submit()">@foreach ($terms as $t)<option value="{{ $t['value'] }}" @selected($t['value'] === $term)>{{ $t['label'] }}</option>@endforeach</select></label>
    {{ $extra ?? '' }}
    <noscript><button class="field min-h-11 md:col-span-4">Terapkan</button></noscript>
</form>
