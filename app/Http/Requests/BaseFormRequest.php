<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class BaseFormRequest extends FormRequest
{
    // Permissions are enforced by the route middleware (Spatie), not here.
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response([
            "success" => false,
            "errors" => $validator->errors(),
            "message" => "Request didn't pass the validation!",
            "others" => [],
        ], 400));
    }
}