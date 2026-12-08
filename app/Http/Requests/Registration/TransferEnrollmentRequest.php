<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\BaseFormRequest;

class TransferEnrollmentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'section_id' => ['required', 'integer', 'exists:sections,id'],
        ];
    }
}