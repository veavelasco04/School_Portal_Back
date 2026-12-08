<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class EnrollStudentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
        ];
    }
}