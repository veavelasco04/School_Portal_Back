<?php

namespace App\Http\Requests\Attendance;

use App\Enums\AttendanceStatus;
use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class MarkAttendanceRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'records' => ['required', 'array', 'min:1'],
            'records.*.student_id' => ['required', 'integer', 'distinct'],
            'records.*.status' => ['required', Rule::enum(AttendanceStatus::class)],   // present, absent, late, excused
        ];
    }
}