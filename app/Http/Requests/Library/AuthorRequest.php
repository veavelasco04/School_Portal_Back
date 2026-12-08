<?php

namespace App\Http\Requests\Library;

use App\Http\Requests\BaseFormRequest;

class AuthorRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}