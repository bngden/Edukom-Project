<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Keputusan setuju (OW-09). Aturan yang bergantung pada data pengajuan dicek di domain.
 */
class ApproveProcurementRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.approved_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'items.*.specification' => ['nullable', 'string', 'max:1000'],
            'items.*.estimated_budget' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['items.*.approved_quantity' => 'jumlah disetujui', 'items.*.specification' => 'spesifikasi', 'items.*.estimated_budget' => 'perkiraan anggaran', 'note' => 'catatan'];
    }

    protected function prepareForValidation(): void
    {
        // Form mengirim angka sebagai teks; titik atau spasi pemisah ribuan dibuang.
        $items = collect($this->input('items', []))->map(function ($i) {
            if (is_array($i) && isset($i['estimated_budget']) && is_string($i['estimated_budget'])) {
                $i['estimated_budget'] = preg_replace('/[\s.]/', '', $i['estimated_budget']);
            }

            return $i;
        })->all();

        $this->merge(['items' => $items]);
    }
}
