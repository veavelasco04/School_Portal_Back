<?php

namespace App\Http\Requests\Library;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class ReserveBookRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'book_id' => ['required', 'integer', Rule::exists('books', 'id')->whereNull('deleted_at')],
        ];
    }
}