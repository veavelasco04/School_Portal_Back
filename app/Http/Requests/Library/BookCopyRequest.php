<?php

namespace App\Http\Requests\Library;

use App\Enums\CopyStatus;
use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class BookCopyRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'accession_no' => ['required', 'string', 'max:50', Rule::unique('book_copies', 'accession_no')->ignore($this->route('bookCopy'))],
            'book_condition' => ['required', Rule::in(['new', 'good', 'fair', 'poor'])],
            'status' => [
                'sometimes',
                Rule::in([
                    CopyStatus::Available->value,
                    CopyStatus::Damaged->value,
                    CopyStatus::Lost->value,
                ])
            ],
        ];
    }
}