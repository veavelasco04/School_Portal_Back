<?php

namespace App\Http\Requests\Core;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class TermRequest extends BaseFormRequest
{
    public function rules(): array
    {
        // The academic year comes from the URL when creating, and from the term itself when updating.
        $year = $this->route('academicYear') ?? $this->route('term')->academicYear;

        return [
            'name'       => [
                'required', 'string', 'max:50',
                Rule::unique('terms', 'name')->where('academic_year_id', $year->id)->ignore($this->route('term')),
            ],
            'start_date' => ['required', 'date', 'after_or_equal:' . $year->start_date->toDateString()],
            'end_date'   => ['required', 'date', 'after:start_date', 'before_or_equal:' . $year->end_date->toDateString()],
        ];
    }
}