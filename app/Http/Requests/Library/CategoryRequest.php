<?php

namespace App\Http\Requests\Library;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($this->route('category'))],
        ];
    }
}