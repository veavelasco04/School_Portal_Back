<?php

namespace App\Http\Requests\Core;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class StaffRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $staff    = $this->route('staff'); 
        $isUpdate = $staff !== null;

        return [
            'first_name'  => ['required', 'string', 'max:100'],
            'last_name'   => ['required', 'string', 'max:100'],
            'employee_no' => ['required', 'string', 'max:30', Rule::unique('staff', 'employee_no')->ignore($staff)],
            'position'    => ['nullable', 'string', 'max:100'],
            'role'        => ['required', Rule::in(['teacher', 'registrar', 'librarian'])],
            'email'       => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff?->user_id)],
            'password'    => [$isUpdate ? 'nullable' : 'required', 'string', 'min:8'],
        ];
    }
}