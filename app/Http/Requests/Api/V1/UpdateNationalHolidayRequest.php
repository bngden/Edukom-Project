<?php

namespace App\Http\Requests\Api\V1;

class UpdateNationalHolidayRequest extends StoreNationalHolidayRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_map(fn (array $rules) => ['sometimes', ...$rules], parent::rules());
    }
}
