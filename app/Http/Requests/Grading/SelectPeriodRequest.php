<?php

namespace App\Http\Requests\Grading;

use App\Http\Requests\BaseFormRequest;

class SelectPeriodRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'grading_period_id' => ['required', 'integer', 'exists:grading_periods,id'],
        ];
    }
}