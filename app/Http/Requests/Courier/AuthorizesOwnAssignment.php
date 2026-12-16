<?php

namespace App\Http\Requests\Courier;

use App\Models\DistributionAssignment;

/**
 * Tugas hanya boleh disentuh Kurir pemiliknya, diperiksa sebelum validasi agar Kurir lain tidak mendapat umpan balik isi tugas.
 */
trait AuthorizesOwnAssignment
{
    public function authorize(): bool
    {
        $a = $this->route('distributionAssignment');

        return ! $a instanceof DistributionAssignment || $a->courier_id === $this->user()?->id;
    }
}
