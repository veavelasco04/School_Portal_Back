<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\BaseFormRequest;

class ScheduleRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'day_of_week' => ['required', 'integer', 'between:1,7'],       // 1 = Monday ... 7 = Sunday
            'start_time'  => ['required', 'date_format:H:i'],               // e.g. 08:00
            'end_time'    => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }
}