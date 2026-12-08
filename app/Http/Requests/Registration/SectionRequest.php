<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class SectionRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'adviser_id' => [
                'nullable',
                'integer',
                Rule::exists('staff', 'id')->whereNull('deleted_at'),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('sections', 'name')
                    ->where('academic_year_id', $this->input('academic_year_id'))
                    ->ignore($this->route('section')),
            ],
            'room' => ['nullable', 'string', 'max:50'],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
        ];
    }
}