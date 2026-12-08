<?php

namespace App\Http\Requests\Grading;

use App\Http\Requests\BaseFormRequest;

class SaveGradesRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'grading_period_id'      => ['required', 'integer', 'exists:grading_periods,id'],
            'scores'                 => ['required', 'array', 'min:1'],
            'scores.*.enrollment_id' => ['required', 'integer', 'distinct'],
            'scores.*.score'         => ['nullable', 'numeric'],
        ];
    }
}