<?php

namespace App\Http\Requests\Attendance;

use App\Http\Requests\BaseFormRequest;

class OpenAttendanceRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'session_date' => ['required', 'date'],
        ];
    }
}