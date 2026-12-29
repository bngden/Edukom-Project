<label class="flex flex-col gap-1.5 col-span-2"><span class="{{ $lab }}">Minggu</span>
    <select name="minggu" class="field block min-h-11 w-full" onchange="this.form.submit()">@foreach (array_reverse($weeks) as $w)<option value="{{ $w->toDateString() }}" @selected($week && $w->isSameDay($week))>{{ $weekLabel($w) }}</option>@endforeach</select></label>
<label class="flex flex-col gap-1.5 col-span-2"><span class="{{ $lab }}">Jenis</span>
    <select name="jenis" class="field block min-h-11 w-full" onchange="this.form.submit()">@foreach (\App\Domain\Students\StudentGrades::KINDS as $k => $l)<option value="{{ $k }}" @selected($kind === $k)>{{ $l }}</option>@endforeach</select></label>
