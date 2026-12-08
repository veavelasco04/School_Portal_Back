<?php

namespace App\Http\Requests\Library;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class IssueLoanRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'book_copy_id' => ['required', 'integer', Rule::exists('book_copies', 'id')->whereNull('deleted_at')],
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}