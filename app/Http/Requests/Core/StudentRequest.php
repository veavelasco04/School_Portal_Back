<?php

namespace App\Http\Requests\Core;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $student = $this->route('student');   // null when creating
        $isUpdate = $student !== null;

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'student_no' => [
                'required',
                'string',
                'max:30',
                Rule::unique('students', 'student_no')->ignore($student),
            ],
            'status' => ['sometimes', Rule::in(['active', 'inactive', 'graduated'])],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($student?->user_id),
            ],
            // required for a new account, optional when editing
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', 'min:8'],
        ];
    }
}