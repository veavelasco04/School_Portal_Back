<?php

namespace App\Http\Requests\Core;

use App\Http\Requests\BaseFormRequest;

class AttachGuardianRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'guardian_id'  => ['required', 'integer', 'exists:guardians,id'],
            'relationship' => ['required', 'string', 'max:50'],   // e.g. mother, father, aunt
        ];
    }
}