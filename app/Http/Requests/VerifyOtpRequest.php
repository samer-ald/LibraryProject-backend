<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'regex:/^09\d{8}$/'],
            'code' => ['required', 'digits:6'],
            'fcm_token' => ['nullable', 'string', 'max:255'],
        ];
    }
}
