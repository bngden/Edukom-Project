<?php

namespace App\Http\Requests\Web\Admin;

/**
 * Form HTML kesepakatan dan jam sekolah mengirim baris tetap (beberapa kosong). Baris kosong dibuang dan
 * angka dijadikan int sebelum aturan API dipakai.
 */
trait AgreementFormInput
{
    /**
     * @param  list<string>  $required  kunci yang harus terisi agar baris dianggap ada
     * @param  bool  $keepKeys  pertahankan nomor baris form agar galat tampil pada baris yang benar
     */
    protected function keepFilledRows(string $field, array $required, bool $keepKeys = false): void
    {
        $rows = collect($this->input($field, []))
            ->filter(fn ($row) => is_array($row) && collect($required)->every(fn ($k) => filled($row[$k] ?? null)))
            ->map(fn (array $row) => array_map(fn ($v) => is_string($v) && ctype_digit($v) ? (int) $v : (is_string($v) ? trim($v) : $v), $row))
            ->when(! $keepKeys, fn ($c) => $c->values())
            ->all();

        $this->merge([$field => $rows]);
    }

    protected function castIdList(string $field): void
    {
        if ($this->has($field)) {
            $this->merge([$field => array_values(array_map('intval', (array) $this->input($field)))]);
        }
    }
}
