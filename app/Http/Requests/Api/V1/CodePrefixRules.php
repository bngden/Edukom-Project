<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

trait CodePrefixRules
{
    protected function codePrefixRules(): array
    {
        return [
            'code_prefix' => [
                'nullable',
                'string',
                'regex:/^[A-Z]{2,5}$/',
                'not_in:EDK',
                Rule::unique('device_reference_items', 'code_prefix')
                    ->where('kind', $this->kind())
                    ->ignore($this->route('item')?->id),
            ],
        ];
    }

    abstract protected function kind();
}
