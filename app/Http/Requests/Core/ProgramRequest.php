<?php

namespace App\Http\Requests\Core;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class ProgramRequest extends BaseFormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:20',
                // route('program') is the model when updating and null when creating
                Rule::unique('programs', 'code')->ignore($this->route('program')),
            ],
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}