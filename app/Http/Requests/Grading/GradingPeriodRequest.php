<?php

namespace App\Http\Requests\Grading;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class GradingPeriodRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $term = $this->route('term') ?? $this->route('gradingPeriod')->term;

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('grading_periods', 'name')->where('term_id', $term->id)->ignore($this->route('gradingPeriod')),
            ],
            'start_date' => ['required', 'date', 'after_or_equal:' . $term->start_date->toDateString()],
            'end_date' => ['required', 'date', 'after_or_equal:start_date', 'before_or_equal:' . $term->end_date->toDateString()],
        ];
    }
}