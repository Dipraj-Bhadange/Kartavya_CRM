<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class OtpVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:190'],
            'code' => ['required', 'string', 'min:4', 'max:8'],
            'purpose' => ['nullable', 'in:verification,login,password_reset,phone_verification,email_verification'],
        ];
    }
}
