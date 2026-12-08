<?php

namespace App\Http\Requests\Library;

use App\Http\Requests\BaseFormRequest;

class LostLoanRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'replacement_fee' => ['required', 'numeric', 'min:0'],
        ];
    }
}