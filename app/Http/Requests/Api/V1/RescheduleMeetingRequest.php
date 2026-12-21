<?php

namespace App\Http\Requests\Api\V1;

use App\Domain\Calendar\ClockTime;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Jadwalkan ulang Pertemuan: tanggal dan jam mulai baru (AC-AD-09.1). Jam selesai dihitung dari durasi sesi.
 */
class RescheduleMeetingRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', function (string $attribute, mixed $value, \Closure $fail) {
                if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && date('N', strtotime($value)) === '7') {
                    $fail('Hari Minggu bukan hari kerja; pilih tanggal Senin sampai Sabtu.');
                }
            }],
            'starts_at' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail) {
                if (! ClockTime::isValid($value)) {
                    $fail('Tulis jam mulai dengan format 07.30.');
                }
            }],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['date' => 'tanggal baru', 'starts_at' => 'jam mulai baru', 'reason' => 'alasan'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => 'Pilih tanggal baru.',
            'date.date_format' => 'Tanggal baru ditulis dengan format tahun-bulan-tanggal.',
            'starts_at.required' => 'Tulis jam mulai baru.',
        ];
    }
}
