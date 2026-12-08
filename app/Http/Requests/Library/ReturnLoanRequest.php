<?php

namespace App\Http\Requests\Library;

use App\Http\Requests\BaseFormRequest;

class ReturnLoanRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'damage_fee' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}